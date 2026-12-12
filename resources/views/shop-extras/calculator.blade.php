@php
    $ru = app()->getLocale() === 'ru';

    $t = fn (string $uk, string $rus) => $ru ? $rus : $uk;

    $preparations = [
        'mct' => [
            'title' => $t('Щоденна дезінфекція: Хлор 3 в 1 MC-T (таблетки по 200 г)', 'Ежедневная дезинфекция: Хлор 3 в 1 MC-T (таблетки по 200 г)'),
            'how' => $t('1 таблетка (200 г) на 25 м³ води кожні 8–14 днів', '1 таблетка (200 г) на 25 м³ воды каждые 8–14 дней'),
            'perM3' => 0.024,
            'unit' => 'kg',
        ],
        'c90' => [
            'title' => $t('Або дезінфекція: Хлор C-90T (таблетки по 200 г)', 'Или дезинфекция: Хлор C-90T (таблетки по 200 г)'),
            'how' => $t('1 таблетка (200 г) на 30 м³ води кожні 8–14 днів', '1 таблетка (200 г) на 30 м³ воды каждые 8–14 дней'),
            'perM3' => 0.020,
            'unit' => 'kg',
        ],
        'c60' => [
            'title' => $t('Шокова обробка: Шок-хлор C-60T (таблетки по 20 г)', 'Шоковая обработка: Шок-хлор C-60T (таблетки по 20 г)'),
            'how' => $t('1 таблетка (20 г) на 2 м³ води раз на місяць', '1 таблетка (20 г) на 2 м³ воды раз в месяц'),
            'perM3' => 0.010,
            'unit' => 'kg',
        ],
        'ac' => [
            'title' => $t('Проти водоростей: Альгіцид AquaDoctor AC', 'Против водорослей: Альгицид AquaDoctor AC'),
            'how' => $t('5 мл на 1 м³ води раз на 7 днів', '5 мл на 1 м³ воды раз в 7 дней'),
            'perM3' => 0.020,
            'unit' => 'l',
        ],
    ];

    $payload = [];

    foreach ($preparations as $key => $info) {
        if (empty($preps[$key])) {
            continue;
        }

        $payload[$key] = $info + ['packs' => $preps[$key]];
    }
    foreach ($extras as $extra) {
        $payload['x'.$extra['id']] = [
            'extra' => true,
            'kind' => $extra['kind'],
            'title' => $extra['name'],
            'how' => '',
            'perM3' => $extra['dose'],
            'unit' => $extra['unit'],
            'packs' => [$extra + ['name' => $extra['name']]],
        ];
    }
@endphp

