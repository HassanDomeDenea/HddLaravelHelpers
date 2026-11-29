<?php

use HassanDomeDenea\HddLaravelHelpers\PrimeVueDataTableBackend\DataTable;
use HassanDomeDenea\HddLaravelHelpers\Tests\Models\Invoice;
use HassanDomeDenea\HddLaravelHelpers\Tests\Models\InvoiceItem;
use Illuminate\Support\Fluent;

/**
 * @param  array<string, mixed>  $payload
 */
function relationManyDataTable(array $payload): DataTable
{
    return (new DataTable)
        ->setModel(Invoice::class)
        ->setPayload(new Fluent([
            'page' => 1,
            'perPage' => -1,
            'options' => ['onlyRequestedColumns' => false, 'primaryKey' => 'id'],
            ...$payload,
        ]));
}

/**
 * @return array{0: Invoice, 1: Invoice}
 */
function invoicesWithItemDescriptions(): array
{
    $matching = Invoice::factory()->create();
    InvoiceItem::factory()->for($matching)->create(['description' => 'Steel widget']);
    $other = Invoice::factory()->create();
    InvoiceItem::factory()->for($other)->create(['description' => 'Wooden plank']);

    return [$matching, $other];
}

it('filters through a relation whose name is not its table name', function (string $filterField): void {
    [$matching] = invoicesWithItemDescriptions();

    $response = relationManyDataTable([
        'fields' => [['name' => 'items', 'filterField' => $filterField, 'source' => 'relation_many']],
        'groupedFilters' => [
            'operator' => 'and',
            'fields' => [['field' => $filterField, 'matchMode' => 'contains', 'value' => 'widget']],
        ],
    ])->proceed();

    expect($response->total)->toBe(1)
        ->and($response->data->pluck('id')->all())->toBe([$matching->id]);
})->with([
    'relation named after its method' => 'items.description',
    'relation named after its table' => 'invoice_items.description',
]);

it('filters a relation by a list of values', function (string $filterField, string $matchMode, string $filterKind): void {
    $steel = Invoice::factory()->create();
    InvoiceItem::factory()->for($steel)->create(['description' => 'Steel widget']);
    $wood = Invoice::factory()->create();
    InvoiceItem::factory()->for($wood)->create(['description' => 'Wooden plank']);
    $copper = Invoice::factory()->create();
    InvoiceItem::factory()->for($copper)->create(['description' => 'Copper wire']);

    $values = ['Steel widget', 'Copper wire'];

    $response = relationManyDataTable([
        'fields' => [['name' => 'items', 'filterField' => $filterField, 'source' => 'relation_many']],
        ...match ($filterKind) {
            'column filter' => ['filters' => [$filterField => [
                'operator' => 'and',
                'constraints' => [['value' => $values, 'matchMode' => $matchMode]],
            ]]],
            'grouped filter' => ['groupedFilters' => [
                'operator' => 'and',
                'fields' => [['field' => $filterField, 'matchMode' => $matchMode, 'value' => $values]],
            ]],
        },
    ])->proceed();

    $expectedIds = $matchMode === 'whereIn' ? [$steel->id, $copper->id] : [$wood->id];

    expect($response->data->pluck('id')->sort()->values()->all())->toBe($expectedIds);
})->with([
    'relation named after its method' => 'items.description',
    'relation named after its table' => 'invoice_items.description',
])->with(['whereIn', 'whereNotIn'])->with(['column filter', 'grouped filter']);

it('searches a relation whose name is not its table name from the global filter', function (): void {
    [$matching] = invoicesWithItemDescriptions();

    $response = relationManyDataTable([
        'fields' => [
            ['name' => 'customer_name'],
            ['name' => 'items', 'filterField' => 'invoice_items.description', 'source' => 'relation_many'],
        ],
        'globalFilters' => ['customer_name', 'invoice_items.description'],
        'filters' => ['_global' => ['value' => 'widget', 'matchMode' => 'contains']],
    ])->proceed();

    expect($response->total)->toBe(1)
        ->and($response->data->pluck('id')->all())->toBe([$matching->id]);
});
