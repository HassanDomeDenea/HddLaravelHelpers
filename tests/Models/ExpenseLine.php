<?php

namespace HassanDomeDenea\HddLaravelHelpers\Tests\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExpenseLine extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'expense_id',
        'invoice_id',
    ];
}
