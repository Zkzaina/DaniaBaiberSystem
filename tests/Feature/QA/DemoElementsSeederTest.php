<?php

use App\Models\ContractElement;
use Database\Seeders\DemoElementsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('QA the demo seeder adds the prototype elements once, in its order', function () {
    $this->seed(DemoElementsSeeder::class);
    $this->seed(DemoElementsSeeder::class);

    expect(ContractElement::query()->ordered()->pluck('name')->all())->toBe(DemoElementsSeeder::NAMES)
        ->and(ContractElement::count())->toBe(10);
});
