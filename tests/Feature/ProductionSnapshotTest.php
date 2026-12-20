<?php

namespace Tests\Feature;

use App\Models\Concept;
use App\Models\Item;
use App\Models\Production;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionSnapshotTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_accepts_rounding_drift_and_rejects_invalid_totals(): void
    {
        $unit = Unit::create(['name' => 'kg', 'conversion_to_kg' => 1, 'dimension' => 'mass']);
        $concept = Concept::create(['name' => 'Resep uji', 'base_weight_kg' => 100]);
        foreach (range(1, 6) as $index) {
            $item = Item::create(['name' => 'Bahan '.$index, 'default_unit_id' => $unit->id]);
            $concept->items()->create(['item_id' => $item->id, 'percentage' => 16.6667]);
        }

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $payload = [
            'name' => 'Produksi uji',
            'concept_id' => $concept->id,
            'target_weight_value' => 6000,
            'target_weight_unit_id' => $unit->id,
        ];
        $this->post(route('productions.store'), $payload)->assertSessionHasNoErrors();
        $production = Production::sole();
        $this->assertEquals(6000, $production->items()->sum('weight_kg'));
        $this->get(route('productions.show', $production))->assertOk();

        $concept->items()->update(['percentage' => 15]);
        $this->post(route('productions.store'), $payload)->assertSessionHasErrors('concept_items');
        $this->assertDatabaseCount('productions', 1);
    }
}
