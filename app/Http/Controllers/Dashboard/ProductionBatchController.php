<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Production;
use App\Models\Unit;
use App\Services\ProductionTabService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductionBatchController extends Controller
{
    public function store(Request $request, Production $production, ProductionTabService $tabs)
    {
        $data = $request->validate([
            'batches' => ['required', 'array', 'min:1'],
            'batches.*.type' => ['required', Rule::in(['group', 'tab'])],
            'batches.*.id' => ['nullable', 'integer'],
            'batches.*.name' => ['required_without:batches.*.id', 'nullable', 'string', 'max:255'],
            'batches.*.input_weight_value' => ['nullable', 'numeric', 'min:0.0001'],
            'batches.*.input_weight_unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'batches.*.items' => ['present', 'array'],
            'batches.*.items.*.item_id' => ['required', 'integer', 'exists:items,id'],
            'batches.*.items.*.weight_value' => ['required', 'numeric', 'min:0.0001'],
            'batches.*.items.*.weight_unit_id' => ['required', 'integer', 'exists:units,id'],
            'batches.*.items.*.is_dosis' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($data, $production, $tabs) {
            $production = Production::lockForUpdate()->findOrFail($production->id);

            foreach ($data['batches'] as $batch) {
                $isTab = $batch['type'] === 'tab';
                $relation = $isTab ? $production->tabs() : $production->groups();

                if (isset($batch['id'])) {
                    $parent = $relation->findOrFail($batch['id']);
                } elseif ($isTab) {
                    if (! isset($batch['input_weight_value'], $batch['input_weight_unit_id']) || ! $production->items()->exists()) {
                        throw ValidationException::withMessages(['batches' => 'Split TAB memerlukan berat, satuan, dan snapshot produksi.']);
                    }

                    $unit = Unit::findOrFail($batch['input_weight_unit_id']);
                    $parent = $tabs->createTab($production, $batch['name'], $batch['input_weight_value'] * $unit->conversion_to_kg);
                } else {
                    $parent = $relation->create(['name' => $batch['name']]);
                }

                foreach ($batch['items'] as $item) {
                    $unit = Unit::findOrFail($item['weight_unit_id']);
                    $parent->items()->create(Arr::only($item, ['item_id', 'is_dosis']) + [
                        'weight_kg' => $item['weight_value'] * $unit->conversion_to_kg,
                        'weight_input_value' => $item['weight_value'],
                        'weight_input_unit_id' => $unit->id,
                    ]);
                }
            }
        });

        return response()->json(['message' => 'Golongan dan TAB disimpan.']);
    }
}
