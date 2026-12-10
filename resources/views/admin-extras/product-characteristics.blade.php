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

        const presets = {
            uk: {
                'Форма випуску': ['таблетки', 'таблетки по 20 г', 'таблетки по 200 г', 'гранули', 'порошок', 'рідина', 'гель', 'паста', 'брикети', 'капсули', 'аерозоль'],
                'Діюча речовина': ['трихлоризоціанурова кислота', 'дихлоризоціанурат натрію', 'гіпохлорит кальцію', 'гіпохлорит натрію', 'сульфат міді', 'сульфат алюмінію', 'перекис водню', 'активний кисень', 'бісульфат натрію (pH-мінус)', 'карбонат натрію (pH-плюс)', 'четвертинні амонієві сполуки', 'поліамін'],
                'Спосіб застосування': ['у дозатор або скімер', 'розчинити у відрі води та внести в басейн', 'вносити в басейн при працюючому фільтрі', 'засипати безпосередньо в басейн', 'розвести водою та внести в басейн', 'додавати у скімер'],
                'Термін придатності': ['6 місяців', '1 рік', '2 роки', '3 роки', '5 років'],
                'Виробник': ['AquaDoctor', 'Fairland', 'Emaux', 'Hayward', 'Kokido', 'AquaViva'],
                'Бренд': ['AquaDoctor', 'Fairland', 'Emaux', 'Hayward', 'Kokido', 'AquaViva'],
                'Країна виробник': ['Україна', 'Італія', 'Іспанія', 'Китай', 'Німеччина', 'Польща', 'Туреччина'],
                'Призначення': ['дезінфекція води', 'боротьба з водоростями', 'коригування pH', 'очищення басейну', 'тестування води'],
                'Гарантія': ['12 місяців', '24 місяці', '36 місяців'],
                'Сертифікація': ['продукція сертифікована'],
            },
            ru: {
                'Форма выпуска': ['таблетки', 'таблетки по 20 г', 'таблетки по 200 г', 'гранулы', 'порошок', 'жидкость', 'гель', 'паста', 'брикеты', 'капсулы', 'аэрозоль'],
                'Действующее вещество': ['трихлоризоциануровая кислота', 'дихлоризоцианурат натрия', 'гипохлорит кальция', 'гипохлорит натрия', 'сульфат меди', 'сульфат алюминия', 'перекись водорода', 'активный кислород', 'бисульфат натрия (pH-минус)', 'карбонат натрия (pH-плюс)', 'четвертичные аммониевые соединения', 'полиамин'],
                'Способ применения': ['в дозатор или скиммер', 'растворить в ведре воды и внести в бассейн', 'вносить в бассейн при работающем фильтре', 'засыпать непосредственно в бассейн', 'развести водой и внести в бассейн', 'добавлять в скиммер'],
                'Срок годности': ['6 месяцев', '1 год', '2 года', '3 года', '5 лет'],
                'Производитель': ['AquaDoctor', 'Fairland', 'Emaux', 'Hayward', 'Kokido', 'AquaViva'],
                'Бренд': ['AquaDoctor', 'Fairland', 'Emaux', 'Hayward', 'Kokido', 'AquaViva'],
                'Страна производитель': ['Украина', 'Италия', 'Испания', 'Китай', 'Германия', 'Польша', 'Турция'],
                'Назначение': ['дезинфекция воды', 'борьба с водорослями', 'коррекция pH', 'очистка бассейна', 'тестирование воды'],
                'Гарантия': ['12 месяцев', '24 месяца', '36 месяцев'],
                'Сертификация': ['продукция сертифицирована'],
            },
        };

        const pop = document.createElement('div');

        pop.style.cssText = 'position:fixed;z-index:99999;display:none;max-height:260px;overflow-y:auto;background:#fff;border:1px solid #d4d4d8;border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,.15);padding:4px 0;font-size:14px';
        document.body.appendChild(pop);

        let popFor = null;

        const hidePop = () => { pop.style.display = 'none'; popFor = null; };

        const showPop = (input, items, onPick) => {
            if (! items.length) {
                hidePop();

                return;
            }

            pop.innerHTML = '';
            popFor = input;

            items.forEach((text) => {
                const item = document.createElement('div');

                item.textContent = text;
                item.style.cssText = 'padding:7px 12px;cursor:pointer;color:#27272a';
                item.onmouseenter = () => { item.style.background = '#e0f2fe'; };
                item.onmouseleave = () => { item.style.background = ''; };
                item.onmousedown = (event) => {
                    event.preventDefault();
                    onPick(text);
                    hidePop();
                };
                pop.appendChild(item);
            });

            const box = input.getBoundingClientRect();

            pop.style.left = box.left + 'px';
            pop.style.top = (box.bottom + 2) + 'px';
            pop.style.width = Math.max(box.width, 240) + 'px';
            pop.style.display = 'block';
        };

        document.addEventListener('mousedown', (event) => {
            if (popFor && event.target !== popFor && ! pop.contains(event.target)) {
                hidePop();
            }
        });

        window.addEventListener('scroll', hidePop, true);
        const style = document.createElement('style');

        style.textContent = '.aq-ch{margin-top:6px}.aq-ch-row{display:grid;grid-template-columns:1.2fr 1.4fr 90px 32px;gap:6px;margin-bottom:6px}.aq-ch-row input,.aq-ch-row select{border:1px solid #d4d4d8;border-radius:6px;padding:7px 9px;font-size:14px;background:#fff;color:#27272a;min-width:0}.aq-ch-del{border:0;background:#f4f4f5;border-radius:6px;cursor:pointer;color:#b91c1c;font-size:16px}.aq-ch-add{margin-top:4px;padding:7px 14px;border:1px dashed #0a78a8;border-radius:6px;background:#fff;color:#0a78a8;cursor:pointer;font-size:14px}.aq-ch-head{display:grid;grid-template-columns:1.2fr 1.4fr 90px 32px;gap:6px;font-size:12px;color:#71717a;margin-bottom:4px}';

        document.head.appendChild(style);

        const upgrade = (textarea) => {
            const lang = /(^ru|\[ru\])/.test(textarea.name) ? 'ru' : 'uk';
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

                const pick = (input) => (text) => { input.value = text; sync(); };

                const showValues = () => showPop(value, presets[lang][name.value.trim()] || [], pick(value));

                const showNames = () => showPop(name, Object.keys(presets[lang]), pick(name));

                value.addEventListener('focus', showValues);
                value.addEventListener('click', showValues);
                name.addEventListener('focus', showNames);
                name.addEventListener('click', showNames);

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
