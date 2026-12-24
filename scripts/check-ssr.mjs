import assert from 'node:assert/strict';
import { spawn } from 'node:child_process';
import { once } from 'node:events';
import { cp, mkdtemp, readFile, rm, writeFile } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { createServer } from 'node:net';
import { join } from 'node:path';
import { setTimeout as delay } from 'node:timers/promises';

// Check the actual production client build, including when this runs in Docker.
const build = new URL('../public/build/', import.meta.url);
async function checkClientSourceMaps() {
    const manifest = JSON.parse(await readFile(new URL('manifest.json', build), 'utf8'));
    const chunks = [...new Set(Object.values(manifest).map(chunk => chunk.file).filter(file => file.endsWith('.js')))];
    assert.ok(chunks.length > 0);

    for (const file of chunks) {
        const script = await readFile(new URL(file, build), 'utf8');
        const mapName = file.split('/').at(-1) + '.map';
        assert.ok(script.includes('//# sourceMappingURL=' + mapName), file);
        const map = JSON.parse(await readFile(new URL(file + '.map', build), 'utf8'));
        assert.equal(map.version, 3, file);
        assert.ok(map.sources.length > 0, file);
    }
}
await checkClientSourceMaps();
console.log('Production client source maps passed.');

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
                seo: {
                    title: 'Software Development & Web Design in Kenya',
                    description: 'Loki builds websites, mobile apps, custom CMS and ERP systems, IoT and AI solutions in Kenya. Grow your business with software development and SEO services.',
                    url: 'https://lokitechnologies.co.ke/',
                    image: 'https://lokitechnologies.co.ke/images/loki-hero-workspace.jpg',
                    image_alt: 'Woman working with data on two computer monitors',
                },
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
    assert.ok(rendered.body.includes('We make technology feel'), 'Expected server-rendered Loki homepage content');
    assert.ok(rendered.body.includes('class="loki-hero-image rounded-none"'), 'Expected square hero image corners');
    const head = rendered.head.join('');
    assert.equal((head.match(/<title\b/g) || []).length, 1);
    assert.ok(head.includes('Software Development &amp; Web Design in Kenya | Loki') || head.includes('Software Development & Web Design in Kenya | Loki'));
    assert.ok(head.includes('rel="canonical"') && head.includes('https://lokitechnologies.co.ke/'));
    assert.ok(head.includes('name="description"') && head.includes('property="og:image"') && head.includes('name="twitter:card"'));
    assert.ok(head.includes('application/ld+json'));
    console.log('Standalone SSR health and page rendering passed without node_modules.');
} finally {
    if (server && server.exitCode === null) {
        const stopped = once(server, 'exit');
        server.kill();
        await stopped;
    }
    await rm(directory, { recursive: true, force: true });
}
