import { describe, expect, it, vi } from 'vitest';
import { EventEmitter } from 'node:events';
import { PassThrough } from 'node:stream';
import type { ChildProcess } from 'node:child_process';
import { Watcher } from '../src/watcher';
import type { Handshake, RegenResponse } from '../src/types';

const fakeChild = () => {
    const child = new EventEmitter() as ChildProcess & {
        stdout: PassThrough;
        stderr: PassThrough;
        stdin: PassThrough;
        kill: ReturnType<typeof vi.fn>;
    };
    child.stdout = new PassThrough();
    child.stderr = new PassThrough();
    child.stdin = new PassThrough();
    child.kill = vi.fn(() => true);
    return child;
};

const HANDSHAKE: Handshake = {
    type: 'ready',
    version: '4.0.2',
    protocol: 1,
    output_path: '/tmp/out',
    categories: {
        models: { enabled: true, paths: ['/tmp/app/Models'] },
        enums: { enabled: true, paths: [] },
        requests: { enabled: true, paths: [] },
        resources: { enabled: false, paths: [] },
        inertia: { enabled: false, paths: [] },
        broadcasting: { enabled: false, paths: [] },
    },
};

const DONE: Omit<RegenResponse, 'id'> = {
    type: 'regen.done',
    duration_ms: 1,
    changed: [],
    warnings: [],
    failed: [],
};

function spawnAndHandshake(child: ReturnType<typeof fakeChild>, regenTimeoutMs?: number): Promise<Watcher> {
    const promise = Watcher.spawn({
        command: 'php artisan typefinder:watch',
        cwd: '/tmp',
        startupTimeoutMs: 5_000,
        regenTimeoutMs,
        spawnFn: () => child as unknown as ChildProcess,
    });
    child.stdout.write(JSON.stringify(HANDSHAKE) + '\n');
    return promise;
}

