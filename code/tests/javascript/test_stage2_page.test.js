const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

test('Stage 2 test page sends requests to its own server', async () => {
    const code = path.join(__dirname, '..', '..');
    const page = fs.readFileSync(path.join(code, 'stage2', 'public', 'finance_api_test.html'), 'utf8');
    const template = fs.readFileSync(path.join(code, 'conversion', 'finance-api', 'public', 'finance_api_test.html'), 'utf8');
    assert.equal(page, template);
    const script = page.match(/<script>([\s\S]*?)<\/script>/)[1];

    for (const origin of ['http://localhost:8000', 'http://127.0.0.1:8001']) {
        const elements = {};
        const requests = [];
        const context = vm.createContext({
            window: { location: { origin, protocol: 'http:' } },
            document: { getElementById: id => elements[id] || (elements[id] = { value: '', textContent: '' }) },
            fetch: async (url, options) => {
                requests.push({ url, options });
                return { ok: true, json: async () => ({ token: 'test-token', budget: 3000 }) };
            },
        });
        vm.runInContext(script, context);
        await context.login();
        await context.getCurrentBudget();
        assert.equal(requests[0].url, `${origin}/login`);
        assert.equal(requests[1].url, `${origin}/budgets/current`);
        assert.equal(requests[1].options.headers.Authorization, 'Bearer test-token');
    }
});
