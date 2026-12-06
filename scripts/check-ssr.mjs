import assert from 'node:assert/strict';
import { spawn } from 'node:child_process';
import { once } from 'node:events';
import { cp, mkdtemp, rm, writeFile } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { createServer } from 'node:net';
import { join } from 'node:path';
import { setTimeout as delay } from 'node:timers/promises';

// Run the deployed artifact outside the repository, without node_modules.
const directory = await mkdtemp(join(tmpdir(), 'loki-ssr-'));
let server;
let logs = '';
try {
    const listener = createServer();
    listener.listen(0, '127.0.0.1');
    await once(listener, 'listening');
    const port = listener.address().port;
    await new Promise((resolve) => listener.close(resolve));
    const baseUrl = `http://127.0.0.1:${port}`;
    await cp(new URL('../bootstrap/ssr/', import.meta.url), join(directory, 'ssr'), { recursive: true });
    await writeFile(join(directory, 'package.json'), '{"type":"module"}');
    server = spawn(process.execPath, [join(directory, 'ssr/ssr.js')], {
        cwd: directory,
        env: { ...process.env, NODE_PATH: '', INERTIA_SSR_PORT: String(port) },
        stdio: ['ignore', 'pipe', 'pipe'],
    });
    server.stdout.on('data', (chunk) => { logs += chunk; });
    server.stderr.on('data', (chunk) => { logs += chunk; });
    server.on('error', (error) => { logs += error.message; });

    let healthy = false;
    for (let attempt = 0; attempt < 50; attempt++) {
        assert.equal(server.exitCode, null, `SSR exited early: ${logs}`);
        if (logs.includes('Inertia SSR server started')) {
            try {
                const response = await fetch(`${baseUrl}/health`, { signal: AbortSignal.timeout(1000) });
                if (response.ok) { healthy = true; break; }
            } catch { /* Wait for the server to listen. */ }
        }
        await delay(100);
    }
    assert.ok(healthy, `Standalone SSR failed to start: ${logs}`);
    const response = await fetch(`${baseUrl}/render`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            component: 'Welcome', url: '/', version: 'smoke-test',
            props: {
                auth: { user: null }, laravelVersion: '13', phpVersion: '8.4',
                ziggy: {
                    url: 'http://localhost', port: null, defaults: {}, location: 'http://localhost',
                    routes: {
                        login: { uri: 'login', methods: ['GET', 'HEAD'] },
                        register: { uri: 'register', methods: ['GET', 'HEAD'] },
                    },
                },
            },
        }),
        signal: AbortSignal.timeout(5000),
    });
    if (!response.ok) {
        throw new Error(`SSR render failed: ${await response.text()}`);
    }
    const body = await response.text();
    assert.ok(body.length, `SSR returned an empty response: ${logs}`);
    const rendered = JSON.parse(body);
    assert.ok(rendered.body.includes('Loki Technologies'), 'Expected server-rendered Loki homepage content');
    console.log('Standalone SSR health and page rendering passed without node_modules.');
} finally {
    if (server && server.exitCode === null) {
        const stopped = once(server, 'exit');
        server.kill();
        await stopped;
    }
    await rm(directory, { recursive: true, force: true });
}
