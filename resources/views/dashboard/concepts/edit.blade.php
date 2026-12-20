<x-layouts.dashboard title="Edit Konsep" heading="Edit Konsep">
    <div class="page-hero">
        <h1>Edit Konsep</h1>
        <p>{{ $concept->name }}</p>
    </div>

    <form method="POST" action="{{ route('concepts.update', $concept) }}">
        @csrf
        @method('PUT')
        <div class="content-section">
            <div class="form-card">
                <div class="form-card-header"><h3>Informasi Konsep</h3></div>
                <div class="form-card-body">
                    <div class="form-grid">
                        <div class="field">
                            <div class="label">Nama</div>
                            <input type="text" name="name" value="{{ old('name', $concept->name) }}" placeholder="Resep A" required>
                        </div>
                        <div class="field">
                            <label class="label" for="concept-status">Status</label>
                            <select id="concept-status" name="is_active">
                                <option value="1" @selected((string) old('is_active', (int) $concept->is_active) === '1')>Aktif</option>
                                <option value="0" @selected((string) old('is_active', (int) $concept->is_active) === '0')>Tidak Aktif</option>
                            </select>
                        </div>
                        <div class="field">
                            <div class="label">Konsep Dari</div>
                            <select name="pembuat_id">
                                <option value="">- Pilih Konsep Dari -</option>
                                @foreach ($pembuats as $pembuat)
                                    <option value="{{ $pembuat->id }}" @selected((int) old('pembuat_id', $concept->pembuat_id) === $pembuat->id)>{{ $pembuat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <div class="label">Tanggal Mulai</div>
                            <input type="date" name="start_date" value="{{ old('start_date', optional($concept->start_date)->format('Y-m-d')) }}">
                        </div>
                        <div class="field">
                            <div class="label">Keterangan</div>
                            <input type="text" name="notes" value="{{ old('notes', $concept->notes) }}" placeholder="Keterangan konsep...">
                        </div>
                        <div class="field form-grid-full">
                            <div class="label">Berat Dasar</div>
                            <div class="input-group" style="max-width: 400px;">
                                <input type="number" step="0.0001" name="base_weight_value" id="base-weight-value" value="{{ old('base_weight_value', $concept->base_weight_kg) }}" placeholder="1">
                                <select name="base_weight_unit_id" id="base-weight-unit">
                                    @php($u = (int) old('base_weight_unit_id', 0))
                                    @foreach ($units as $unit)
                                        @if ($unit->conversion_to_kg == 1) @php($u = $u ?: $unit->id) @endif
                                        <option value="{{ $unit->id }}" @selected((isset($u) && $u === $unit->id))>{{ $unit->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="content-section">
            <div class="card" data-repeatable>
                <div class="card-header">
                    <h3>Komposisi Item</h3>
                    <button class="btn btn-primary btn-sm" data-repeatable-add type="button">+ Tambah Baris</button>
                </div>
                <div class="card-body">
                    <div class="stack" data-repeatable-list></div>

                    <template>
                        <div class="repeatable-row" data-repeatable-row>
                            <div class="grid-form-row">
                                <div class="field">
                                    <div class="label">Item</div>
                                    <div class="item-combo" style="position: relative;">
                                        <input type="text" class="item-combo-text" placeholder="Cari item..." autocomplete="off">
                                        <input type="hidden" data-name="item_id" value="">
                                        <div class="item-combo-menu" style="display: none; position: absolute; z-index: 50; top: calc(100% + 4px); left: 0; right: 0; max-height: 240px; overflow-y: auto; background: var(--card); border: 1px solid var(--border); border-radius: 8px; box-shadow: 0 8px 24px rgba(0,0,0,.12);"></div>
                                    </div>
                                </div>
                                <div class="field">
                                    <div class="label">Percentage (%)</div>
                                    <input data-name="percentage" type="number" step="0.0001" readonly>
                                </div>
                                <div class="field">
                                    <div class="label">Berat</div>
                                    <input data-name="weight_value" type="number" step="0.0001" placeholder="1" data-calc-percentage>
                                </div>
                                <div class="field">
                                    <div class="label">Unit</div>
                                    <select data-name="weight_unit_id">
                                        <option value="">-</option>
                                        @foreach ($units as $unit)
                                            <option value="{{ $unit->id }}" {{ $unit->conversion_to_kg == 1 ? 'selected' : '' }}>{{ $unit->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="field">
                                    <div class="label">Biaya</div>
                                    <div data-item-price class="field-hint">Rp0</div>
                                </div>
                                <div style="display: flex; align-items: center; justify-content: center;">
                                    <button class="btn btn-danger btn-sm" data-repeatable-remove type="button">Hapus</button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <div class="content-section">
            <div class="summary-box">
                <div class="summary-item">
                    <div class="label">Total Berat (kg)</div>
                    <div class="value" id="total-weight-display">0.0000</div>
                </div>
                <div class="summary-item">
                    <div class="label">Target Berat Dasar (kg)</div>
                    <div class="value" id="target-weight-display">0.0000</div>
                </div>
                <div class="summary-item">
                    <div class="label">Kurang (kg)</div>
                    <div class="value" id="remaining-weight-display" style="color: var(--danger);">0.0000</div>
                </div>
                <div class="summary-item">
                    <div class="label">Total Harga Resep</div>
                    <div class="value" id="total-price-display">Rp0</div>
                </div>
            </div>
        </div>

        <div class="content-section" style="display: flex; gap: 8px; justify-content: flex-end;">
            <a class="btn btn-ghost" href="{{ route('concepts.show', $concept) }}">Batal</a>
            <button class="btn btn-primary btn-lg" type="submit">Update Konsep</button>
        </div>
    </form>

    @push('scripts')
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const units = @json($unitsData ?? []);
        window.items = @json($itemsData ?? []);
        const items = window.items;
        const previousItems = {{ Illuminate\Support\Js::from(old('items')) }};
        const baseWeightInput = document.getElementById('base-weight-value');
        const baseWeightUnit = document.getElementById('base-weight-unit');

        function getUnitConversion(unitId) {
            if (!unitId) return 1;
            const unit = units[unitId];
            return parseFloat(typeof unit === 'object' ? (unit.conversion_to_kg || 1) : (unit || 1));
        }

        function getUnitDimension(unitId) { return units[unitId]?.dimension || null; }

        function getBaseKg() { return (parseFloat(baseWeightInput.value) || 0) * getUnitConversion(baseWeightUnit.value); }

        function getTotalWeightKg(excludeRow) {
            let total = 0;
            document.querySelectorAll('[data-repeatable-row]').forEach(row => {
                if (row === excludeRow) return;
                const weight = parseFloat(row.querySelector('[data-calc-percentage]').value) || 0;
                total += weight * getUnitConversion(row.querySelector('[data-name="weight_unit_id"]').value);
            });
            return total;
        }

        function recalcRow(row) {
            const weightInput = row.querySelector('[data-calc-percentage]');
            const pctInput = row.querySelector('[data-name="percentage"]');
            const unitSelect = row.querySelector('[data-name="weight_unit_id"]');
            const weight = (parseFloat(weightInput.value) || 0) * getUnitConversion(unitSelect.value);
            const baseKg = getBaseKg();
            if (baseKg > 0 && weight > 0) {
                pctInput.value = ((weight / baseKg) * 100).toFixed(4);
            } else { pctInput.value = ''; }

            const item = items[row.querySelector('[data-name="item_id"]').value];
            const compatible = item && (!item.price_unit_dimension || item.price_unit_dimension === getUnitDimension(unitSelect.value));
            const cost = compatible && item.price_unit_value > 0 && item.price_unit_conversion_to_kg > 0
                ? (item.price / (item.price_unit_value * item.price_unit_conversion_to_kg)) * weight
                : 0;
            row.dataset.itemCost = cost;
            row.dataset.itemCost = cost;
            row.querySelector('[data-item-price]').textContent = 'Rp' + Math.round(cost).toLocaleString('id-ID');
        }

        function recalcAll() { document.querySelectorAll('[data-repeatable-row]').forEach(recalcRow); updateWeightInfo(); }

        function updateWeightInfo() {
            const baseKg = getBaseKg();
            let totalKg = 0;
            document.querySelectorAll('[data-repeatable-row]').forEach(row => {
                totalKg += (parseFloat(row.querySelector('[data-calc-percentage]').value) || 0) * getUnitConversion(row.querySelector('[data-name="weight_unit_id"]').value);
            });
            const remaining = baseKg - totalKg;
            document.getElementById('target-weight-display').textContent = baseKg.toFixed(4);
            document.getElementById('total-weight-display').textContent = totalKg.toFixed(4);
            document.getElementById('remaining-weight-display').textContent = remaining >= 0 ? remaining.toFixed(4) : '0.0000';
            let totalPrice = 0;
            document.querySelectorAll('[data-repeatable-row]').forEach(row => {
                totalPrice += parseFloat(row.dataset.itemCost || 0);
            });
            document.getElementById('total-price-display').textContent = 'Rp' + totalPrice.toLocaleString('id-ID');
        }

        function updateItemOptions() {
            const selectedIds = new Set();
            const selects = document.querySelectorAll('[data-repeatable-row] select[data-name="item_id"]');
            selects.forEach(sel => { if (sel.value) selectedIds.add(sel.value); });
            selects.forEach(sel => {
                const val = sel.value;
                sel.querySelectorAll('option').forEach(opt => {
                    opt.disabled = !!(opt.value && selectedIds.has(opt.value) && opt.value !== val);
                });
            });
        }

        function attachRowListeners(row) {
            if (row.dataset.listenerAttached === '1') return;
            row.dataset.listenerAttached = '1';
            row.querySelector('[data-calc-percentage]').addEventListener('input', recalcAll);
            row.querySelector('[data-name="weight_unit_id"]').addEventListener('change', recalcAll);
            row.querySelector('[data-name="item_id"]').addEventListener('change', () => { updateItemOptions(); recalcAll(); });
        }

        baseWeightInput?.addEventListener('input', recalcAll);
        baseWeightUnit?.addEventListener('change', recalcAll);

        listRemovalListener();
        function listRemovalListener() {
            document.querySelector('[data-repeatable-list]').addEventListener('click', function (event) {
                const button = event.target.closest('[data-repeatable-remove]');
                if (!button) return;
                setTimeout(() => {
                    const totalKg = getTotalWeightKg();
                    if (totalKg > 0) {
                        baseWeightInput.value = Number((totalKg / getUnitConversion(baseWeightUnit.value)).toFixed(6));
                    }
                    recalcAll();
                }, 0);
            });
        }

        const observer = new MutationObserver(() => { document.querySelectorAll('[data-repeatable-row]').forEach(attachRowListeners); recalcAll(); updateItemOptions(); });
        const list = document.querySelector('[data-repeatable-list]');
        if (list) observer.observe(list, { childList: true });
        document.querySelectorAll('[data-repeatable-row]').forEach(attachRowListeners);

        // Prefill existing — clear list first to remove empty row from app.js
        const existingItems = @json($concept->items);
        const listContainer = document.querySelector('[data-repeatable-list]');
        const template = document.querySelector('[data-repeatable] template');
        listContainer.innerHTML = '';
        let kgUnitId = null;
        for (const [id, conv] of Object.entries(units)) {
            const val = typeof conv === 'object' ? parseFloat(conv.conversion_to_kg || 1) : parseFloat(conv || 1);
            if (val === 1) { kgUnitId = id; break; }
        }
        existingItems.forEach(function (item) {
            const clone = template.content.firstElementChild.cloneNode(true);
            listContainer.appendChild(clone);
            clone.querySelector('[data-name="item_id"]').value = item.item_id;
            clone.querySelector('.item-combo-text').value = (item.item && item.item.name) || window.itemNames[item.item_id] || '';
            clone.querySelector('[data-name="percentage"]').value = item.percentage;
            clone.querySelector('[data-calc-percentage]').value = item.weight_kg;
            if (kgUnitId) clone.querySelector('[data-name="weight_unit_id"]').value = kgUnitId;
            attachRowListeners(clone);
            clone.querySelector('[data-repeatable-remove]').addEventListener('click', function () {
                clone.remove();
                refreshRowNames();
                const totalKg = getTotalWeightKg();
                if (totalKg > 0) {
                    baseWeightInput.value = Number((totalKg / getUnitConversion(baseWeightUnit.value)).toFixed(6));
                }
                recalcAll();
            });
        });
        // Set name attributes for form submission (mirroring app.js refreshNames)
        refreshRowNames();
        recalcAll();
        updateItemOptions();

        function refreshRowNames() {
            const listContainer = document.querySelector('[data-repeatable-list]');
            listContainer.querySelectorAll('[data-repeatable-row]').forEach(function (row, index) {
                row.querySelectorAll('[data-name]').forEach(function (el) {
                    if (el.tagName !== 'INPUT' && el.tagName !== 'SELECT') return;
                    const base = el.getAttribute('data-name');
                    if (!base) return;
                    el.name = 'items[' + index + '][' + base + ']';
                });
            });
        }

        if (Array.isArray(previousItems)) {
            baseWeightInput.form.previousItems = previousItems;
        }
        baseWeightInput.form.addEventListener('submit', function (e) {
            const baseKg = getBaseKg();
            let totalItemKg = 0;
            let hasWeightInput = false;

            document.querySelectorAll('[data-repeatable-row]').forEach(row => {
                const wVal = row.querySelector('[data-calc-percentage]').value;
                if (wVal !== '' && !isNaN(parseFloat(wVal))) {
                    hasWeightInput = true;
                    const w = parseFloat(wVal) || 0;
                    const conv = getUnitConversion(row.querySelector('[data-name="weight_unit_id"]').value);
                    totalItemKg += w * conv;
                }
            });

            // Jika total berat bahan melebihi berat dasar yang ditentukan
            if (hasWeightInput && (totalItemKg - baseKg) > 0.0001) {
                const baseConv = getUnitConversion(baseWeightUnit.value);
                const newBaseVal = (totalItemKg / baseConv);
                const displayTotal = totalItemKg.toFixed(4).replace(/\.?0+$/, '');
                const displayBase = baseKg.toFixed(4).replace(/\.?0+$/, '');

                const confirmed = confirm(
                    'Perhatian: Total berat bahan (' + displayTotal + ' kg) melebihi berat dasar yang ditentukan (' + displayBase + ' kg).\n\n' +
                    'Berat dasar konsep akan otomatis disesuaikan menjadi ' + displayTotal + ' kg dan persentase dihitung ulang dari berat riil ini.\n\n' +
                    'Lanjutkan simpan konsep?'
                );

                if (!confirmed) {
                    e.preventDefault();
                    return;
                }

                // Update nilai input berat dasar agar sinkron sebelum submit
                baseWeightInput.value = Number(newBaseVal.toFixed(4));
                recalcAll();
            }

            let totalPct = 0;
            document.querySelectorAll('[data-repeatable-row]').forEach(row => { totalPct += parseFloat(row.querySelector('[data-name="percentage"]').value) || 0; });
            if (document.querySelectorAll('[data-repeatable-row]').length > 0 && Math.abs(totalPct - 100) > 0.05) {
                e.preventDefault();
                alert('Total persen konsep harus 100%. Saat ini: ' + totalPct.toFixed(2) + '%');
            }
        });
    });
    </script>
    @endpush

    @include('dashboard.concepts._item-quick')
</x-layouts.dashboard>
