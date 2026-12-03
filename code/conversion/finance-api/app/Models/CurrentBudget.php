<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CurrentBudget extends Model
{
    protected $table = 'current_budget';

    public $timestamps = false;

    protected $fillable = ['id', 'month', 'budget'];
}
