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
}
