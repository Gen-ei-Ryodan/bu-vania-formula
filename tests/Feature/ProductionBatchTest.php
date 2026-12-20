<?php

namespace Tests\Feature;

use App\Models\Concept;
use App\Models\Item;
use App\Models\Production;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionBatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_save_creates_groups_tabs_and_items_atomically(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $unit = Unit::create(['name' => 'kg', 'dimension' => 'mass', 'conversion_to_kg' => 1]);
        $item = Item::create(['name' => 'Jagung', 'default_unit_id' => $unit->id]);
        $concept = Concept::create(['name' => 'Resep', 'base_weight_kg' => 10]);

        foreach (['biasa' => 'productions', 'treatment' => 'treatments'] as $type => $route) {
            $production = Production::create([
                'name' => $type, 'production_type' => $type,
                'concept_id' => $concept->id, 'target_weight_kg' => 10,
            ]);
            $production->items()->create(['item_id' => $item->id, 'weight_kg' => 10, 'source' => 'concept']);
            $ingredient = ['item_id' => $item->id, 'weight_value' => 1, 'weight_unit_id' => $unit->id, 'is_dosis' => true];
            $batches = [
                ['type' => 'group', 'name' => 'Golongan', 'items' => [$ingredient]],
                ['type' => 'tab', 'name' => 'Split', 'input_weight_value' => 11, 'input_weight_unit_id' => $unit->id, 'items' => [$ingredient]],
            ];

            $this->get(route($route.'.show', $production))->assertOk()->assertSee('id="batch-save"', false);
            $endpoint = route('production-batches.store', $production);
            $this->postJson($endpoint, ['batches' => $batches])->assertUnprocessable();
            $this->assertFalse($production->groups()->exists());
            $batches[1]['input_weight_value'] = 4;
            $this->postJson($endpoint, ['batches' => $batches])->assertOk();
            $this->assertEquals(1, $production->groups()->sole()->items()->sole()->weight_kg);
            $tab = $production->tabs()->sole();
            $this->assertEquals(6, $tab->remaining_weight_kg);
            $this->assertEquals(1, $tab->items()->sole()->weight_kg);
        }
    }
}
