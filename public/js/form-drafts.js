(() => {
    const config = document.currentScript.dataset;
    const prefix = 'formula:draft:' + config.user + ':';
    const key = prefix + location.pathname;
    const pending = prefix + 'submitted';
    const all = (root, selector) => Array.from(root.querySelectorAll(selector));

    function read(storage, name) {
        try {
            return JSON.parse(window[storage].getItem(name));
        } catch {
            return null;
        }
    }

    const submitted = read('sessionStorage', pending);
    if (config.success === '1' && submitted && document.referrer === submitted.url) {
        try {
            if (read('localStorage', submitted.key)?.time === submitted.version) {
                localStorage.removeItem(submitted.key);
            }
            sessionStorage.removeItem(pending);
        } catch {
            // Storage may be disabled by the browser.
        }
    }

    function reportRows() {
        return all(document, '[data-section]').map(section => ({
            section: section.dataset.section,
            cages: all(section, '[data-cage-row]').map(row => ({
                cage: row.querySelector('[data-cage-select]').value,
                tali: row.querySelector('[data-tali-input]').value,
                details: all(row, '[data-konsep-row]').map(detail => ({
                    concept: detail.querySelector('[data-konsep-select]').value,
                    amount: detail.querySelector('[data-jumlah-input]').value,
                    ids: JSON.parse(detail.dataset.itemIds || '[]'),
                })),
            })),
        }));
    }

    function restoreReport(sections) {
        for (const section of all(document, '[data-section]')) {
            const saved = sections.find(entry => entry.section === section.dataset.section);
            if (!saved) continue;
            section.querySelector('[data-cage-list]').replaceChildren();
            for (const cage of saved.cages) {
                section.querySelector('[data-add-cage]').click();
                const row = section.querySelector('[data-cage-list]').lastElementChild;
                const select = row.querySelector('[data-cage-select]');
                select.value = cage.cage;
                select.dispatchEvent(new Event('change'));
                row.querySelector('[data-tali-input]').value = cage.tali;
                const details = row.querySelector('[data-konsep-list]');
                details.replaceChildren();
                for (const detail of cage.details) {
                    row.querySelector('[data-add-konsep]').click();
                    const line = details.lastElementChild;
                    line.querySelector('[data-konsep-select]').value = detail.concept;
                    line.querySelector('[data-jumlah-input]').value = detail.amount;
                    line.querySelector('[data-pick-items]').dispatchEvent(new CustomEvent('items-selected', {
                        bubbles: true, detail: { ids: detail.ids },
                    }));
                }
            }
        }
    }

    function snapshot(form) {
        const fields = {};
        for (const field of form.elements) {
            if (!field.name || field.name.startsWith('_') || field.closest('[data-repeatable-row]')) continue;
            fields[field.name] = field.type === 'checkbox' ? field.checked : field.value;
        }
        const items = all(form, '[data-repeatable-row]').map(row => ({
            item_id: row.querySelector('[data-name="item_id"]').value,
            text: row.querySelector('.item-combo-text').value,
            weight_value: row.querySelector('[data-calc-percentage]').value,
            weight_unit_id: row.querySelector('[data-name="weight_unit_id"]').value,
        }));
        const combinations = all(form, '[data-kombinasi-row]').map(row => ({
            id: row.querySelector('[data-konsep-select]').value,
            percentage: row.querySelector('[data-konsep-pct]').value,
        }));
        return { time: Date.now(), fields, items, combinations, sections: reportRows() };
    }

    function restore(form, data) {
        for (const [name, value] of Object.entries(data.fields)) {
            const field = form.elements.namedItem(name);
            if (!field) continue;
            if (field.type === 'checkbox') field.checked = value;
            else field.value = value ?? '';
            field.dispatchEvent(new Event('change'));
        }
        const combinations = form.querySelector('[data-kombinasi-list]');
        if (combinations) {
            combinations.replaceChildren();
            for (const entry of data.combinations) {
                form.querySelector('[data-kombinasi-add]').click();
                const row = combinations.lastElementChild;
                row.querySelector('[data-konsep-select]').value = entry.id;
                row.querySelector('[data-konsep-pct]').value = entry.percentage;
            }
        }
        const list = form.querySelector('[data-repeatable-list]');
        if (list) {
            list.replaceChildren();
            for (const item of data.items) {
                form.querySelector('[data-repeatable-add]').click();
                const row = list.lastElementChild;
                row.querySelector('[data-name="item_id"]').value = item.item_id ?? '';
                row.querySelector('.item-combo-text').value = window.itemNames[item.item_id] || item.text || '';
                row.querySelector('[data-calc-percentage]').value = item.weight_value ?? '';
                row.querySelector('[data-name="weight_unit_id"]').value = item.weight_unit_id ?? '';
            }
        }
        restoreReport(data.sections);
    }

    document.addEventListener('DOMContentLoaded', () => {
        const form = all(document, 'main form[method="POST" i]').find(candidate =>
            /\/(concepts|productions|treatments|items|laporan-sore|locations|units|pembuats)(\/\d+)?$/.test(candidate.action)
            && candidate.querySelector('[type="submit"]') || candidate.id === 'laporan-sore-form');
        if (!form || !/\/(create|edit)$/.test(location.pathname)) return;
        const submit = form.id === 'laporan-sore-form' ? document.getElementById('btn-submit') : form.querySelector('[type="submit"]');
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn';
        button.textContent = 'Simpan sebagai Draf';
        submit.before(button);
        const notice = document.createElement('div');
        notice.className = 'alert';
        notice.setAttribute('role', 'status');
        notice.style.flexWrap = 'wrap';
        const message = document.createElement('span');
        const discard = document.createElement('button');
        discard.type = 'button';
        discard.className = 'btn btn-sm';
        discard.textContent = 'Hapus Draf';
        notice.append(message, discard);
        form.before(notice);
        notice.hidden = true;
        notice.style.display = 'none';

        function show(text) {
            notice.hidden = false;
            notice.style.display = 'flex';
            message.textContent = text;
            discard.hidden = !read('localStorage', key);
        }

        button.onclick = () => {
            try {
                localStorage.setItem(key, JSON.stringify(snapshot(form)));
                show('Draf tersimpan di browser ini. Buka kembali halaman ini untuk melanjutkan.');
            } catch {
                show('Draf gagal disimpan. Periksa izin dan ruang penyimpanan browser.');
            }
            notice.scrollIntoView({ block: 'center' });
        };
        discard.onclick = () => {
            if (!confirm('Hapus draf di browser ini? Isian saat ini tetap tersedia di halaman.')) return;
            localStorage.removeItem(key);
            notice.style.display = 'none';
        };
        form.addEventListener('draft-complete', () => localStorage.removeItem(key));
        form.addEventListener('submit', event => {
            if (event.defaultPrevented) return;
            try {
                sessionStorage.setItem(pending, JSON.stringify({
                    key, url: location.href.split('#')[0], version: read('localStorage', key)?.time, data: snapshot(form),
                }));
            } catch {
                // Laravel also returns old input on validation errors.
            }
        });

        const draft = read('localStorage', key);
        if (config.errors === '1') {
            if (submitted?.key === key) {
                restore(form, submitted.data);
                sessionStorage.removeItem(pending);
            } else if (form.previousItems) {
                restore(form, { fields: {}, items: form.previousItems, combinations: [], sections: [] });
            }
        } else if (draft) {
            restore(form, draft);
            show('Draf dipulihkan dari browser ini · ' + new Date(draft.time).toLocaleString('id-ID'));
        }
    });
})();
