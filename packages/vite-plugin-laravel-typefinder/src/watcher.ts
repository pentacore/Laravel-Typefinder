import { spawn as nodeSpawn } from 'node:child_process';
import type { ChildProcess } from 'node:child_process';
import { EventEmitter } from 'node:events';
import type { Handshake, IncomingMessage, RegenRequest, RegenResponse } from './types';

export interface WatcherSpawnOptions {
    command: string;
    cwd: string;
    startupTimeoutMs: number;
    killTimeoutMs?: number;
    /** How long to wait for a regen answer before failing it; 0 disables the timeout. */
    regenTimeoutMs?: number;
    spawnFn?: (cmd: string, args: string[], opts: { cwd: string; shell: boolean }) => ChildProcess;
}

/** How long to wait for the rest of stderr once a process that failed to start has exited. */
const STDERR_DRAIN_MS = 250;

/** The protocol message a line holds; null when the line is anything else. */
function parseMessage(line: string): IncomingMessage | null {
    try {
        const parsed: unknown = JSON.parse(line);

        return typeof parsed === 'object' && parsed !== null && 'type' in parsed ? (parsed as IncomingMessage) : null;
    } catch {
        return null;
    }
}

export class Watcher extends EventEmitter {
    readonly handshake: Handshake;
    private readonly child: ChildProcess;
    private readonly killTimeoutMs: number;
    private readonly regenTimeoutMs: number;
    private buffer = '';
    private inflight: {
        id: string;
        resolve: (r: RegenResponse) => void;
        reject: (e: Error) => void;
        timer: ReturnType<typeof setTimeout> | undefined;
    } | null = null;
    /** Paths of the queued request; an empty set with `nextFull` means a full regen. */
    private nextBatch: Set<string> | null = null;
    private nextFull = false;
    private nextResolvers: Array<{
        resolve: (r: RegenResponse) => void;
        reject: (e: Error) => void;
    }> = [];
    private idCounter = 0;
    private _dead = false;

    private constructor(
        child: ChildProcess,
        handshake: Handshake,
        killTimeoutMs: number,
        regenTimeoutMs: number,
    ) {
        super();
        this.child = child;
        this.handshake = handshake;
        this.killTimeoutMs = killTimeoutMs;
        this.regenTimeoutMs = regenTimeoutMs;

        child.stdout?.on('data', (chunk: Buffer | string) => {
            this.onStdout(typeof chunk === 'string' ? chunk : chunk.toString('utf8'));
        });

        child.stderr?.on('data', (chunk: Buffer | string) => {
            const text = (typeof chunk === 'string' ? chunk : chunk.toString('utf8')).trimEnd();
            if (text !== '') {
                process.stderr.write(`[typefinder] ${text}\n`);
            }
        });

        child.on('exit', (code, signal) => {
            this.die(signal ? `signal ${signal}` : `exit code ${code ?? 'null'}`);
        });

        // Without a listener either error is thrown and ends Vite (#364).
        // A process that no longer reads requests is of no use: stop it.
        const onError = (error: Error) => {
            if (!this._dead) {
                this.die(error.message);
                child.kill('SIGTERM');
            }
        };
        child.on('error', onError);
        child.stdin?.on('error', onError);
    }

    /** Fail every pending regen; later ones are refused. */
    private die(reason: string): void {
        if (this._dead) return;
        this._dead = true;
        this.emit('died', reason);
        if (this.inflight) {
            clearTimeout(this.inflight.timer);
            this.inflight.reject(new Error(`watcher died (${reason})`));
            this.inflight = null;
        }
        for (const r of this.nextResolvers) {
            r.reject(new Error(`watcher died (${reason})`));
        }
        this.nextResolvers = [];
        this.nextBatch = null;
        this.nextFull = false;
    }

    get dead(): boolean {
        return this._dead;
    }

