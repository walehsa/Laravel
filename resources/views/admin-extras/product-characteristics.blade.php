<datalist id="aq-char-names">
    <option value="Бренд"></option>
    <option value="Країна виробник"></option>
    <option value="Форма випуску"></option>
    <option value="Діюча речовина"></option>
    <option value="Об'єм"></option>
    <option value="Вага"></option>
    <option value="Спосіб застосування"></option>
    <option value="Термін придатності"></option>
    <option value="Матеріал"></option>
    <option value="Потужність"></option>
    <option value="Гарантія"></option>
</datalist>

<script>
    (() => {
        if (window.aqCharacteristicsEditor) {
            return;
        }

        window.aqCharacteristicsEditor = true;

        const unitList = ['', 'кг', 'г', 'л', 'мл', 'м³', 'м', 'см', 'мм', 'шт', 'Вт', 'кВт', 'В', '%', 'міс.', 'років'];

        const parse = (text) => text.split(/\r\n|\r|\n/).map((line) => line.trim()).filter(Boolean).map((line) => {
            const pos = line.indexOf(':');

            return pos === -1
                ? { name: '', value: line, unit: '' }
                : { name: line.slice(0, pos).trim(), value: line.slice(pos + 1).trim(), unit: '' };
        });

        const style = document.createElement('style');

        style.textContent = '.aq-ch{margin-top:6px}.aq-ch-row{display:grid;grid-template-columns:1.2fr 1.4fr 90px 32px;gap:6px;margin-bottom:6px}.aq-ch-row input,.aq-ch-row select{border:1px solid #d4d4d8;border-radius:6px;padding:7px 9px;font-size:14px;background:#fff;color:#27272a;min-width:0}.aq-ch-del{border:0;background:#f4f4f5;border-radius:6px;cursor:pointer;color:#b91c1c;font-size:16px}.aq-ch-add{margin-top:4px;padding:7px 14px;border:1px dashed #0a78a8;border-radius:6px;background:#fff;color:#0a78a8;cursor:pointer;font-size:14px}.aq-ch-head{display:grid;grid-template-columns:1.2fr 1.4fr 90px 32px;gap:6px;font-size:12px;color:#71717a;margin-bottom:4px}';

        document.head.appendChild(style);

        const upgrade = (textarea) => {
            textarea.dataset.aqUpgraded = '1';
            textarea.style.display = 'none';

            const box = document.createElement('div');

            box.className = 'aq-ch';
            textarea.insertAdjacentElement('afterend', box);

            const sync = () => {
                textarea.value = [...box.querySelectorAll('.aq-ch-row')].map((row) => {
                    const [name, value, unit] = row.querySelectorAll('input,select');
                    const text = (value.value.trim() + ' ' + unit.value).trim();

                    if (! name.value.trim() && ! text) {
                        return '';
                    }

                    return name.value.trim() ? name.value.trim() + ': ' + text : text;
                }).filter(Boolean).join('\n');

                textarea.dispatchEvent(new Event('input', { bubbles: true }));
            };

            const addRow = (data) => {
                const row = document.createElement('div');

                row.className = 'aq-ch-row';

                const name = document.createElement('input');
                name.setAttribute('list', 'aq-char-names');
                name.placeholder = 'Назва (напр. Бренд)';
                name.value = data.name;

                const value = document.createElement('input');
                value.placeholder = 'Значення';
                value.value = data.value;

                const unit = document.createElement('select');
                unitList.forEach((u) => {
                    const o = document.createElement('option');
                    o.value = u;
                    o.textContent = u || '—';
                    unit.appendChild(o);
                });
                unit.value = data.unit;

                const del = document.createElement('button');
                del.type = 'button';
                del.className = 'aq-ch-del';
                del.title = 'Видалити рядок';
                del.textContent = '×';
                del.onclick = () => { row.remove(); sync(); };

                [name, value, unit].forEach((el) => el.addEventListener('input', sync));
                unit.addEventListener('change', sync);

                row.append(name, value, unit, del);
                box.insertBefore(row, box.querySelector('.aq-ch-add'));
            };

            const head = document.createElement('div');
            head.className = 'aq-ch-head';
            head.innerHTML = '<span>Назва</span><span>Значення</span><span>Одиниця</span><span></span>';
            box.appendChild(head);

            const add = document.createElement('button');
            add.type = 'button';
            add.className = 'aq-ch-add';
            add.textContent = '+ Додати характеристику';
            add.onclick = () => addRow({ name: '', value: '', unit: '' });
            box.appendChild(add);

            const rows = parse(textarea.value);

            (rows.length ? rows : [{ name: '', value: '', unit: '' }]).forEach(addRow);
        };

        let tries = 0;

        const timer = setInterval(() => {
            document.querySelectorAll('textarea[name="characteristics"], textarea[name$="[characteristics]"]').forEach((textarea) => {
                if (! textarea.dataset.aqUpgraded) {
                    upgrade(textarea);
                }
            });

            if (++tries > 60) {
                clearInterval(timer);
            }
        }, 500);
    })();
</script>
