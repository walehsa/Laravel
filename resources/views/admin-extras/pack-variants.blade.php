@if ($product->type === 'simple' && ! $product->parent_id)
    @php
        $db = \Illuminate\Support\Facades\DB::class;

        $attrIds = $db::table('attributes')->whereIn('code', ['size_group', 'pack_weight', 'pack_volume'])->pluck('id', 'code');

        $groupCode = $db::table('product_attribute_values')
            ->where('product_id', $product->id)
            ->where('attribute_id', $attrIds['size_group'])
            ->value('text_value');

        $memberIds = filled($groupCode)
            ? $db::table('product_attribute_values')->where('attribute_id', $attrIds['size_group'])->where('text_value', $groupCode)->pluck('product_id')
            : collect([$product->id]);

        $labelOf = fn ($optionId) => $db::table('attribute_option_translations')
            ->where('attribute_option_id', $optionId)
            ->where('locale', 'uk')
            ->value('label') ?: $db::table('attribute_options')->where('id', $optionId)->value('admin_name');

        $members = $memberIds->map(function ($pid) use ($db, $attrIds, $labelOf) {
            $optionId = $db::table('product_attribute_values')
                ->where('product_id', $pid)
                ->whereIn('attribute_id', [$attrIds['pack_weight'], $attrIds['pack_volume']])
                ->whereNotNull('integer_value')
                ->value('integer_value');

            $flat = $db::table('product_flat')->where('product_id', $pid)->where('locale', 'uk')->first();

            return (object) [
                'id' => $pid,
                'label' => $optionId ? $labelOf($optionId) : '—',
                'option' => $optionId,
                'name' => $flat->name ?? '',
                'price' => $flat->price ?? null,
                'status' => (bool) ($flat->status ?? false),
            ];
        })->sortBy('price')->values();

        $usedOptions = $members->pluck('option')->filter()->all();

        $optionGroups = [];

        foreach (['pack_weight' => 'Вага', 'pack_volume' => 'Об\'єм'] as $code => $title) {
            $optionGroups[$title] = $db::table('attribute_options')
                ->where('attribute_id', $attrIds[$code])
                ->orderBy('sort_order')->orderBy('id')
                ->pluck('id')
                ->reject(fn ($oid) => in_array($oid, $usedOptions))
                ->mapWithKeys(fn ($oid) => [$code.':'.$oid => $labelOf($oid)])
                ->all();
        }

        $currentPrice = $db::table('product_attribute_values')
            ->where('product_id', $product->id)
            ->where('attribute_id', $db::table('attributes')->where('code', 'price')->value('id'))
            ->value('float_value');

        $inputStyle = 'border:1px solid #d4d4d8;border-radius:6px;padding:7px 9px;font-size:14px;background:#fff;color:#27272a';
    @endphp

    <div
        id="aq-pack-variants"
        class="box-shadow relative rounded-sm bg-white dark:bg-gray-900"
        data-product="{{ $product->id }}"
        data-url-store="{{ route('admin.catalog.products.pack_variant.store', $product->id) }}"
        data-url-search="{{ route('admin.catalog.products.pack_variant.search', $product->id) }}"
        data-url-link="{{ route('admin.catalog.products.pack_variant.link', $product->id) }}"
        data-url-unlink="{{ route('admin.catalog.products.pack_variant.unlink', $product->id) }}"
        data-token="{{ csrf_token() }}"
        v-pre
    >
        <div class="mb-2.5 flex justify-between gap-5 p-4">
            <div class="flex flex-col gap-2">
                <p class="text-base font-semibold text-gray-800 dark:text-white">Різновиди (фасування)</p>

                <p class="text-xs font-medium text-gray-500 dark:text-gray-300">
                    Інші фасування цього товару. Кожне — окрема картка; на сайті вони перемикаються плитками.
                </p>
            </div>

            <div class="flex items-center gap-x-1">
                <div class="secondary-button" id="aq-pv-toggle" style="cursor:pointer">Додати різновид</div>
            </div>
        </div>

        <div id="aq-pv-panel" style="display:none;padding:0 16px 16px">
            <div style="border:1px solid #e4e4e7;border-radius:8px;padding:12px;margin-bottom:12px">
                <p style="font-weight:600;margin-bottom:6px">Додати вже існуючий товар</p>

                <input id="aq-pv-q" type="text" placeholder="Почніть вводити назву або артикул…" style="{{ $inputStyle }};width:100%">

                <div id="aq-pv-results" style="margin-top:8px"></div>
            </div>

            <div style="border:1px solid #e4e4e7;border-radius:8px;padding:12px">
                <p style="font-weight:600;margin-bottom:6px">Створити нове фасування (копія цього товару)</p>

                <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:flex-end">
                    <div>
                        <label style="display:block;font-size:12px;color:#71717a">Фасування</label>
                        <select id="aq-pv-pack" style="{{ $inputStyle }};min-width:150px">
                            <option value="">— виберіть —</option>
                            @foreach ($optionGroups as $title => $options)
                                @if ($options)
                                    <optgroup label="{{ $title }}">
                                        @foreach ($options as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label style="display:block;font-size:12px;color:#71717a">Ціна, грн</label>
                        <input id="aq-pv-price" type="number" step="0.01" min="0" value="{{ $currentPrice ? number_format($currentPrice, 2, '.', '') : '' }}" style="{{ $inputStyle }};width:110px">
                    </div>

                    <div style="flex:1;min-width:200px">
                        <label style="display:block;font-size:12px;color:#71717a">Назва (можна залишити порожньою)</label>
                        <input id="aq-pv-name" type="text" style="{{ $inputStyle }};width:100%">
                    </div>

                    <div class="secondary-button" id="aq-pv-add" style="cursor:pointer">Створити</div>
                </div>
            </div>

            <p id="aq-pv-msg" style="margin-top:8px;font-size:13px"></p>
        </div>

        <div class="grid">
            @foreach ($members as $m)
                <div class="flex items-center justify-between gap-2.5 border-t border-slate-300 p-4 dark:border-gray-800" style="{{ $m->id == $product->id ? 'background:#e3f3fa' : '' }}">
                    <div>
                        <p class="text-sm font-semibold text-gray-800 dark:text-white">{{ $m->label }} — {{ $m->price ? number_format($m->price, 2, '.', '') : '—' }} грн</p>

                        <p class="text-xs text-gray-600 dark:text-gray-300">{{ $m->name }} · {{ $m->status ? 'Увімкнено' : 'Вимкнено' }}</p>
                    </div>

                    <div class="flex items-center gap-3 text-sm">
                        @if ($m->id == $product->id)
                            <span style="color:#71717a">ця картка</span>
                        @else
                            <a href="{{ route('admin.catalog.products.edit', $m->id) }}" style="color:#0a78a8">Редагувати</a>

                            <span data-aq-unlink="{{ $m->id }}" style="color:#b91c1c;cursor:pointer">Прибрати</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <script>
        (() => {
            if (window.aqPackVariants) {
                return;
            }

            window.aqPackVariants = true;

            const box = () => document.getElementById('aq-pack-variants');
            const $ = (id) => document.getElementById(id);

            const say = (text, bad = true) => {
                const m = $('aq-pv-msg');

                if (m) {
                    m.style.color = bad ? '#b91c1c' : '#52525b';
                    m.textContent = text;
                }
            };

            const call = async (url, options = {}) => {
                const b = box();

                const response = await fetch(url, {
                    ...options,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': b.dataset.token,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                const data = await response.json();

                if (! response.ok) {
                    throw new Error(data.message || Object.values(data.errors || {}).flat().join(' ') || 'Помилка');
                }

                return data;
            };

            const post = (url, body) => call(url, { method: 'POST', body: JSON.stringify(body) });

            const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

            const reloadSoon = () => setTimeout(() => window.location.reload(), 400);

            let timer = null;

            document.addEventListener('input', (e) => {
                if (e.target.id !== 'aq-pv-q') {
                    return;
                }

                clearTimeout(timer);

                timer = setTimeout(async () => {
                    const q = $('aq-pv-q').value.trim();
                    const out = $('aq-pv-results');

                    if (q.length < 2) {
                        out.innerHTML = '';

                        return;
                    }

                    try {
                        const data = await call(box().dataset.urlSearch + '?q=' + encodeURIComponent(q));

                        out.innerHTML = data.data.length
                            ? data.data.map((p) => '<div style="display:flex;justify-content:space-between;gap:8px;align-items:center;padding:6px 0;border-bottom:1px solid #f4f4f5"><span>' + esc(p.name) + ' <span style="color:#71717a">(' + esc(p.sku) + (p.label ? ', ' + esc(p.label) : ', фасування не вказано') + (p.price ? ', ' + esc(p.price) + ' грн' : '') + ')</span></span><span class="secondary-button" data-aq-link="' + p.id + '" style="cursor:pointer;white-space:nowrap">Додати</span></div>').join('')
                            : '<span style="color:#71717a">Нічого не знайдено</span>';
                    } catch (error) {
                        out.textContent = error.message;
                    }
                }, 350);
            });

            document.addEventListener('click', async (e) => {
                const t = e.target;

                if (t.closest('#aq-pv-toggle')) {
                    const panel = $('aq-pv-panel');

                    panel.style.display = panel.style.display === 'none' ? 'block' : 'none';

                    return;
                }

                const link = t.closest('[data-aq-link]');
                const unlink = t.closest('[data-aq-unlink]');
                const add = t.closest('#aq-pv-add');

                if (! link && ! unlink && ! add) {
                    return;
                }

                if (! confirm('Спочатку збережіть зміни цього товару, інакше вони зникнуть після оновлення сторінки. Продовжити?')) {
                    return;
                }

                try {
                    say('Зачекайте…', false);

                    if (link) {
                        await post(box().dataset.urlLink, { product_id: link.dataset.aqLink });
                        reloadSoon();
                    } else if (unlink) {
                        await post(box().dataset.urlUnlink, { product_id: unlink.dataset.aqUnlink });
                        reloadSoon();
                    } else {
                        const pack = $('aq-pv-pack').value;
                        const price = $('aq-pv-price').value;

                        if (! pack || price === '') {
                            throw new Error('Виберіть фасування й вкажіть ціну.');
                        }

                        const data = await post(box().dataset.urlStore, { pack, price, name: $('aq-pv-name').value });

                        window.location.href = data.edit_url;
                    }
                } catch (error) {
                    say(error.message);
                }
            });
        })();
    </script>
@endif
