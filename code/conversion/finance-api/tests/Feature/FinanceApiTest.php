<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_login_issues_distinct_expiring_tokens_and_checks_credentials(): void
    {
        $first = $this->postJson('/login', ['username' => 'john', 'password' => 'Secret123'])
            ->assertOk()->assertJsonPath('user', 'john')->assertJsonPath('expires_in', 3600);
        $second = $this->postJson('/login', ['username' => 'john', 'password' => 'Secret123'])->assertOk();
        $this->assertStringNotContainsString('|', $first->json('token'));
        $this->assertNotSame($first->json('token'), $second->json('token'));
        $this->withToken($first->json('token'))->getJson('/transactions')->assertOk();
        $this->postJson('/login', ['username' => 'admin', 'password' => 'Admin123'])->assertOk();
        $this->postJson('/login', ['username' => 'john', 'password' => 'wrong'])->assertStatus(401);
        $this->postJson('/login', ['username' => 'john', 'password' => 123])->assertStatus(401);
        $this->postJson('/login', ['username' => 123, 'password' => 'wrong'])->assertStatus(401);
        $this->postJson('/login', [])->assertStatus(400);

        $token = User::where('username', 'john')->firstOrFail()->tokens()->firstOrFail();
        $this->assertNotSame($first->json('token'), $token->token);
        $this->assertNotNull($token->expires_at);
        $this->app['auth']->forgetGuards();
        $this->withToken($token->id.'|'.$first->json('token'))->getJson('/transactions')->assertOk();
    }

    public function test_missing_invalid_and_expired_tokens_are_rejected(): void
    {
        $this->get('/transactions')->assertStatus(401)->assertJsonPath('error', 'Bearer token required');
        $this->withToken('invalid-token')->get('/transactions')
            ->assertStatus(401)->assertJsonPath('error', 'Invalid or expired token');

        $expired = User::where('username', 'john')->firstOrFail()
            ->createToken('expired', ['*'], now()->subSecond())->plainTextToken;
        $this->withToken($expired)->getJson('/transactions')
            ->assertStatus(401)->assertJsonPath('error', 'Invalid or expired token');
    }

    public function test_budget_recurring_items_transactions_and_report_match_stage_one(): void
    {
        $token = User::where('username', 'john')->firstOrFail()->createToken('test')->plainTextToken;
        $this->withToken($token);

        $this->getJson('/budgets/current')->assertOk()->assertJsonPath('budget', 3000);
        $this->putJson('/budgets/current', ['month' => '2026-11', 'budget' => 3000])
            ->assertOk()->assertExactJson(['month' => '2026-11', 'budget' => 3000]);
        $item = $this->postJson('/budgets/recurring-items', ['name' => ' electric ', 'amount' => 100])
            ->assertStatus(201)->json('id');
        $transaction = $this->postJson('/transactions', ['month' => '2026-11', 'name' => ' gas ', 'amount' => 40.87])
            ->assertStatus(201)->json('id');
        $this->postJson('/transactions', ['month' => '2026-10', 'name' => 'other', 'amount' => 10])->assertStatus(201);

        $adminToken = User::where('username', 'admin')->firstOrFail()->createToken('test')->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($adminToken);
        $this->getJson('/budgets/recurring-items')->assertExactJson(['items' => [
            ['id' => $item, 'name' => 'electric', 'amount' => 100],
        ]]);
        $this->getJson('/transactions')->assertJsonPath('transactions.0.name', 'gas')
            ->assertJsonPath('transactions.0.amount', 40.87);
        $this->getJson('/reports/monthly-spending?month=2026-11')->assertExactJson([
            'month' => '2026-11', 'budgeted' => 3000, 'recurring_items_total' => 100,
            'transactions_total' => 40.87, 'balance' => 2859.13,
        ]);
        $this->getJson('/reports/monthly-spending?month=2026-10')->assertExactJson([
            'month' => '2026-10', 'budgeted' => 0, 'recurring_items_total' => 100,
            'transactions_total' => 10, 'balance' => -110,
        ]);
        $this->deleteJson("/budgets/recurring-items/$item")->assertNoContent();
        $this->deleteJson("/budgets/recurring-items/$item")->assertStatus(404);
        $this->deleteJson("/transactions/$transaction")->assertNoContent();
        $this->deleteJson("/transactions/$transaction")->assertStatus(404);
    }

    public function test_invalid_inputs_and_routing_match_stage_one(): void
    {
        $token = User::where('username', 'john')->firstOrFail()->createToken('test')->plainTextToken;
        $this->withToken($token);
        $this->putJson('/budgets/current', ['budget' => 1])->assertStatus(400)->assertJsonPath('error', 'month is required');
        $this->putJson('/budgets/current', ['month' => '2026-13', 'budget' => 1])->assertStatus(400);
        $this->putJson('/budgets/current', ['month' => '2026-11', 'budget' => '1'])->assertStatus(400);
        $this->postJson('/budgets/recurring-items', ['name' => 'rent', 'amount' => 1.5])->assertStatus(400);
        $this->postJson('/transactions', ['month' => '2026-11', 'name' => 'gas', 'amount' => -1])
            ->assertStatus(400)->assertJsonPath('error', 'amount cannot be negative');
        $this->postJson('/transactions', [1, 2])->assertStatus(400);
        $this->call('POST', '/transactions', [], [], [], ['CONTENT_TYPE' => 'application/json'], '{bad json')
            ->assertStatus(400);
        $this->getJson('/reports/monthly-spending?month=invalid')->assertStatus(400);
        $this->getJson('/reports/monthly-spending?month=%202026-11%20')->assertStatus(400);
        $this->getJson('/budgets/recurring-items/abc')->assertStatus(400);
        $this->deleteJson('/transactions/abc')->assertStatus(404);
        $this->postJson('/transactions/1')->assertStatus(405)->assertHeader('Allow', 'DELETE');
        $this->putJson('/transactions')->assertStatus(405)->assertHeader('Allow', 'GET, POST');
    }

    public function test_options_requests_allow_cross_origin_clients_without_a_token(): void
    {
        $this->call('OPTIONS', '/transactions', [], [], [], [
            'HTTP_ORIGIN' => 'https://example.test',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        ])->assertOk()->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS');
    }

    public function test_regular_and_error_responses_include_stage_one_cors_headers(): void
    {
        foreach (['/', '/transactions', '/unknown'] as $path) {
            $this->get($path)->assertHeader('Access-Control-Allow-Origin', '*')
                ->assertHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
                ->assertHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization');
        }
    }

    public function test_head_requests_and_unadvertised_health_route_match_stage_one(): void
    {
        foreach ([
            '/budgets/current' => 'GET, PUT',
            '/budgets/recurring-items' => 'GET, POST',
            '/transactions' => 'GET, POST',
            '/reports/monthly-spending' => 'GET',
        ] as $path => $allowed) {
            $this->call('HEAD', $path)->assertStatus(405)->assertHeader('Allow', $allowed);
        }

        $this->getJson('/up')->assertStatus(404)
            ->assertExactJson(['success' => false, 'error' => 'Resource not found']);
    }

    public function test_demo_seeding_is_repeatable_without_resetting_existing_passwords(): void
    {
        $user = User::where('username', 'john')->firstOrFail();
        $user->update(['password' => 'changed-password']);
        $hash = $user->password;
        $this->seed();
        $this->assertSame($hash, $user->fresh()->password);
        $this->assertSame(1, User::where('username', 'john')->count());
    }
}
