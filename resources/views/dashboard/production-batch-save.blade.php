<style>
    .group-card .group-item-form, .detail-card-header .inline-form { align-items:center; flex-wrap:wrap; }
    .group-card .group-item-form .unit-select { width:112px; }
    .group-card .group-item-form .weight-input { width:108px; }
    .group-card .group-item-form .btn, .detail-card-header .inline-form .btn { min-height:40px; }
    .draft-items { margin:14px 0 8px; border:1px solid var(--border); border-radius:10px; background:var(--card); overflow:hidden; }
    .draft-items ~ .empty-mini, [data-draft-batches]:not(:empty) ~ .empty-mini { display:none; }
    .draft-line { display:grid; grid-template-columns:minmax(0,1fr) minmax(95px,20%) 80px; gap:14px; align-items:center; padding:10px 16px; font-size:13px; }
    .draft-line + .draft-line { border-top:1px solid var(--border); }
    .draft-line > :first-child { overflow-wrap:anywhere; }
    .draft-line > :nth-child(2) { text-align:right; font-variant-numeric:tabular-nums; }
    .draft-line > :last-child { justify-self:end; }
    .draft-heading { color:var(--text-secondary); font-weight:600; font-size:12px; background:var(--primary-light); }
    .batch-footer { display:flex; align-items:center; justify-content:flex-end; gap:16px; padding:14px 18px; border:1px solid var(--border); border-radius:14px; background:var(--card); }
    #batch-save-status { margin:0; color:var(--text-secondary); font-size:13px; }
    #batch-save { min-width:116px; }
    #batch-save:disabled { opacity:.55; cursor:default; }
    @media (max-width:700px) {
        .group-card .group-item-form .item-select { flex-basis:100%; }
        .group-card .group-item-form .weight-input, .group-card .group-item-form .unit-select { flex:1 1 40%; min-width:0; }
        .group-card .group-item-form .btn { margin-left:auto; }
        .draft-line { grid-template-columns:minmax(0,1fr) auto auto; padding:10px 8px; gap:8px; font-size:12px; }
        .batch-footer { padding:12px; gap:10px; }
        #batch-save { min-width:90px; }
    }
</style>
<template id="draft-items-template">
    <div class="draft-items">
        <div class="draft-line draft-heading"><span>Item baru</span><span>Berat</span><span>Aksi</span></div>
    </div>
</template>
<div class="content-section batch-footer">
    <p id="batch-save-status" role="status"></p>
    <button type="button" class="btn btn-primary" id="batch-save"
        data-url="{{ route('production-batches.store', $production) }}"
        data-token="{{ csrf_token() }}" data-available="{{ $tabAvailableKg }}" disabled>Simpan</button>
</div>
<template id="batch-draft">
    <div class="group-card">
        <div class="group-card-header">
            <strong class="group-name"></strong>
            <button type="button" class="btn btn-sm" data-remove-batch>Batal Tambah</button>
        </div>
        <form class="group-item-form" data-batch-type>
                            
                            <select required name="item_id" class="item-select">
                                <option value="">Pilih Item</option>
                                @foreach ($items as $item)
                                    <option value="{{ $item->id }}">{{ $item->name }}</option>
                                @endforeach
                            </select>
                            <input type="number" step="0.0001" required min="0.0001" name="weight_value" class="weight-input" placeholder="Berat">
                            <select name="weight_unit_id" class="unit-select">
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}" data-conversion="{{ $unit->conversion_to_kg }}">{{ $unit->name }}</option>
                                @endforeach
                            </select>
                            <label class="dosis-check">
                                <input type="checkbox" name="is_dosis" value="1" class="dosis-toggle">
                                <span>Dosis</span>
                            </label>
                            <button class="btn btn-primary btn-sm" type="submit">Tambah Item</button>
                        </form>
    </div>
</template>
<script src="{{ asset('js/production-batch.js') }}?v=20261216b" defer></script>