describe('Watcher.spawn', () => {
    it('resolves when child emits valid ready line', async () => {
        const child = fakeChild();
        const watcher = await spawnAndHandshake(child);

        expect(watcher.handshake).toEqual(HANDSHAKE);
        expect(watcher.dead).toBe(false);
    });

    it('rejects if handshake is malformed', async () => {
        const child = fakeChild();
        const promise = Watcher.spawn({
            command: 'php artisan typefinder:watch',
            cwd: '/tmp',
            startupTimeoutMs: 5_000,
            spawnFn: () => child as unknown as ChildProcess,
        });

        child.stdout.write('{"type":"regen.done"}\n');

        await expect(promise).rejects.toThrow('malformed handshake');
        expect(child.kill).toHaveBeenCalledWith('SIGTERM');
        // Given up on, but an error of it must still not be thrown.
        expect(() => child.emit('error', new Error('kill EPERM'))).not.toThrow();
    });

    it('skips and logs what is printed before the handshake (#363)', async () => {
        const stderr = vi.spyOn(process.stderr, 'write').mockReturnValue(true);
        const child = fakeChild();
        const promise = Watcher.spawn({
            command: 'php artisan typefinder:watch',
            cwd: '/tmp',
            startupTimeoutMs: 5_000,
            spawnFn: () => child as unknown as ChildProcess,
        });
        child.stdout.write('\nPHP Deprecated:  Something in x.php\n42\nnu');
        child.stdout.write(`ll\n${JSON.stringify(HANDSHAKE)}\n`);

        expect((await promise).handshake).toEqual(HANDSHAKE);
        const logged = stderr.mock.calls.map(([text]) => String(text)).join('');
        stderr.mockRestore();
        expect(logged).toContain('[typefinder] PHP Deprecated:  Something in x.php\n42\nnull\n');
    });

    it('reports what was printed when no handshake follows', async () => {
        const promise = Watcher.spawn({
            command: `node -e "console.log('PHP Fatal error: no'); process.exit(255)"`,
            cwd: process.cwd(),
            startupTimeoutMs: 5_000,
        });

        await expect(promise).rejects.toThrow(/exited before handshake \(code=255[^]*PHP Fatal error: no/);
    });

    it('rejects when the process cannot be started (#364)', async () => {
        const promise = Watcher.spawn({
            command: 'php artisan typefinder:watch',
            cwd: '/typefinder/no/such/directory',
            startupTimeoutMs: 5_000,
        });

        await expect(promise).rejects.toThrow(/could not start the watcher: .*ENOENT/);
    });

    it('rejects if child exits before handshake', async () => {
        const child = fakeChild();
        const promise = Watcher.spawn({
            command: 'php artisan typefinder:watch',
            cwd: '/tmp',
            startupTimeoutMs: 5_000,
            spawnFn: () => child as unknown as ChildProcess,
        });

        child.emit('exit', 1, null);

        await expect(promise).rejects.toThrow('watcher exited before handshake');
    });

    it('says why the process failed to start', async () => {
        const promise = Watcher.spawn({
            command: `node -e "console.error('SQLSTATE: connection refused'); process.exit(1)"`,
            cwd: process.cwd(),
            startupTimeoutMs: 5_000,
        });

        await expect(promise).rejects.toThrow(/exited before handshake \(code=1[^]*SQLSTATE: connection refused/);
    });

    it('says what a process that never got ready wrote to stderr', async () => {
        const child = fakeChild();
        const promise = Watcher.spawn({
            command: 'php artisan typefinder:watch',
            cwd: '/tmp',
            startupTimeoutMs: 50,
            spawnFn: () => child as unknown as ChildProcess,
        });
        child.stderr.write('waiting for the database\n');

        await expect(promise).rejects.toThrow(/startup timeout after 50ms:\nwaiting for the database/);
        expect(child.kill).toHaveBeenCalledWith('SIGTERM');
    });

    it('passes on what the process wrote to stderr before a successful handshake', async () => {
        const stderr = vi.spyOn(process.stderr, 'write').mockReturnValue(true);
        const child = fakeChild();
        const promise = Watcher.spawn({
            command: 'php artisan typefinder:watch',
            cwd: '/tmp',
            startupTimeoutMs: 5_000,
            spawnFn: () => child as unknown as ChildProcess,
        });
        child.stderr.write('booting slowly\n');
        await new Promise((resolve) => setImmediate(resolve));
        child.stdout.write(JSON.stringify(HANDSHAKE) + '\n');
        await promise;

        expect(stderr.mock.calls.filter(([text]) => String(text).includes('booting slowly'))).toHaveLength(1);
        stderr.mockRestore();
    });
});

describe('Watcher.regen', () => {
    it('writes request to stdin and resolves on matching response', async () => {
        const child = fakeChild();
        const stdinWrites: string[] = [];
        child.stdin.write = (chunk: unknown) => {
            stdinWrites.push(String(chunk));
            return true;
        };

        const watcher = await spawnAndHandshake(child);

        const regenPromise = watcher.regen(['/app/Models/User.php']);

        expect(stdinWrites).toHaveLength(1);
        const req = JSON.parse(stdinWrites[0]!);
        expect(req.type).toBe('regen');
        expect(req.paths).toEqual(['/app/Models/User.php']);

        const response: RegenResponse = {
            type: 'regen.done',
            id: req.id,
            duration_ms: 42,
            changed: ['User'],
            warnings: [],
            failed: [],
        };
        child.stdout.write(JSON.stringify(response) + '\n');

        const result = await regenPromise;
        expect(result.duration_ms).toBe(42);
        expect(result.changed).toEqual(['User']);
    });

    it('coalesces concurrent calls into one batched request', async () => {
        const child = fakeChild();
        const stdinWrites: string[] = [];
        child.stdin.write = (chunk: unknown) => {
            stdinWrites.push(String(chunk));
            return true;
        };

        const watcher = await spawnAndHandshake(child);

        // First call goes in-flight immediately
        const p1 = watcher.regen(['/a.php']);
        // These two get queued and merged
        const p2 = watcher.regen(['/b.php']);
        const p3 = watcher.regen(['/c.php']);

        expect(stdinWrites).toHaveLength(1);
        const req1 = JSON.parse(stdinWrites[0]!);

        // Respond to first request
        child.stdout.write(
            JSON.stringify({
                type: 'regen.done',
                id: req1.id,
                duration_ms: 10,
                changed: ['A'],
                warnings: [],
                failed: [],
            } satisfies RegenResponse) + '\n',
        );

        const r1 = await p1;
        expect(r1.changed).toEqual(['A']);

        // After first resolves, queued batch should have been dispatched
        expect(stdinWrites).toHaveLength(2);
        const req2 = JSON.parse(stdinWrites[1]!);
        expect(req2.paths).toEqual(expect.arrayContaining(['/b.php', '/c.php']));
        expect(req2.paths).toHaveLength(2);

        // Respond to second (batched) request
        child.stdout.write(
            JSON.stringify({
                type: 'regen.done',
                id: req2.id,
                duration_ms: 20,
                changed: ['B', 'C'],
                warnings: [],
                failed: [],
            } satisfies RegenResponse) + '\n',
        );

        const [r2, r3] = await Promise.all([p2, p3]);
        expect(r2.changed).toEqual(['B', 'C']);
        expect(r3.changed).toEqual(['B', 'C']);
    });

    it('fails its regens when the process no longer reads stdin (#364)', async () => {
        const child = fakeChild();
        const watcher = await spawnAndHandshake(child);
        const died = vi.fn();
        watcher.on('died', died);

        const inflight = watcher.regen(['/a.php']);
        const queued = watcher.regen(['/b.php']);
        child.stdin.emit('error', new Error('write EPIPE'));

        await expect(inflight).rejects.toThrow('watcher died (write EPIPE)');
        await expect(queued).rejects.toThrow('watcher died (write EPIPE)');
        expect(watcher.dead).toBe(true);
        expect(child.kill).toHaveBeenCalledWith('SIGTERM');

        // The exit that follows is not a second death.
        child.emit('exit', null, 'SIGTERM');
        expect(died).toHaveBeenCalledTimes(1);
    });

    it('fails its regens when the process reports an error (#364)', async () => {
        const child = fakeChild();
        const watcher = await spawnAndHandshake(child);
        const regen = watcher.regen(['/a.php']);
        child.emit('error', new Error('kill EPERM'));

        await expect(regen).rejects.toThrow('watcher died (kill EPERM)');
    });

    it('keeps a character intact that is split over two chunks (#365)', async () => {
        const stderr = vi.spyOn(process.stderr, 'write').mockReturnValue(true);
        const child = fakeChild();
        const watcher = await spawnAndHandshake(child);
        const regen = watcher.regen(['/Å.php']);

        for (const [stream, text] of [
            [child.stdout, JSON.stringify({ ...DONE, id: 'r1', warnings: ['Å'] }) + '\n'],
            [child.stderr, 'Åsa\n'],
        ] as const) {
            const bytes = Buffer.from(text);
            const middle = bytes.indexOf(Buffer.from('Å')) + 1;
            stream.write(bytes.subarray(0, middle));
            await new Promise((resolve) => setImmediate(resolve));
            stream.write(bytes.subarray(middle));
            await new Promise((resolve) => setImmediate(resolve));
        }

        const logged = stderr.mock.calls.map(([text]) => String(text)).join('');
        stderr.mockRestore();
        expect((await regen).warnings).toEqual(['Å']);
        expect(logged).toContain('Åsa');
    });

    it('rejects after kill', async () => {
        const child = fakeChild();
        const watcher = await spawnAndHandshake(child);

        // Simulate child exiting on kill
        child.kill.mockImplementation(() => {
            child.emit('exit', null, 'SIGTERM');
            return true;
        });

        await watcher.kill();
        expect(watcher.dead).toBe(true);

        await expect(watcher.regen(['/foo.php'])).rejects.toThrow('watcher is dead');
    });

    it('keeps a queued full regen full when path regens are merged into it', async () => {
        const child = fakeChild();
        const stdinWrites: string[] = [];
        child.stdin.write = (chunk: unknown) => {
            stdinWrites.push(String(chunk));
            return true;
        };

        const watcher = await spawnAndHandshake(child);

        const p1 = watcher.regen(['/a.php']);
        const p2 = watcher.regen([]);
        const p3 = watcher.regen(['/b.php']);

        const req1 = JSON.parse(stdinWrites[0]!);
        child.stdout.write(JSON.stringify({ ...DONE, id: req1.id }) + '\n');
        await p1;

        const req2 = JSON.parse(stdinWrites[1]!);
        expect(req2.paths).toEqual([]);

        child.stdout.write(JSON.stringify({ ...DONE, id: req2.id }) + '\n');
        await Promise.all([p2, p3]);
    });

    it('fails a regen that gets no answer within regenTimeoutMs and dispatches the queued one', async () => {
        vi.useFakeTimers();
        try {
            const child = fakeChild();
            const stdinWrites: string[] = [];
            child.stdin.write = (chunk: unknown) => {
                stdinWrites.push(String(chunk));
                return true;
            };

            const watcher = await spawnAndHandshake(child, 1_000);

            const p1 = watcher.regen(['/a.php']);
            const p2 = watcher.regen(['/b.php']);
            const p1Rejected = expect(p1).rejects.toThrow('regen timed out after 1000ms');

            await vi.advanceTimersByTimeAsync(1_000);
            await p1Rejected;

            expect(stdinWrites).toHaveLength(2);
            const req1 = JSON.parse(stdinWrites[0]!);
            const req2 = JSON.parse(stdinWrites[1]!);
            expect(req2.paths).toEqual(['/b.php']);

            // The late answer to the timed-out request is dropped.
            child.stdout.write(JSON.stringify({ ...DONE, id: req1.id, changed: ['late'] }) + '\n');
            child.stdout.write(JSON.stringify({ ...DONE, id: req2.id, changed: ['B'] }) + '\n');
            await vi.advanceTimersByTimeAsync(0);

            expect((await p2).changed).toEqual(['B']);
            expect(watcher.dead).toBe(false);
        } finally {
            vi.useRealTimers();
        }
    });

    it('does not time out a regen when regenTimeoutMs is 0', async () => {
        vi.useFakeTimers();
        try {
            const child = fakeChild();
            const stdinWrites: string[] = [];
            child.stdin.write = (chunk: unknown) => {
                stdinWrites.push(String(chunk));
                return true;
            };

            const watcher = await spawnAndHandshake(child, 0);
            const p1 = watcher.regen(['/a.php']);
            await vi.advanceTimersByTimeAsync(10 * 60_000);

            const req1 = JSON.parse(stdinWrites[0]!);
            child.stdout.write(JSON.stringify({ ...DONE, id: req1.id }) + '\n');
            await vi.advanceTimersByTimeAsync(0);

            expect((await p1).type).toBe('regen.done');
        } finally {
            vi.useRealTimers();
        }
    });
});
