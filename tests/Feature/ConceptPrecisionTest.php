<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConceptPrecisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_save_recipe_with_24_ingredients_summing_to_1000kg_with_commas_and_floats(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $kg = Unit::query()->create([
            'name' => 'kg',
            'conversion_to_kg' => 1.0,
            'dimension' => 'mass',
        ]);
        $ton = Unit::query()->create([
            'name' => 'ton',
            'conversion_to_kg' => 1000.0,
            'dimension' => 'mass',
        ]);

        $weights = [
            '543', '240', '20', '72', '30', '26', '2,6', '35', '1', '16',
            '2,5', '0,45', '7', '0,5', '1', '1', '0,3', '0,3', '0,2', '0,1',
            '0,5', '0,1', '0,2', '0,25'
        ];

        $itemsPayload = [];
        foreach ($weights as $index => $w) {
            $item = Item::query()->create([
                'name' => 'Item ' . ($index + 1),
                'default_unit_id' => $kg->id,
            ]);

            $itemsPayload[] = [
                'item_id' => $item->id,
                'weight_value' => $w,
                'weight_unit_id' => $kg->id,
            ];
        }

        $response = $this->actingAs($user)->post(route('concepts.store'), [
            'name' => 'Resep Uji 1 Ton',
            'base_weight_value' => '1',
            'base_weight_unit_id' => $ton->id,
            'items' => $itemsPayload,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('concepts', [
            'name' => 'Resep Uji 1 Ton',
            'base_weight_kg' => 1000.0,
        ]);
    }

    public function test_can_save_recipe_when_items_exceed_initial_base_weight_auto_adapting_to_real_weight(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $kg = Unit::query()->firstOrCreate(['name' => 'kg'], [
            'conversion_to_kg' => 1.0,
            'dimension' => 'mass',
        ]);
        $ton = Unit::query()->firstOrCreate(['name' => 'ton'], [
            'conversion_to_kg' => 1000.0,
            'dimension' => 'mass',
        ]);

        $itemA = Item::query()->create(['name' => 'Bahan Jagung', 'default_unit_id' => $kg->id]);
        $itemB = Item::query()->create(['name' => 'Bahan Kedelai', 'default_unit_id' => $kg->id]);

        // Target awal diset 1 ton (1000 kg), tapi total bahan dimasukkan 1005 kg (605 kg + 400 kg)
        $response = $this->actingAs($user)->post(route('concepts.store'), [
            'name' => 'Resep Lebih 1005kg',
            'base_weight_value' => '1',
            'base_weight_unit_id' => $ton->id,
            'items' => [
                [
                    'item_id' => $itemA->id,
                    'weight_value' => '605',
                    'weight_unit_id' => $kg->id,
                ],
                [
                    'item_id' => $itemB->id,
                    'weight_value' => '400',
                    'weight_unit_id' => $kg->id,
                ],
            ],
        ]);

        $response->assertSessionHasNoErrors();
        // Base weight konsep harus otomatis beradaptasi menjadi 1005 kg
        $this->assertDatabaseHas('concepts', [
            'name' => 'Resep Lebih 1005kg',
            'base_weight_kg' => 1005.0,
        ]);

        $concept = \App\Models\Concept::where('name', 'Resep Lebih 1005kg')->first();
        $this->assertNotNull($concept);
        $totalItemWeight = $concept->items()->sum('weight_kg');
        $this->assertEqualsWithDelta(1005.0, (float) $totalItemWeight, 0.001);
        $totalPercentage = $concept->items()->sum('percentage');
        $this->assertEqualsWithDelta(100.0, (float) $totalPercentage, 0.01);
    }
}
