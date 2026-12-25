import { afterEach, beforeAll, describe, expect, it, vi } from 'vitest';
import { EventEmitter } from 'node:events';
import { existsSync, mkdirSync, mkdtempSync, readFileSync, realpathSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { pathToFileURL } from 'node:url';
import { build, type Plugin, type ResolvedConfig, type ViteDevServer } from 'vite';

/**
 * Runs the plugin as published. The other tests import `src/`, so they pass
 * when the build breaks something: a Node module missing from `external` is
 * replaced with an empty stub (#306).
 */
describe('built bundle', () => {
    const root = realpathSync(mkdtempSync(join(tmpdir(), 'typefinder-bundle-')));
    const packageRoot = resolve(import.meta.dirname, '..');

    beforeAll(async () => {
        await build({
            root: packageRoot,
            configFile: join(packageRoot, 'vite.config.ts'),
            logLevel: 'silent',
            build: { outDir: join(root, 'dist'), emptyOutDir: true },
        });

        return () => rmSync(root, { recursive: true, force: true });
    }, 60_000);

    afterEach(() => {
        vi.restoreAllMocks();
        vi.unstubAllEnvs();
    });

    it("clears Vue's type cache after a regen", async () => {
        const compiler = join(root, 'node_modules/vue/compiler-sfc');
        const calls = join(root, 'calls.txt');
        mkdirSync(compiler, { recursive: true });
        writeFileSync(join(root, 'package.json'), '{"type":"module"}');
        writeFileSync(join(root, 'node_modules/vue/package.json'), '{"name":"vue"}');
        writeFileSync(
            join(compiler, 'index.js'),
            `exports.invalidateTypeCache = (file) => require('fs').appendFileSync(require('path').join(__dirname, '../../../calls.txt'), file + '\\n');`,
        );
        writeFileSync(join(root, 'watch.cjs'), `
            const send = (message) => process.stdout.write(JSON.stringify(message) + '\\n');
            send({ type: 'ready', version: 'x', protocol: 1, output_path: require('path').join(__dirname, 'out'), categories: {} });
            process.stdin.on('data', (line) => send({
                type: 'regen.done', id: JSON.parse(line).id, duration_ms: 1, changed: ['pages.d.ts'], warnings: [], failed: [],
            }));
            process.stdin.on('end', () => process.exit(0));
        `);
        vi.spyOn(process.stderr, 'write').mockReturnValue(true);
        vi.stubEnv('VITEST', '');

        const { default: typefinder } = await import(/* @vite-ignore */ pathToFileURL(join(root, 'dist/index.js')).href) as {
            default: (options: { command: string }) => Plugin;
        };
        const plugin = typefinder({ command: 'node watch.cjs' }) as unknown as {
            configResolved: (config: ResolvedConfig) => void;
            configureServer: (server: ViteDevServer) => Promise<void>;
            buildStart: () => Promise<void>;
            closeBundle: () => Promise<void>;
        };
        plugin.configResolved({ root, command: 'serve' } as ResolvedConfig);
        await plugin.configureServer({
            ws: { on: vi.fn(), send: vi.fn() },
            moduleGraph: { idToModuleMap: new Map(), invalidateModule: vi.fn() },
            watcher: new EventEmitter(),
            httpServer: null,
        } as unknown as ViteDevServer);
        try {
            await plugin.buildStart();
        } finally {
            await plugin.closeBundle();
        }

        expect(existsSync(calls) ? readFileSync(calls, 'utf8') : '').toBe(`${join(root, 'out/pages.d.ts')}\n`);
    });
});
