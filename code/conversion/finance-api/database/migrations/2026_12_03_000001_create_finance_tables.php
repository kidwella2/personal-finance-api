<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('current_budget', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->char('month', 7);
            $table->decimal('budget', 15, 2);
        });

        Schema::create('recurring_items', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->unsignedInteger('amount');
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->increments('id');
            $table->char('month', 7)->index();
            $table->string('name');
            $table->decimal('amount', 15, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('recurring_items');
        Schema::dropIfExists('current_budget');
    }
};