<x-shop::layouts>
    <x-slot:title>
        {{ $t('Калькулятор басейну — Blue Crystal', 'Калькулятор бассейна — Blue Crystal') }}
    </x-slot>

    <div class="container mt-8 px-15 max-lg:px-8" style="margin-bottom:50px" id="aq-calc">
        <h1 class="text-3xl font-medium max-sm:text-2xl" style="margin-bottom:8px">{{ $t('Калькулятор басейну', 'Калькулятор бассейна') }}</h1>

        <p style="color:#4b5563;margin-bottom:22px;max-width:760px">
            {{ $t('Введіть розміри басейну, і ми порахуємо його об’єм та підкажемо, скільки препаратів потрібно на місяць. Одразу можна перейти до покупки.', 'Введите размеры бассейна, и мы посчитаем его объём и подскажем, сколько препаратов нужно на месяц. Сразу можно перейти к покупке.') }}
        </p>

        <div style="display:flex;flex-wrap:wrap;gap:28px;align-items:flex-start">
            <div style="flex:1 1 280px;max-width:420px;box-sizing:border-box;border:1px solid #e5e7eb;border-radius:12px;padding:18px;background:#fff">
                <label style="display:block;font-weight:600;margin-bottom:6px">{{ $t('Форма басейну', 'Форма бассейна') }}</label>

                <select id="c-shape" style="width:100%;padding:9px 10px;border:1px solid #d4d4d8;border-radius:8px;margin-bottom:14px">
                    <option value="rect">{{ $t('Прямокутний', 'Прямоугольный') }}</option>
                    <option value="oval">{{ $t('Овальний', 'Овальный') }}</option>
                    <option value="round">{{ $t('Круглий', 'Круглый') }}</option>
                </select>

                <div id="c-length-box">
                    <label style="display:block;font-weight:600;margin-bottom:6px" id="c-length-label">{{ $t('Довжина, м', 'Длина, м') }}</label>
                    <input id="c-length" type="number" min="0" step="0.1" value="8" style="width:100%;padding:9px 10px;border:1px solid #d4d4d8;border-radius:8px;margin-bottom:14px">
                </div>

                <div id="c-width-box">
                    <label style="display:block;font-weight:600;margin-bottom:6px">{{ $t('Ширина, м', 'Ширина, м') }}</label>
                    <input id="c-width" type="number" min="0" step="0.1" value="4" style="width:100%;padding:9px 10px;border:1px solid #d4d4d8;border-radius:8px;margin-bottom:14px">
                </div>

                <label style="display:block;font-weight:600;margin-bottom:6px">{{ $t('Середня глибина, м', 'Средняя глубина, м') }}</label>
                <input id="c-depth" type="number" min="0" step="0.1" value="1.5" style="width:100%;padding:9px 10px;border:1px solid #d4d4d8;border-radius:8px;margin-bottom:14px">

                <label style="display:block;font-weight:600;margin-bottom:6px">{{ $t('На який період розрахувати', 'На какой период рассчитать') }}</label>
                <select id="c-period" style="width:100%;padding:9px 10px;border:1px solid #d4d4d8;border-radius:8px">
                    <option value="1">{{ $t('1 місяць', '1 месяц') }}</option>
                    <option value="2">{{ $t('2 місяці', '2 месяца') }}</option>
                    <option value="3">{{ $t('3 місяці', '3 месяца') }}</option>
                    <option value="5">{{ $t('Сезон (5 місяців)', 'Сезон (5 месяцев)') }}</option>
                </select>

                <div style="margin-top:18px;padding:14px;border-radius:10px;background:#e3f3fa;color:#0a78a8">
                    <div style="font-size:13px">{{ $t('Об’єм води', 'Объём воды') }}</div>
                    <div style="font-size:28px;font-weight:700"><span id="c-volume">0</span> м³</div>
                </div>
            </div>

            <div id="c-result" style="flex:2 1 340px;min-width:0">
                <div id="c-cards"></div>

                <div id="c-footer" style="display:none;position:sticky;bottom:12px;border:1px solid #0a78a8;border-radius:12px;padding:14px 18px;background:#fff;box-shadow:0 6px 18px rgba(0,0,0,.12)">
                    <div style="display:flex;flex-wrap:wrap;gap:14px;align-items:center;justify-content:space-between">
                        <div><span style="color:#6b7280">{{ $t('Разом', 'Итого') }}:</span> <b id="c-sum" style="font-size:22px">0 ₴</b><div id="c-hint" style="font-size:12px;color:#b91c1c"></div></div>
                        <button type="button" id="c-add" style="padding:11px 22px;border-radius:8px;background:#0a78a8;color:#fff;font-weight:700;border:0;cursor:pointer">{{ $t('Додати вибране в кошик', 'Добавить выбранное в корзину') }}</button>
                    </div>
                </div>
            </div>
        </div>

        <p style="margin-top:22px;font-size:13px;color:#6b7280;max-width:820px">
            {{ $t('Розрахунок орієнтовний і спирається на дозування з описів товарів (30 днів, звичайне навантаження). Реальні норми залежать від температури води, кількості купальників і погоди, тому завжди дивіться інструкцію на упаковці.', 'Расчёт ориентировочный и опирается на дозировки из описаний товаров (30 дней, обычная нагрузка). Реальные нормы зависят от температуры воды, количества купающихся и погоды, поэтому всегда смотрите инструкцию на упаковке.') }}
        </p>
    </div>



    <script>
        (() => {
            if (window.aqCalc) {
                return;
            }

            window.aqCalc = true;

            const data = @json($payload);
            const ru = @json($ru);
            const cartUrl = @json(route('shop.api.checkout.cart.store'));
            const cartPage = @json(route('shop.checkout.cart.index'));
            const $ = (id) => document.getElementById(id);
            const T = {
                need: ru ? 'Нужно на' : 'Потрібно на',
                month1: ru ? 'месяц' : 'місяць',
                enough: ru ? 'хватит примерно на' : 'вистачить приблизно на',
                months: ru ? 'мес.' : 'міс.',
                empty: ru ? 'Введите размеры бассейна.' : 'Введіть розміри басейну.',
                pack: ru ? 'Фасовка' : 'Фасування',
                qty: ru ? 'Кол-во' : 'Кількість',
                total: ru ? 'Итого' : 'Разом',
                add: ru ? 'Добавить выбранное в корзину' : 'Додати вибране в кошик',
                none: ru ? 'Отметьте нужные препараты галочками' : 'Позначте потрібні препарати галочками',
                adding: ru ? 'Добавляем…' : 'Додаємо…',
                fail: ru ? 'Не удалось добавить в корзину' : 'Не вдалося додати в кошик',
                kg: 'кг',
                pcs: ru ? 'шт.' : 'шт.',
                extra: ru ? 'Может понадобиться' : 'Може знадобитися',
                l: 'л',
            };

            const state = {};
            const fmt = (n) => (Math.round(n * 100) / 100).toString().replace('.', ',');
            const money = (n) => Math.round(n).toLocaleString('uk-UA') + ' ₴';
            const num = (id) => parseFloat(String($(id).value).replace(',', '.')) || 0;

            const volume = () => {
                const shape = $('c-shape').value;
                const length = num('c-length');
                const width = num('c-width');
                const depth = num('c-depth');

                if (shape === 'round') {
                    return Math.PI / 4 * length * length * depth;
                }

                return shape === 'oval' ? Math.PI / 4 * length * width * depth : length * width * depth;
            };

            const recommend = (packs, need) => {
                let best = null;

                packs.forEach((pack, index) => {
                    const qty = Math.max(1, Math.ceil(need / pack.amount - 0.0001));
                    const cost = qty * pack.price;

                    if (! best || cost < best.cost) {
                        best = { index, qty, cost };
                    }
                });

                return best;
            };
            const summary = () => {
                let sum = 0;
                let count = 0;

                Object.keys(data).forEach((key) => {
                    const st = state[key];

                    if (st && st.checked) {
                        sum += data[key].packs[st.index].price * st.qty;
                        count++;
                    }
                });

                $('c-sum').textContent = money(sum);
                $('c-add').disabled = count === 0;
                $('c-add').style.opacity = count === 0 ? '.5' : '1';
                $('c-hint').textContent = count === 0 ? T.none : '';
            };

            const render = () => {
                const shape = $('c-shape').value;

                $('c-width-box').style.display = shape === 'round' ? 'none' : '';
                $('c-length-label').textContent = shape === 'round' ? (ru ? 'Диаметр, м' : 'Діаметр, м') : (ru ? 'Длина, м' : 'Довжина, м');

                const v = volume();
                const periodValue = parseInt($('c-period').value, 10) || 1;
                const periodLabel = periodValue === 1 ? T.month1 : periodValue + ' ' + T.months;

                $('c-volume').textContent = fmt(v);

                if (v <= 0) {
                    $('c-cards').innerHTML = '<p style="color:#6b7280">' + T.empty + '</p>';
                    $('c-footer').style.display = 'none';

                    return;
                }

                $('c-footer').style.display = '';

                let html = '';
                let extraShown = false;

                Object.keys(data).forEach((key) => {
                    const prep = data[key];
                    const isItem = prep.kind === 'item';
                    const monthly = isItem ? 0 : v * prep.perM3;
                    const period = parseInt($('c-period').value, 10) || 1;
                    const need = monthly * period;
                    const unit = prep.unit === 'l' ? T.l : (prep.unit === 'pc' ? T.pcs : T.kg);
                    const rec = recommend(prep.packs, need);
                    const prev = state[key];

                    state[key] = {
                        checked: prev ? prev.checked : (! prep.extra && key !== 'c90'),
                        index: rec.index,
                        qty: prep.kind === 'item' && prev ? prev.qty : rec.qty,
                        need: monthly,
                    };

                    const st = state[key];
                    const options = prep.packs.map((p, i) => '<option value="' + i + '"' + (i === st.index ? ' selected' : '') + '>' + fmt(p.amount) + ' ' + unit + ' · ' + money(p.price) + '</option>').join('');
                    const pack = prep.packs[st.index];

                    if (prep.extra && ! extraShown) {
                        extraShown = true;
                        html += '<h2 style="font-size:20px;font-weight:600;margin:22px 0 12px">' + T.extra + '</h2>';
                    }

                    html += '<div style="border:1px solid ' + (st.checked ? '#0a78a8' : '#e5e7eb') + ';border-radius:12px;padding:16px 18px;background:#fff;margin-bottom:14px">'
                        + '<label style="display:flex;gap:10px;align-items:flex-start;cursor:pointer">'
                        + '<input type="checkbox" data-aq-check="' + key + '"' + (st.checked ? ' checked' : '') + ' style="width:20px;height:20px;margin-top:2px;flex:none">'
                        + '<span><span style="display:block;font-weight:700;font-size:17px">' + prep.title + '</span>'
                        + '<span style="display:block;font-size:13px;color:#6b7280;margin:2px 0 6px">' + prep.how + '</span>'
                        + (isItem ? '' : '<span style="display:block">' + T.need + ' ' + periodLabel + ': <b>' + fmt(need) + ' ' + unit + '</b></span>') + '</span></label>'
                        + '<div style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;margin-top:12px">'
                        + (prep.packs.length > 1 ? '<div><div style="font-size:12px;color:#6b7280;margin-bottom:3px">' + T.pack + '</div><select data-aq-pack="' + key + '" style="padding:8px 10px;border:1px solid #d4d4d8;border-radius:8px;min-width:200px">' + options + '</select></div>' : '<select data-aq-pack="' + key + '" style="display:none">' + options + '</select>')
                        + '<div><div style="font-size:12px;color:#6b7280;margin-bottom:3px">' + T.qty + '</div><input type="number" min="1" step="1" value="' + st.qty + '" data-aq-qty="' + key + '" style="width:80px;padding:8px 10px;border:1px solid #d4d4d8;border-radius:8px"></div>'
                        + '<div style="flex:1;text-align:right"><div data-aq-line="' + key + '" style="font-size:18px;font-weight:700;color:#0a78a8">' + money(pack.price * st.qty) + '</div>'
                        + '<div data-aq-months="' + key + '" style="font-size:12px;color:#6b7280">' + (isItem ? '' : T.enough + ' ' + fmt(pack.amount * st.qty / monthly) + ' ' + T.months) + '</div></div>'
                        + '</div>'
                        + '<div style="margin-top:6px"><a href="' + pack.url + '" data-aq-link="' + key + '" style="font-size:13px;color:#0a78a8">' + pack.name + '</a></div>'
                        + '</div>';
                });

                $('c-cards').innerHTML = html;
                summary();
            };

            const refreshLine = (key) => {
                const st = state[key];
                const pack = data[key].packs[st.index];

                document.querySelector('[data-aq-line="' + key + '"]').textContent = money(pack.price * st.qty);
                document.querySelector('[data-aq-months="' + key + '"]').textContent = data[key].kind === 'item' ? '' : T.enough + ' ' + fmt(pack.amount * st.qty / st.need) + ' ' + T.months;

                const link = document.querySelector('[data-aq-link="' + key + '"]');

                link.href = pack.url;
                link.textContent = pack.name;
                summary();
            };

            const cookie = (name) => {
                const m = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));

                return m ? decodeURIComponent(m[1]) : '';
            };

            const addAll = async () => {
                const button = $('c-add');
                const label = button.textContent;

                button.disabled = true;
                button.textContent = T.adding;

                try {
                    for (const key of Object.keys(data)) {
                        const st = state[key];

                        if (! st || ! st.checked) {
                            continue;
                        }

                        const response = await fetch(cartUrl, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-XSRF-TOKEN': cookie('XSRF-TOKEN'),
                            },
                            body: JSON.stringify({ product_id: data[key].packs[st.index].id, quantity: st.qty }),
                        });

                        if (! response.ok) {
                            throw new Error('cart');
                        }
                    }

                    window.location.href = cartPage;
                } catch (error) {
                    button.disabled = false;
                    button.textContent = label;
                    $('c-hint').textContent = T.fail;
                }
            };

            document.addEventListener('input', (event) => {
                const el = event.target;

                if (el.id && el.id.indexOf('c-') === 0 && el.id !== 'c-add') {
                    render();
                } else if (el.dataset && el.dataset.aqQty) {
                    state[el.dataset.aqQty].qty = Math.max(1, parseInt(el.value, 10) || 1);
                    refreshLine(el.dataset.aqQty);
                }
            });

            document.addEventListener('change', (event) => {
                const el = event.target;

                if (el.id === 'c-shape' || el.id === 'c-period') {
                    render();
                } else if (el.dataset && el.dataset.aqCheck) {
                    state[el.dataset.aqCheck].checked = el.checked;
                    el.closest('div').style.borderColor = el.checked ? '#0a78a8' : '#e5e7eb';
                    summary();
                } else if (el.dataset && el.dataset.aqPack) {
                    state[el.dataset.aqPack].index = parseInt(el.value, 10);
                    refreshLine(el.dataset.aqPack);
                }
            });

            document.addEventListener('click', (event) => {
                if (event.target.id === 'c-add') {
                    addAll();
                }
            });

            let tries = 0;

            const timer = setInterval(() => {
                if ($('c-cards')) {
                    render();
                }

                if (++tries > 12) {
                    clearInterval(timer);
                }
            }, 400);
        })();
    </script></x-shop::layouts>
