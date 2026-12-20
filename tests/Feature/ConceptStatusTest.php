<?php

namespace Tests\Feature;

use App\Models\Concept;
use App\Models\Item;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConceptStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_set_status_and_filter_concepts(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $unit = Unit::create(['name' => 'kg', 'conversion_to_kg' => 1, 'dimension' => 'mass']);
        $item = Item::create(['name' => 'Jagung', 'default_unit_id' => $unit->id]);
        $payload = [
            'name' => 'Resep Jagung',
            'is_active' => '0',
            'base_weight_value' => 1,
            'base_weight_unit_id' => $unit->id,
            'items' => [['item_id' => $item->id, 'weight_value' => 1, 'weight_unit_id' => $unit->id]],
        ];

        $this->get(route('concepts.create'))->assertOk()->assertSee('concept-status');
        $this->post(route('concepts.store'), $payload)->assertSessionHasNoErrors();
        $concept = Concept::sole();
        $this->assertFalse($concept->is_active);
        $this->get(route('concepts.index', ['name' => 'Jagung', 'is_active' => '0']))
            ->assertOk()->assertSee('Resep Jagung');
        $this->get(route('concepts.index', ['is_active' => '1']))
            ->assertOk()->assertDontSee('Resep Jagung');

        $this->get(route('concepts.edit', $concept))->assertOk()->assertSee('concept-status');
        $payload['is_active'] = '1';
        $this->put(route('concepts.update', $concept), $payload)->assertSessionHasNoErrors();
        $this->assertTrue($concept->refresh()->is_active);
    }
}
