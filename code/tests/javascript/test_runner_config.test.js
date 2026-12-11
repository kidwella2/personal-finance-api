const { test } = require('node:test');
const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');

test('custom API URLs require a separate results file', () => {
    const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'finance-runner-test-'));
    try {
        const runner = path.join(dir, 'test_runner.js');
        const stage1Results = path.join(dir, 'test_results.txt');
        const stage2Results = path.join(dir, 'stage2_test_results.txt');
        fs.copyFileSync(path.join(__dirname, 'test_runner.js'), runner);
        fs.writeFileSync(stage1Results, 'Stage 1 results');

        const env = { ...process.env, API_BASE_URL: 'http://127.0.0.1:0' };
        delete env.RESULTS_FILE;
        const missing = spawnSync(process.execPath, [runner], { env, encoding: 'utf8' });
        assert.equal(missing.status, 1);
        assert.match(missing.stderr, /Set RESULTS_FILE/);
        assert.equal(fs.readFileSync(stage1Results, 'utf8'), 'Stage 1 results');

        env.RESULTS_FILE = stage2Results;
        const specified = spawnSync(process.execPath, [runner], { env, encoding: 'utf8' });
        assert.equal(specified.status, 1);
        assert.match(fs.readFileSync(stage2Results, 'utf8'), /API Base URL: http:\/\/127\.0\.0\.1:0/);
        assert.equal(fs.readFileSync(stage1Results, 'utf8'), 'Stage 1 results');
    } finally {
        fs.rmSync(dir, { recursive: true, force: true });
    }
});

test('Stage 2 tests reset the selected database before running', { skip: process.platform === 'win32' }, () => {
    const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'finance-stage2-test-'));
    try {
        const tests = path.join(dir, 'code', 'tests', 'javascript');
        const stage2 = path.join(dir, 'code', 'stage2');
        const bin = path.join(dir, 'bin');
        fs.mkdirSync(tests, { recursive: true });
        fs.mkdirSync(stage2, { recursive: true });
        fs.mkdirSync(bin);
        fs.copyFileSync(path.join(__dirname, 'run_stage2_tests.sh'), path.join(tests, 'run_stage2_tests.sh'));
        fs.writeFileSync(path.join(bin, 'php'), '#!/bin/sh\nprintf "%s %s %s\\n" "$DB_DATABASE" "$DB_HOST" "$*" > "$LOG"\nexit "${FAIL_RESET:-0}"\n', { mode: 0o755 });
        fs.writeFileSync(path.join(bin, 'docker'), '#!/bin/sh\ncase " $* " in\n  *" sh -c "*) echo docker-check >> "$LOG";;\n  *" php artisan migrate:fresh --seed --force "*) echo docker-reset >> "$LOG"; exit "${FAIL_RESET:-0}";;\n  *) exit 1;;\nesac\n', { mode: 0o755 });
        fs.writeFileSync(path.join(bin, 'node'), '#!/bin/sh\nprintf "%s %s %s\\n" "$API_BASE_URL" "$RESULTS_FILE" "$PWD" >> "$LOG"\n', { mode: 0o755 });

        const env = { ...process.env, PATH: `${bin}:${process.env.PATH}`, LOG: path.join(dir, 'log') };
        const run = (...args) => spawnSync('bash', [path.join(tests, 'run_stage2_tests.sh'), ...args], { env, encoding: 'utf8' });
        assert.equal(run().status, 0);
        assert.equal(fs.readFileSync(env.LOG, 'utf8'),
            `docker-check\ndocker-reset\nhttp://127.0.0.1:8001 code/tests/javascript/stage2_test_results.txt ${dir}\n`);

        env.FAIL_RESET = '1';
        fs.writeFileSync(env.LOG, '');
        assert.equal(run().status, 1);
        assert.equal(fs.readFileSync(env.LOG, 'utf8'), 'docker-check\ndocker-reset\n');

        delete env.FAIL_RESET;
        fs.writeFileSync(env.LOG, '');
        assert.equal(run('--local').status, 0);
        assert.equal(fs.readFileSync(env.LOG, 'utf8'),
            `finance_stage2 127.0.0.1 artisan migrate:fresh --seed --force\nhttp://127.0.0.1:8000 code/tests/javascript/stage2_local_test_results.txt ${dir}\n`);

        env.FAIL_RESET = '1';
        fs.writeFileSync(env.LOG, '');
        assert.equal(run('--local').status, 1);
        assert.equal(fs.readFileSync(env.LOG, 'utf8'), 'finance_stage2 127.0.0.1 artisan migrate:fresh --seed --force\n');

        fs.writeFileSync(env.LOG, '');
        assert.equal(run('--local', '--docker').status, 1);
        assert.equal(fs.readFileSync(env.LOG, 'utf8'), '');

        assert.equal(run('--dockerr').status, 1);
    } finally {
        fs.rmSync(dir, { recursive: true, force: true });
    }
});
