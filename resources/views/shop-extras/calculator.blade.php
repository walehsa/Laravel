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
@endphp

<x-shop::layouts>
    <x-slot:title>
        {{ $t('Калькулятор басейну — AquaBass', 'Калькулятор бассейна — AquaBass') }}
    </x-slot>

    <div class="container mt-8 px-15 max-lg:px-8" style="margin-bottom:50px" id="aq-calc">
        <h1 class="text-3xl font-medium max-sm:text-2xl" style="margin-bottom:8px">{{ $t('Калькулятор басейну', 'Калькулятор бассейна') }}</h1>

        <p style="color:#4b5563;margin-bottom:22px;max-width:760px">
            {{ $t('Введіть розміри басейну, і ми порахуємо його об’єм та підкажемо, скільки препаратів потрібно на місяць. Одразу можна перейти до покупки.', 'Введите размеры бассейна, и мы посчитаем его объём и подскажем, сколько препаратов нужно на месяц. Сразу можно перейти к покупке.') }}
        </p>

        <div style="display:grid;grid-template-columns:minmax(260px,380px) 1fr;gap:28px;align-items:start" class="aq-calc-grid">
            <div style="border:1px solid #e5e7eb;border-radius:12px;padding:18px;background:#fff">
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
                <input id="c-depth" type="number" min="0" step="0.1" value="1.5" style="width:100%;padding:9px 10px;border:1px solid #d4d4d8;border-radius:8px">

                <div style="margin-top:18px;padding:14px;border-radius:10px;background:#e3f3fa;color:#0a78a8">
                    <div style="font-size:13px">{{ $t('Об’єм води', 'Объём воды') }}</div>
                    <div style="font-size:28px;font-weight:700"><span id="c-volume">0</span> м³</div>
                </div>
            </div>

            <div id="c-result"></div>
        </div>

        <p style="margin-top:22px;font-size:13px;color:#6b7280;max-width:820px">
            {{ $t('Розрахунок орієнтовний і спирається на дозування з описів товарів (30 днів, звичайне навантаження). Реальні норми залежать від температури води, кількості купальників і погоди, тому завжди дивіться інструкцію на упаковці.', 'Расчёт ориентировочный и опирается на дозировки из описаний товаров (30 дней, обычная нагрузка). Реальные нормы зависят от температуры воды, количества купающихся и погоды, поэтому всегда смотрите инструкцию на упаковке.') }}
        </p>
    </div>

    <style>
        @media (max-width: 860px) { .aq-calc-grid { grid-template-columns: 1fr !important; } }
    </style>

    <script>
        (() => {
            const data = @json($payload);
            const ru = @json($ru);
            const $ = (id) => document.getElementById(id);
            const txt = {
                monthNeed: ru ? 'Нужно на месяц' : 'Потрібно на місяць',
                buy: ru ? 'Купить' : 'Купити',
                enough: ru ? 'хватит примерно на' : 'вистачить приблизно на',
                months: ru ? 'мес.' : 'міс.',
                pcs: ru ? 'шт.' : 'шт.',
                empty: ru ? 'Введите размеры бассейна.' : 'Введіть розміри басейну.',
                kg: ru ? 'кг' : 'кг',
                l: ru ? 'л' : 'л',
            };

            const fmt = (n) => (Math.round(n * 100) / 100).toString().replace('.', ',');
            const money = (n) => Math.round(n).toLocaleString('uk-UA') + ' ₴';

            const volume = () => {
                const shape = $('c-shape').value;
                const length = parseFloat($('c-length').value) || 0;
                const width = parseFloat($('c-width').value) || 0;
                const depth = parseFloat($('c-depth').value) || 0;

                if (shape === 'round') {
                    return Math.PI / 4 * length * length * depth;
                }

                if (shape === 'oval') {
                    return Math.PI / 4 * length * width * depth;
                }

                return length * width * depth;
            };

            const pickPack = (packs, need) => {
                const enough = packs.find((p) => p.amount >= need);

                if (enough) {
                    return { pack: enough, qty: 1 };
                }

                const biggest = packs[packs.length - 1];

                return { pack: biggest, qty: Math.ceil(need / biggest.amount) };
            };

            const render = () => {
                const shape = $('c-shape').value;

                $('c-width-box').style.display = shape === 'round' ? 'none' : '';
                $('c-length-label').textContent = shape === 'round' ? (ru ? 'Диаметр, м' : 'Діаметр, м') : (ru ? 'Длина, м' : 'Довжина, м');

                const v = volume();

                $('c-volume').textContent = fmt(v);

                if (v <= 0) {
                    $('c-result').innerHTML = '<p style="color:#6b7280">' + txt.empty + '</p>';

                    return;
                }

                let html = '';

                Object.values(data).forEach((prep) => {
                    const need = v * prep.perM3;
                    const unit = prep.unit === 'l' ? txt.l : txt.kg;
                    const choice = pickPack(prep.packs, need);
                    const total = choice.pack.price * choice.qty;
                    const months = (choice.pack.amount * choice.qty) / need;

                    const others = prep.packs.map((p) => '<a href="' + p.url + '" style="display:inline-block;margin:4px 6px 0 0;padding:4px 10px;border:1px solid #d4d4d8;border-radius:999px;font-size:13px;color:#0a78a8">' + fmt(p.amount) + ' ' + unit + ' · ' + money(p.price) + '</a>').join('');

                    html += '<div style="border:1px solid #e5e7eb;border-radius:12px;padding:16px 18px;background:#fff;margin-bottom:14px">'
                        + '<div style="font-weight:700;font-size:17px">' + prep.title + '</div>'
                        + '<div style="font-size:13px;color:#6b7280;margin:2px 0 10px">' + prep.how + '</div>'
                        + '<div>' + txt.monthNeed + ': <b>' + fmt(need) + ' ' + unit + '</b></div>'
                        + '<div style="margin-top:8px;display:flex;flex-wrap:wrap;align-items:center;gap:12px">'
                        + '<div style="flex:1;min-width:220px"><a href="' + choice.pack.url + '" style="color:#0a78a8;font-weight:600">' + choice.pack.name + '</a>'
                        + '<div style="font-size:13px;color:#4b5563">' + (choice.qty > 1 ? choice.qty + ' ' + txt.pcs + ' × ' : '') + money(choice.pack.price) + ' · ' + txt.enough + ' ' + fmt(months) + ' ' + txt.months + '</div></div>'
                        + '<a href="' + choice.pack.url + '" style="padding:9px 18px;border-radius:8px;background:#0a78a8;color:#fff;font-weight:600;white-space:nowrap">' + txt.buy + ' · ' + money(total) + '</a>'
                        + '</div>'
                        + '<div style="margin-top:8px">' + others + '</div>'
                        + '</div>';
                });

                $('c-result').innerHTML = html;
            };

            ['c-shape', 'c-length', 'c-width', 'c-depth'].forEach((id) => {
                $(id).addEventListener('input', render);
                $(id).addEventListener('change', render);
            });

            render();
        })();
    </script>
</x-shop::layouts>
