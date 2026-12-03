<?php

namespace App\Http\Controllers;

use App\Models\CurrentBudget;
use App\Models\RecurringItem;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class FinanceController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Simple Finance Management API',
            'endpoints' => [
                'POST /login' => 'Get a bearer token',
                'GET /budgets/current' => 'Get the current monthly budget',
                'PUT /budgets/current' => 'Create or replace the current monthly budget',
                'GET /budgets/recurring-items' => 'Get recurring budget items',
                'POST /budgets/recurring-items' => 'Create a recurring budget item',
                'DELETE /budgets/recurring-items/{id}' => 'Delete a recurring budget item',
                'GET /transactions' => 'Get transactions',
                'POST /transactions' => 'Create a transaction',
                'DELETE /transactions/{id}' => 'Delete a transaction',
                'GET /reports/monthly-spending?month=YYYY-MM' => 'Get monthly spending totals',
            ],
        ]);
    }

    public function currentBudget(): JsonResponse
    {
        return response()->json($this->budget());
    }

    public function saveBudget(Request $request): JsonResponse
    {
        $input = json_decode($request->getContent());
        if (! is_object($input)) {
            return $this->error('Body must be a valid JSON object');
        }
        if (! property_exists($input, 'month')) {
            return $this->error('month is required');
        }
        if (! property_exists($input, 'budget')) {
            return $this->error('budget is required');
        }
        if (! $this->validMonth($input->month)) {
            return $this->error('month must use YYYY-MM format');
        }
        if (! is_int($input->budget) && ! is_float($input->budget)) {
            return $this->error('budget must be a number');
        }

        CurrentBudget::updateOrCreate(['id' => 1], [
            'month' => $input->month,
            'budget' => $input->budget,
        ]);

        return response()->json(['month' => $input->month, 'budget' => $input->budget]);
    }

    public function recurringItems(): JsonResponse
    {
        $items = RecurringItem::orderBy('id')->get()->map(fn (RecurringItem $item) => [
            'id' => (int) $item->id,
            'name' => $item->name,
            'amount' => (int) $item->amount,
        ]);

        return response()->json(['items' => $items]);
    }

    public function createRecurringItem(Request $request): JsonResponse
    {
        $input = json_decode($request->getContent());
        if (! is_object($input) || ! property_exists($input, 'name') || ! property_exists($input, 'amount')) {
            return $this->error('name and amount are required');
        }
        if (! is_string($input->name) || trim($input->name) === '') {
            return $this->error('name must be a non-empty string');
        }
        if (! is_int($input->amount) || $input->amount <= 0) {
            return $this->error('amount must be a positive integer');
        }

        $item = RecurringItem::create(['name' => trim($input->name), 'amount' => $input->amount]);

        return response()->json(['id' => (int) $item->id], 201);
    }

    public function deleteRecurringItem(string $id): JsonResponse|Response
    {
        if (! RecurringItem::whereKey($id)->delete()) {
            return $this->error('Recurring item not found', 404);
        }

        return response()->noContent();
    }

    public function transactions(): JsonResponse
    {
        $transactions = Transaction::orderBy('id')->get()->map(fn (Transaction $transaction) => [
            'id' => (int) $transaction->id,
            'month' => $transaction->month,
            'name' => $transaction->name,
            'amount' => 0 + $transaction->amount,
        ]);

        return response()->json(['transactions' => $transactions]);
    }

    public function createTransaction(Request $request): JsonResponse
    {
        $input = json_decode($request->getContent());
        if (! is_object($input) || ! property_exists($input, 'month')
            || ! property_exists($input, 'name') || ! property_exists($input, 'amount')) {
            return $this->error('month, name and amount are required');
        }
        if (! $this->validMonth($input->month)) {
            return $this->error('month must use YYYY-MM format');
        }
        if (! is_string($input->name) || trim($input->name) === '') {
            return $this->error('name must be a non-empty string');
        }
        if (! is_int($input->amount) && ! is_float($input->amount)) {
            return $this->error('amount must be a number');
        }
        if ($input->amount < 0) {
            return $this->error('amount cannot be negative');
        }

        $transaction = Transaction::create([
            'month' => $input->month,
            'name' => trim($input->name),
            'amount' => $input->amount,
        ]);

        return response()->json(['id' => (int) $transaction->id], 201);
    }

    public function deleteTransaction(string $id): JsonResponse|Response
    {
        if (! Transaction::whereKey($id)->delete()) {
            return $this->error('Transaction not found', 404);
        }

        return response()->noContent();
    }

    public function monthlySpending(Request $request): JsonResponse
    {
        $month = $request->query('month');
        if (! $this->validMonth($month)) {
            return $this->error('month must use YYYY-MM format');
        }

        $budget = $this->budget();
        $budgeted = $budget['month'] === $month ? $budget['budget'] : 0;
        $recurring = 0 + RecurringItem::sum('amount');
        $transactions = 0 + Transaction::where('month', $month)->sum('amount');

        return response()->json([
            'month' => $month,
            'budgeted' => $budgeted,
            'recurring_items_total' => $recurring,
            'transactions_total' => $transactions,
            'balance' => round($budgeted - $recurring - $transactions, 2),
        ]);
    }

    private function budget(): array
    {
        $budget = CurrentBudget::find(1);

        return $budget
            ? ['month' => $budget->month, 'budget' => 0 + $budget->budget]
            : ['month' => date('Y-m'), 'budget' => 3000];
    }

    private function validMonth(mixed $month): bool
    {
        return is_string($month) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1;
    }

    private function error(string $message, int $status = 400): JsonResponse
    {
        return response()->json(['error' => $message], $status);
    }
}
