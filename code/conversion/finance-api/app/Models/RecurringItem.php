<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecurringItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'amount'];
}
