import assert from 'node:assert/strict';
import { mkdtemp, mkdir, readFile, writeFile, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { basename, dirname, join, resolve } from 'node:path';
import { spawn } from 'node:child_process';
import { createServer } from 'node:net';

const root = await mkdtemp(join(tmpdir(), 'loki-audit-check-'));
const logDir = join(root, 'logs');
await mkdir(logDir);
const slash = value => value.replaceAll('\\', '/');
const original = await readFile(resolve('scripts/laravel.alloy'), 'utf8');
const config = original.replaceAll('/var/log/loki-app', slash(logDir))
    .replaceAll('tail_from_end = true', 'tail_from_end = false')
    .replaceAll('loki.write.cloud.receiver', 'loki.echo.test.receiver')
    .replace(/loki\.write "cloud" \{[\s\S]*$/, 'loki.echo "test" {}\n');
const configPath = join(root, 'test.alloy');
await writeFile(configPath, config);
const now = '2026-12-13 10:00:00';
await writeFile(join(logDir, 'laravel.log'), [
    `[${now}] production.INFO: contact.created contact_id=73`,
    `[${now}] production.INFO: contact.updated contact_id=73`,
    `[${now}] production.INFO: contact.history_created contact_id=73 saved_at=2026-12-13T10:00:00Z`,
    `[${now}] production.ERROR: SQLSTATE[23505]: private-sentinel {"bindings":["private-sentinel"]}`,
    `[${now}] production.INFO: private-sentinel`,
].join('\n') + '\n');
const envelope = (event, extra = {}) => JSON.stringify({ message: 'private-sentinel', context: {
    schema_version: 1, event, level: 'info', timestamp: '2026-12-13T10:00:00Z',
    request_id: 'ad31d938-2879-4d7b-af36-ae4bd41b4316', route: 'services.store', actor_id: '1',
    payload: { name: 'Public Studio', description: 'private-sentinel', email: 'private-sentinel', password: 'private-sentinel', unknown: 'private-sentinel', social_media_accounts: [{ link: 'https://example.com', icon: 'website', name: 'private-sentinel', extra: 'private-sentinel' }] },
    uploads: [{ bytes: 125, mime: 'image/png', valid: true, name: 'private-sentinel', contents: 'private-sentinel' }],
    ...extra,
} });
await writeFile(join(logDir, 'activity-2026-12-13.log'), [
    envelope('request.completed'), envelope('queue.completed'),
    envelope('unknown.event', { payload: { name: 'unknown-event-sentinel' } }),
    envelope('request.completed', { schema_version: 99, payload: { name: 'unknown-schema-sentinel' } }),
    envelope('request.completed', { request_id: 'invalid', payload: { name: 'invalid-id-sentinel' } }),
    envelope('request.completed', { payload: { name: 'oversized-sentinel', description: 'x'.repeat(25000) } }),
    '{invalid private-sentinel',
].join('\n') + '\n');
const binary = process.env.ALLOY_BINARY || 'alloy';
const probe = createServer();
await new Promise(resolve => probe.listen(0, '127.0.0.1', resolve));
const port = probe.address().port;
await new Promise(resolve => probe.close(resolve));
const child = spawn(binary, ['run', '--disable-reporting', `--server.http.listen-addr=127.0.0.1:${port}`, `--storage.path=${join(root, 'data')}`, configPath], { windowsHide: true });
let output = '';
let spawnError;
child.stdout.on('data', chunk => { output += chunk; });
child.stderr.on('data', chunk => { output += chunk; });
child.on('error', error => { spawnError = error; });
try {
    const deadline = Date.now() + 25000;
    while (Date.now() < deadline) {
        if (spawnError) throw spawnError;
        if (child.exitCode !== null) throw new Error(`Alloy exited ${child.exitCode}: ${output.slice(-3000)}`);
        if (output.includes('request.completed') && output.includes('queue.completed') && output.includes('contact.updated') && output.includes('SQLSTATE[23505]')) break;
        await new Promise(resolve => setTimeout(resolve, 200));
    }
    assert.match(output, /Public Studio/);
    assert.match(output, /image\/png/);
    assert.match(output, /request.completed/);
    assert.match(output, /queue.completed/);
    assert.match(output, /loki-app-activity/);
    assert.match(output, /loki-contact-activity/);
    assert.match(output, /contact.history_created/);
    assert.match(output, /SQLSTATE\[23505\]/);
    assert.doesNotMatch(output, /private-sentinel|unknown-event-sentinel|unknown-schema-sentinel|invalid-id-sentinel|oversized-sentinel/);
    console.log('Alloy activity and legacy stream filtering passed; sensitive and malformed fixtures were dropped.');
} finally {
    const exited = new Promise(resolve => child.once('exit', resolve));
    if (child.exitCode === null && !spawnError) { child.kill(); await exited; }
    assert.equal(dirname(resolve(root)), resolve(tmpdir()));
    assert.match(basename(root), /^loki-audit-check-/);
    await rm(root, { recursive: true, force: true });
}
