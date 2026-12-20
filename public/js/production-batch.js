(() => {
    const save = document.getElementById('batch-save');
    const status = document.getElementById('batch-save-status');
    const batches = new Map();
    let draftNumber = 0;
    let saving = false;

    function refresh() {
        save.disabled = saving || batches.size === 0;
        status.textContent = batches.size ? 'Ada perubahan yang belum disimpan.' : '';
    }

    function addBatch(form) {
        const data = new FormData(form);
        const name = data.get('name').trim();
        if (!name) return form.elements.name.reportValidity();
        const type = form.dataset.addBatch;
        const draft = { type, name, items: [] };
        const card = document.getElementById('batch-draft').content.firstElementChild.cloneNode(true);
        const itemForm = card.querySelector('form');
        const key = 'draft-' + ++draftNumber;
        itemForm.dataset.batchType = type;
        itemForm.dataset.batchKey = key;

        if (type === 'tab') {
            draft.input_weight_value = data.get('input_weight_value');
            draft.input_weight_unit_id = data.get('input_weight_unit_id');
            const conversion = Number(form.elements.input_weight_unit_id.selectedOptions[0].dataset.conversion);
            const used = [...batches.values()].reduce((total, batch) => total + (batch.inputKg || 0), 0);
            draft.inputKg = Number(draft.input_weight_value) * conversion;
            const remaining = Number(save.dataset.available) - used - draft.inputKg;
            if (remaining < -0.0001) {
                status.textContent = 'TAB melebihi sisa kg yang tersedia.';
                return;
            }
            const dose = itemForm.querySelector('.dosis-toggle');
            dose.dataset.tabId = key;
            dose.dataset.remainingKg = Math.max(0, remaining);
        }

        batches.set(key, draft);
        card.querySelector('.group-name').textContent = name + ' (belum disimpan)';
        card.querySelector('[data-remove-batch]').onclick = () => {
            if (saving) return;
            batches.delete(key);
            card.remove();
            refresh();
        };
        document.querySelector('[data-draft-batches="' + type + '"]').append(card);
        form.reset();
        refresh();
    }

    function addItem(form) {
        const data = new FormData(form);
        const type = form.dataset.batchType;
        const id = form.dataset.batchId;
        const key = form.dataset.batchKey || type + '-' + id;
        const batch = batches.get(key) || { type, id, items: [] };
        const item = {
            item_id: data.get('item_id'),
            weight_value: data.get('weight_value'),
            weight_unit_id: data.get('weight_unit_id'),
            is_dosis: data.has('is_dosis'),
        };
        batch.items.push(item);
        batches.set(key, batch);

        let list = form.parentElement.querySelector('.draft-items');
        if (!list) {
            list = document.getElementById('draft-items-template').content.firstElementChild.cloneNode(true);
            form.after(list);
        }
        const row = document.createElement('div');
        row.className = 'draft-line';
        const name = form.elements.item_id.selectedOptions[0].textContent;
        const unit = form.elements.weight_unit_id.selectedOptions[0].textContent;
        const label = document.createElement('strong');
        label.textContent = name + (item.is_dosis ? ' · Dosis' : '');
        const weight = document.createElement('span');
        weight.textContent = Number(item.weight_value).toLocaleString('id-ID', { maximumFractionDigits: 4 }) + ' ' + unit;
        row.append(label, weight);
        const cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.className = 'btn btn-sm';
        cancel.textContent = 'Batal';
        cancel.setAttribute('aria-label', 'Batalkan penambahan ' + name);
        cancel.onclick = () => {
            if (saving) return;
            batch.items.splice(batch.items.indexOf(item), 1);
            if (batch.id && !batch.items.length) batches.delete(key);
            row.remove();
            if (!batch.items.length) list.remove();
            refresh();
        };
        row.append(cancel);
        list.append(row);
        form.reset();
        refresh();
    }

    document.addEventListener('submit', event => {
        const form = event.target;
        if (!form.matches('[data-add-batch], [data-batch-type]')) return;
        event.preventDefault();
        if (saving) return;
        if (form.hasAttribute('data-add-batch')) addBatch(form);
        else addItem(form);
    });

    save.addEventListener('click', async () => {
        if (save.disabled) return;
        saving = true;
        refresh();

        try {
            const response = await fetch(save.dataset.url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': save.dataset.token,
                },
                body: JSON.stringify({ batches: [...batches.values()] }),
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Perubahan gagal disimpan.');
            batches.clear();
            window.location.hash = document.querySelector('[data-mode-toggle]:checked').value === 'tab' ? 'tab' : '';
            window.location.reload();
        } catch (error) {
            saving = false;
            refresh();
            status.textContent = error.message || 'Perubahan gagal disimpan.';
        }
    });

    window.addEventListener('beforeunload', event => {
        if (batches.size && !saving) event.preventDefault();
    });
})();
