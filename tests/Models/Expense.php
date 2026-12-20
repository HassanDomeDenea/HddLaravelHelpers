<?php

namespace HassanDomeDenea\HddLaravelHelpers\Tests\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class Expense extends Model
{
    protected $fillable = [
        'title',
    ];

    /**
     * The invoice the expense was billed on, reached through its expense line.
     */
    public function invoice(): HasOneThrough
    {
        return $this->hasOneThrough(Invoice::class, ExpenseLine::class, 'expense_id', 'id', 'id', 'invoice_id');
    }
}
