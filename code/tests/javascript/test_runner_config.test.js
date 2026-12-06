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
