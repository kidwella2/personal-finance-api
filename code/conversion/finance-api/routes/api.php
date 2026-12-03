<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\FinanceController;
use Illuminate\Support\Facades\Route;

Route::any('/', [FinanceController::class, 'index']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/budgets/current', [FinanceController::class, 'currentBudget']);
    Route::put('/budgets/current', [FinanceController::class, 'saveBudget']);
    Route::get('/budgets/recurring-items', [FinanceController::class, 'recurringItems']);
    Route::post('/budgets/recurring-items', [FinanceController::class, 'createRecurringItem']);
    Route::delete('/budgets/recurring-items/{id}', [FinanceController::class, 'deleteRecurringItem']);
    Route::get('/transactions', [FinanceController::class, 'transactions']);
    Route::post('/transactions', [FinanceController::class, 'createTransaction']);
    Route::delete('/transactions/{id}', [FinanceController::class, 'deleteTransaction'])->where('id', '[0-9]+');
    Route::get('/reports/monthly-spending', [FinanceController::class, 'monthlySpending']);
});