    static async spawn(opts: WatcherSpawnOptions): Promise<Watcher> {
        const spawnFn = opts.spawnFn ?? ((cmd, args, o) => nodeSpawn(cmd, args, o));
        const child = spawnFn(opts.command, [], { cwd: opts.cwd, shell: true });

        return new Promise<Watcher>((resolve, reject) => {
            let buffer = '';
            // What the process prints besides the handshake, on either stream.
            // Held back until the start succeeds or fails: a failure is
            // reported with what the process said about it (#362).
            let output = '';

            const onStderr = (chunk: Buffer | string) => {
                output += String(chunk);
            };

            const fail = (message: string) => {
                child.stderr?.off('data', onStderr);
                const said = output.trim();
                reject(new Error(said === '' ? message : `${message}:\n${said}`));
            };

            const onData = (chunk: Buffer | string) => {
                buffer += typeof chunk === 'string' ? chunk : chunk.toString('utf8');
                let parsed: IncomingMessage | null = null;
                // A PHP notice or an empty line can come before it (#363).
                while (parsed === null) {
                    const nl = buffer.indexOf('\n');
                    if (nl === -1) return;
                    const line = buffer.slice(0, nl);
                    buffer = buffer.slice(nl + 1);
                    parsed = parseMessage(line);
                    if (parsed === null && line.trim() !== '') {
                        output += `${line}\n`;
                    }
                }
                clearTimeout(timer);
                child.stdout?.off('data', onData);
                child.off('exit', onExit);

                try {
                    if (parsed.type !== 'ready') {
                        throw new Error('expected ready, got ' + parsed.type);
                    }
                    const watcher = new Watcher(
                        child,
                        parsed as Handshake,
                        opts.killTimeoutMs ?? 2_000,
                        opts.regenTimeoutMs ?? 120_000,
                    );
                    child.off('error', onError);
                    child.stderr?.off('data', onStderr);
                    if (output.trim() !== '') {
                        process.stderr.write(`[typefinder] ${output.trimEnd()}\n`);
                    }
                    if (buffer.length > 0) {
                        watcher.onStdout(buffer);
                    }
                    resolve(watcher);
                } catch (error) {
                    child.kill('SIGTERM');
                    fail(`malformed handshake: ${(error as Error).message}`);
                }
            };

            const onExit = (code: number | null, signal: NodeJS.Signals | null) => {
                clearTimeout(timer);
                child.stdout?.off('data', onData);
                // `exit` can come before the last of stderr; `close` comes after
                // it, but not while another process still holds the pipe.
                const report = () => {
                    clearTimeout(drain);
                    child.off('close', report);
                    fail(`watcher exited before handshake (code=${code}, signal=${signal})`);
                };
                const drain = setTimeout(report, STDERR_DRAIN_MS);
                child.once('close', report);
            };

            // Left on after a failure: an error of a child that is given up on must not be thrown.
            const onError = (error: Error) => {
                clearTimeout(timer);
                child.stdout?.off('data', onData);
                child.off('exit', onExit);
                fail(`could not start the watcher: ${error.message}`);
            };

            const timer = setTimeout(() => {
                child.stdout?.off('data', onData);
                child.off('exit', onExit);
                child.kill('SIGTERM');
                fail(`watcher startup timeout after ${opts.startupTimeoutMs}ms`);
            }, opts.startupTimeoutMs);

            child.stdout?.on('data', onData);
            child.stderr?.on('data', onStderr);
            child.on('exit', onExit);
            child.on('error', onError);
        });
    }

    async regen(paths: string[]): Promise<RegenResponse> {
        if (this._dead) {
            throw new Error('watcher is dead');
        }

        if (!this.inflight) {
            return this.dispatch(paths);
        }

        if (!this.nextBatch) {
            this.nextBatch = new Set();
        }
        // An empty path list asks for a full regen: once one is queued, the
        // merged request stays full instead of narrowing to the listed paths.
        if (paths.length === 0) {
            this.nextFull = true;
        }
        for (const p of paths) {
            this.nextBatch.add(p);
        }

        return new Promise<RegenResponse>((resolve, reject) => {
            this.nextResolvers.push({ resolve, reject });
        });
    }

    private dispatch(paths: string[]): Promise<RegenResponse> {
        const id = `r${++this.idCounter}`;
        const req: RegenRequest = { type: 'regen', id, paths };
        this.child.stdin?.write(JSON.stringify(req) + '\n');

        return new Promise<RegenResponse>((resolve, reject) => {
            const timer = this.regenTimeoutMs > 0
                ? setTimeout(() => this.onRegenTimeout(id), this.regenTimeoutMs)
                : undefined;
            this.inflight = { id, resolve, reject, timer };
        });
    }

    private onRegenTimeout(id: string): void {
        if (!this.inflight || this.inflight.id !== id) return;
        const pending = this.inflight;
        this.inflight = null;
        // A late answer to this request no longer matches the in-flight id
        // and is dropped.
        pending.reject(
            new Error(
                `regen timed out after ${this.regenTimeoutMs}ms — the watcher may be stuck; restart the dev server if regens keep failing`,
            ),
        );
        this.drainQueued();
    }

    private onStdout(chunk: string): void {
        this.buffer += chunk;
        let nl: number;
        while ((nl = this.buffer.indexOf('\n')) !== -1) {
            const line = this.buffer.slice(0, nl);
            this.buffer = this.buffer.slice(nl + 1);
            if (line.trim() === '') continue;
            this.handleLine(line);
        }
    }

    private handleLine(line: string): void {
        const msg = parseMessage(line);
        if (msg === null) {
            process.stderr.write(`[typefinder] unparseable line: ${line}\n`);
            return;
        }

        if (msg.type === 'regen.done' || msg.type === 'regen.error') {
            if (!this.inflight || ('id' in msg && this.inflight.id !== msg.id)) {
                return;
            }
            const pending = this.inflight;
            this.inflight = null;
            clearTimeout(pending.timer);

            if (msg.type === 'regen.done') {
                pending.resolve(msg as RegenResponse);
            } else {
                pending.reject(new Error(msg.message));
            }

            this.drainQueued();
        }
    }

    private drainQueued(): void {
        if (!this.nextBatch || this.nextResolvers.length === 0) return;

        const paths = this.nextFull ? [] : Array.from(this.nextBatch);
        const resolvers = [...this.nextResolvers];
        this.nextBatch = null;
        this.nextFull = false;
        this.nextResolvers = [];

        this.dispatch(paths).then(
            (r) => resolvers.forEach((h) => h.resolve(r)),
            (e) => resolvers.forEach((h) => h.reject(e)),
        );
    }

    async kill(): Promise<void> {
        if (this._dead) return;
        await new Promise<void>((resolve) => {
            const timer = setTimeout(() => {
                if (!this._dead) this.child.kill('SIGKILL');
            }, this.killTimeoutMs);
            this.child.once('exit', () => {
                clearTimeout(timer);
                resolve();
            });
            this.child.kill('SIGTERM');
        });
    }
}
