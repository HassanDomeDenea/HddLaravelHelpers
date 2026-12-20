<?php

use HassanDomeDenea\HddLaravelHelpers\PrimeVueDataTableBackend\DataTable;
use HassanDomeDenea\HddLaravelHelpers\Tests\Models\Expense;
use HassanDomeDenea\HddLaravelHelpers\Tests\Models\ExpenseLine;
use HassanDomeDenea\HddLaravelHelpers\Tests\Models\ExpenseNote;
use HassanDomeDenea\HddLaravelHelpers\Tests\Models\Invoice;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Fluent;

/**
 * A data table whose one column is the invoice number reached through `$relation`, searched for
 * `$search`.
 *
 * @param  class-string<Model>  $model
 * @return list<int>
 */
function idsFoundThroughInvoiceNumber(string $model, string $relation, string $search): array
{
    return (new DataTable)
        ->setModel($model)
        ->setPayload(new Fluent([
            'page' => 1,
            'perPage' => -1,
            'options' => ['onlyRequestedColumns' => false, 'primaryKey' => 'id'],
            'fields' => [['name' => 'number', 'relation' => $relation]],
            'globalFilters' => ["$relation.number"],
            'filters' => ['_global' => ['value' => $search, 'matchMode' => 'contains']],
            'sorts' => [['field' => "$relation.number", 'direction' => 'asc']],
        ]))
        ->proceed()
        ->data
        ->pluck('id')
        ->all();
}

function billExpense(Expense $expense, string $invoiceNumber): ExpenseLine
{
    $invoice = Invoice::factory()->create(['number' => $invoiceNumber]);

    return ExpenseLine::create(['expense_id' => $expense->id, 'invoice_id' => $invoice->id]);
}

beforeEach(function (): void {
    Schema::create('expenses', function (Blueprint $table): void {
        $table->id();
        $table->string('title');
        $table->timestamps();
    });
    Schema::create('expense_lines', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('expense_id')->constrained();
        $table->foreignId('invoice_id')->constrained();
        $table->timestamps();
        $table->softDeletes();
    });
    Schema::create('expense_notes', function (Blueprint $table): void {
        $table->id();
        $table->string('body');
        $table->foreignId('expense_id')->constrained();
        $table->timestamps();
    });
});

it('searches a column reached through a has-one-through relation', function (): void {
    $billed = Expense::create(['title' => 'Fuel']);
    billExpense($billed, 'INV-7301');
    $other = Expense::create(['title' => 'Oil']);
    billExpense($other, 'INV-4410');
    Expense::create(['title' => 'Unbilled']);

    expect(idsFoundThroughInvoiceNumber(Expense::class, 'invoice', '7301'))->toBe([$billed->id]);
});

it('leaves out the invoice behind a deleted intermediate row', function (): void {
    $expense = Expense::create(['title' => 'Fuel']);
    billExpense($expense, 'INV-7301')->delete();

    expect(idsFoundThroughInvoiceNumber(Expense::class, 'invoice', '7301'))->toBe([]);
});

it('searches a has-one-through relation nested under another relation', function (): void {
    $billed = Expense::create(['title' => 'Fuel']);
    billExpense($billed, 'INV-7301');
    $note = ExpenseNote::create(['body' => 'Paid in cash', 'expense_id' => $billed->id]);
    ExpenseNote::create(['body' => 'Unbilled', 'expense_id' => Expense::create(['title' => 'Oil'])->id]);

    expect(idsFoundThroughInvoiceNumber(ExpenseNote::class, 'expense.invoice', '7301'))->toBe([$note->id]);
});
