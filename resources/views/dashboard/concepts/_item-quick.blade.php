{{-- Item combobox (searchable) + modal quick create item --}}
<div class="modal-overlay" id="quick-item-modal" style="display: none;">
    <div class="modal" style="max-width: 540px;">
        <div class="modal-header">
            <h3>Tambah Item Baru</h3>
            <button class="btn btn-ghost btn-sm" type="button" data-quick-item-close style="width: 34px;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <div class="form-grid">
                <div class="field form-grid-full">
                    <div class="label">Nama Item</div>
                    <input type="text" id="qi-name" placeholder="Nama item">
                </div>
                <div class="field">
                    <div class="label">Kategori</div>
                    <select id="qi-category">
                        <option value="">- Pilih -</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <div class="label">Unit Default</div>
                    <select id="qi-default-unit">
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <div class="label">Harga</div>
                    <input type="number" step="0.01" id="qi-price" placeholder="0">
                </div>
                <div class="field">
                    <div class="label">Per (nilai)</div>
                    <input type="number" step="0.0001" id="qi-price-unit-value" value="1">
                </div>
                <div class="field">
                    <div class="label">Unit Harga</div>
                    <select id="qi-price-unit">
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div id="quick-item-error" style="color: var(--danger); font-size: 13px; margin-top: 10px; display: none;"></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-ghost" type="button" data-quick-item-close>Batal</button>
            <button class="btn btn-primary" type="button" id="quick-item-save">Simpan Item</button>
        </div>
    </div>
</div>

