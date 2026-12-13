<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Target extends Model
{
    public const MONTHLY = 'bulanan';

    public const DAILY = 'harian';

    protected $fillable = ['type', 'period', 'amount'];

    protected $casts = ['amount' => 'integer'];
}
