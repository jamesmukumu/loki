import { test } from 'node:test';
import assert from 'node:assert/strict';
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { spawnSync } from 'node:child_process';

const shell = process.env.DEPLOY_TEST_SHELL || (process.platform === 'win32'
    ? `${process.env.ProgramFiles}/Git/bin/sh.exe` : 'sh');
const script = fileURLToPath(new URL('../scripts/deploy.sh', import.meta.url)).replaceAll('\\', '/');

function runDeployment(overrides = {}, withEnvironment = true) {
    const directory = mkdtempSync(join(tmpdir(), 'loki-deploy-'));
    try {
        if (withEnvironment) writeFileSync(join(directory, '.env'), '');
        const result = spawnSync(shell, ['-s'], {
            env: {
                ...process.env,
                VPS_APP_DIR: directory.replaceAll('\\', '/'),
                DEPLOY_SCRIPT: script,
                MOCK_RECOVERY: '0',
                MOCK_BUILD_STATUS: '17',
                MOCK_GATEWAY: '172.17.0.1',
                MOCK_PRUNE_STATUS: '0',
                MOCK_DIAGNOSTIC_STATUS: '0',
                ...overrides,
            },
            encoding: 'utf8',
            timeout: 10000,
            input: `
docker() {
    printf 'DOCKER %s\\n' "$*" >&2
    case "$1 $2" in
        'container inspect') [ "$MOCK_RECOVERY" = '1' ] ;;
        'info --format') printf '%s\\n' "$VPS_APP_DIR" ;;
        'system df') return "$MOCK_DIAGNOSTIC_STATUS" ;;
        'builder prune') return "$MOCK_PRUNE_STATUS" ;;
        'image prune') return 0 ;;
        'build --tag') return "$MOCK_BUILD_STATUS" ;;
        'network inspect') printf '%s\\n' "$MOCK_GATEWAY" ;;
        'run --rm'|'volume create'|'run --detach') return 0 ;;
        'exec loki-website') return 0 ;;
        *) echo 'Unexpected Docker mutation' >&2; return 99 ;;
    esac
}
curl() { return 0; }
df() {
    printf 'DF %s\\n' "$*" >&2
    return "$MOCK_DIAGNOSTIC_STATUS"
}
. "$DEPLOY_SCRIPT"
`,
        });
        assert.ifError(result.error);
        return { status: result.status, output: result.stdout + result.stderr };
    } finally {
        assert.ok(directory.startsWith(join(tmpdir(), 'loki-deploy-')));
        rmSync(directory, { recursive: true, force: true });
    }
}

test('deploy prunes only old unused cache and dangling images before attempting the build', () => {
    const { status, output } = runDeployment();
    assert.equal(status, 17);
    assert.match(output, /DOCKER builder prune --all --force --filter until=24h/);
    assert.match(output, /DOCKER image prune --force --filter until=168h/);
    assert.ok(output.indexOf('DOCKER image prune') < output.indexOf('DOCKER build --tag'));
    assert.doesNotMatch(output, /DOCKER (system prune|volume|container prune|stop|rm|run)/);
    assert.match(output, /DF -h .*\/run/);
    assert.match(output, /DF -i .*\/run/);
    assert.match(output, /Image build failed; leaving the current app running/);
    assert.equal((output.match(/DOCKER system df/g) || []).length, 3);
});

test('cleanup failure stops deployment before building or changing the app', () => {
    const { status, output } = runDeployment({ MOCK_PRUNE_STATUS: '42' });
    assert.equal(status, 42);
    assert.match(output, /Docker cache cleanup failed/);
    assert.doesNotMatch(output, /DOCKER (image prune|build --tag|run|stop|rm)/);
});

test('a retained rollback container prevents cleanup and building', () => {
    const { status, output } = runDeployment({ MOCK_RECOVERY: '1' });
    assert.equal(status, 1);
    assert.match(output, /previous release still needs recovery/);
    assert.doesNotMatch(output, /DOCKER (builder|image|build --tag|run|stop|rm)/);
});

test('diagnostic failures do not mask the original build failure', () => {
    const { status, output } = runDeployment({ MOCK_DIAGNOSTIC_STATUS: '23' });
    assert.equal(status, 17);
    assert.match(output, /Image build failed/);
    assert.doesNotMatch(output, /DOCKER (run|stop|rm)/);
});

test('a missing environment file prevents cleanup and building', () => {
    const { status, output } = runDeployment({}, false);
    assert.equal(status, 1);
    assert.match(output, /Missing production environment file/);
    assert.doesNotMatch(output, /DOCKER/);
});

test('deploy configures the actual bridge gateway as the HTTPS proxy', () => {
    const { status, output } = runDeployment({ MOCK_BUILD_STATUS: '0', MOCK_GATEWAY: '172.19.0.1' });
    assert.equal(status, 0);
    assert.match(output, /DOCKER network inspect bridge/);
    assert.match(output, /DOCKER run --detach .*--env TRUSTED_PROXY_IPS=172\.19\.0\.1/);
});

test('missing bridge gateway stops replacement before migrations or container changes', () => {
    const { status, output } = runDeployment({ MOCK_BUILD_STATUS: '0', MOCK_GATEWAY: '' });
    assert.equal(status, 1);
    assert.match(output, /Cannot determine the Docker bridge gateway/);
    assert.doesNotMatch(output, /DOCKER (run|volume create|stop|rm)/);
});