<script>
    window.itemNames = @json($items->pluck('name', 'id'));

    document.addEventListener('DOMContentLoaded', function () {
        function attachCombo(combo) {
            if (combo.dataset.comboAttached === '1') return;
            combo.dataset.comboAttached = '1';
            const text = combo.querySelector('.item-combo-text');
            const hidden = combo.querySelector('input[data-name="item_id"]');
            const menu = combo.querySelector('.item-combo-menu');

            text.addEventListener('focus', function () { renderMenu(combo); });
            text.addEventListener('input', function () { renderMenu(combo); });

            menu.addEventListener('mousedown', function (e) { e.preventDefault(); });
            menu.addEventListener('click', function (e) {
                const opt = e.target.closest('.item-combo-option');
                if (opt) {
                    hidden.value = opt.dataset.id;
                    text.value = opt.dataset.name;
                    menu.style.display = 'none';
                    hidden.dispatchEvent(new Event('change', { bubbles: true }));
                    return;
                }
                const add = e.target.closest('.item-combo-add');
                if (add) {
                    menu.style.display = 'none';
                    openQuickItemModal(combo, text.value.trim());
                }
            });

            text.addEventListener('blur', function () {
                setTimeout(function () {
                    menu.style.display = 'none';
                    if (hidden.value) {
                        text.value = window.itemNames[hidden.value] || '';
                    } else {
                        text.value = '';
                    }
                }, 150);
            });

            document.addEventListener('click', function (e) {
                if (!combo.contains(e.target)) menu.style.display = 'none';
            });
        }

        function selectedIdsInOtherRows(combo) {
            const row = combo.closest('[data-repeatable-row]');
            const ids = new Set();
            document.querySelectorAll('[data-repeatable-row] input[data-name="item_id"]').forEach(function (inp) {
                if (inp.closest('[data-repeatable-row]') !== row && inp.value) ids.add(String(inp.value));
            });
            return ids;
        }

        function renderMenu(combo) {
            const text = combo.querySelector('.item-combo-text');
            const menu = combo.querySelector('.item-combo-menu');
            const q = text.value.toLowerCase().trim();
            const exclude = selectedIdsInOtherRows(combo);
            const entries = Object.entries(window.itemNames || {}).filter(function ([id, name]) {
                return !exclude.has(String(id)) && String(name).toLowerCase().includes(q);
            });

            let html = entries.map(function ([id, name]) {
                return '<button type="button" class="item-combo-option" data-id="' + id + '" data-name="' + String(name).replace(/"/g, '&quot;') + '" style="display:block;width:100%;text-align:left;padding:10px 14px;background:none;border:none;cursor:pointer;font-size:14px;color:var(--text);">' + name + '</button>';
            }).join('');

            if (!entries.length) {
                html += '<div style="padding:10px 14px;color:var(--text-muted);font-size:13px;">Item tidak ditemukan.</div>';
            }
            html += '<button type="button" class="item-combo-add" style="display:block;width:100%;text-align:left;padding:10px 14px;background:none;border:none;border-top:1px solid var(--border);cursor:pointer;font-size:14px;color:var(--primary);">+ Tambah item baru' + (q ? ' "' + text.value.trim().replace(/</g, '&lt;') + '"' : '') + '</button>';

            menu.innerHTML = html;
            menu.style.display = 'block';
        }

        let activeCombo = null;

        function openQuickItemModal(combo, presetName) {
            activeCombo = combo;
            document.getElementById('qi-name').value = presetName || '';
            document.getElementById('qi-price').value = '';
            document.getElementById('quick-item-error').style.display = 'none';
            document.getElementById('quick-item-modal').style.display = 'flex';
        }

        function closeQuickItemModal() {
            document.getElementById('quick-item-modal').style.display = 'none';
            activeCombo = null;
        }

        document.querySelectorAll('[data-quick-item-close]').forEach(function (btn) {
            btn.addEventListener('click', closeQuickItemModal);
        });

        document.getElementById('quick-item-save').addEventListener('click', function () {
            const errEl = document.getElementById('quick-item-error');
            errEl.style.display = 'none';
            const tokenInput = document.querySelector('input[name="_token"]');
            const payload = {
                _token: tokenInput ? tokenInput.value : '',
                name: document.getElementById('qi-name').value.trim(),
                category_id: document.getElementById('qi-category').value,
                default_unit_id: document.getElementById('qi-default-unit').value,
                price: document.getElementById('qi-price').value,
                price_unit_value: document.getElementById('qi-price-unit-value').value,
                price_unit_id: document.getElementById('qi-price-unit').value,
            };

            fetch('{{ route('items.quick') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(payload),
            })
                .then(function (res) {
                    return res.json().then(function (data) { return { ok: res.ok, data: data }; });
                })
                .then(function ({ ok, data }) {
                    if (!ok) {
                        let msg = 'Gagal menyimpan item.';
                        if (data.errors) {
                            msg = Object.values(data.errors).flat().join(' ');
                        } else if (data.message) {
                            msg = data.message;
                        }
                        errEl.textContent = msg;
                        errEl.style.display = 'block';
                        return;
                    }
                    window.itemNames[data.id] = data.name;
                    if (window.items) {
                        window.items[data.id] = {
                            price: data.price,
                            price_unit_value: data.price_unit_value,
                            price_unit_conversion_to_kg: data.price_unit_conversion_to_kg,
                            price_unit_dimension: data.price_unit_dimension,
                        };
                    }
                    if (activeCombo) {
                        const hidden = activeCombo.querySelector('input[data-name="item_id"]');
                        const text = activeCombo.querySelector('.item-combo-text');
                        hidden.value = data.id;
                        text.value = data.name;
                        hidden.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                    closeQuickItemModal();
                })
                .catch(function () {
                    errEl.textContent = 'Terjadi kesalahan jaringan.';
                    errEl.style.display = 'block';
                });
        });

        document.querySelectorAll('.item-combo').forEach(attachCombo);
        const comboList = document.querySelector('[data-repeatable-list]');
        if (comboList) {
            new MutationObserver(function () {
                document.querySelectorAll('.item-combo').forEach(attachCombo);
            }).observe(comboList, { childList: true, subtree: true });
        }
    });
</script>
