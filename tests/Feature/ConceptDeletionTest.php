<?php

namespace Tests\Feature;

use App\Models\Concept;
use App\Models\LaporanSore;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConceptDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_reference_blocks_deletion_and_explains_why(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $concept = Concept::create(['name' => 'Resep laporan', 'base_weight_kg' => 1]);
        $report = LaporanSore::create([
            'location_id' => Location::create(['name' => 'Lokasi uji'])->id,
            'tanggal' => today(),
            'user_id' => $user->id,
        ]);
        $detail = $report->details()->create([
            'konsep_id' => $concept->id,
            'section' => 'stock',
            'jumlah' => 1,
            'satuan' => 'kg',
        ]);

        $this->actingAs($user)->get(route('concepts.show', $concept))->assertOk();
        $this->followingRedirects()->delete(route('concepts.destroy', $concept))
            ->assertOk()->assertSee('Konsep tidak bisa dihapus karena masih digunakan di laporan sore.');
        $this->assertModelExists($concept);
        $this->assertModelExists($detail);
    }

    public function test_unused_concept_can_be_deleted(): void
    {
        $concept = Concept::create(['name' => 'Resep bebas', 'base_weight_kg' => 1]);
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->delete(route('concepts.destroy', $concept))->assertRedirect(route('concepts.index'));
        $this->assertModelMissing($concept);
    }
}
