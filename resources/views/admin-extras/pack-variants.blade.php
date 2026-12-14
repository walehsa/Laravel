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
                'custom' => $db::table('variant_labels')->where('product_id', $pid)->value('label'),
                'price' => $flat->price ?? null,
                'status' => (bool) ($flat->status ?? false),
                'sku' => $db::table('products')->where('id', $pid)->value('sku'),
                'stock' => (int) $db::table('product_inventories')->where('product_id', $pid)->sum('qty'),
                'thumb' => ($img = $db::table('product_images')->where('product_id', $pid)->orderBy('position')->orderBy('id')->value('path')) ? \Illuminate\Support\Facades\Storage::url($img) : null,
            ];
        })->sortBy('price')->values();

        $members = $members->where('id', $product->id)->merge($members->where('id', '!=', $product->id))->values();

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
        data-url-label="{{ route('admin.catalog.products.pack_variant.label', $product->id) }}"
        data-url-item="{{ url(config('app.admin_url').'/catalog/products/pack-variant/'.$product->id.'/item') }}"
        data-token="{{ csrf_token() }}"
        v-pre
    >
        <div class="mb-2.5 flex justify-between gap-5 p-4">
            <div class="flex flex-col gap-2">
                <p class="text-base font-semibold text-gray-800 dark:text-white">Різновиди</p>

                <p class="text-xs font-medium text-gray-500 dark:text-gray-300">
                    Інші варіанти цього товару (фасування, потужність, модель). Кожен — окрема картка; на сайті вони перемикаються плитками. Фасування вказувати не обов'язково.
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
                <p style="font-weight:600;margin-bottom:6px">Створити новий різновид (копія цього товару)</p>

                <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:flex-end">
                    <div>
                        <label style="display:block;font-size:12px;color:#71717a">Фасування (необов'язково)</label>
                        <select id="aq-pv-pack" style="{{ $inputStyle }};min-width:150px">
                            <option value="">— без фасування —</option>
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
                        <label style="display:block;font-size:12px;color:#71717a">Назва (обов'язкова, якщо без фасування)</label>
                        <input id="aq-pv-name" type="text" style="{{ $inputStyle }};width:100%">
                    </div>

                    <div class="secondary-button" id="aq-pv-add" style="cursor:pointer">Створити</div>
                </div>
            </div>

            <p id="aq-pv-msg" style="margin-top:8px;font-size:13px"></p>
        </div>

        <div style="overflow-x:auto">
            <table style="width:100%;font-size:14px;border-collapse:collapse" class="text-gray-800 dark:text-white">
                <thead>
                    <tr style="text-align:left;background:#f4f4f5;color:#52525b">
                        <th style="padding:8px 12px">Фото</th>
                        <th style="padding:8px 12px">Назва</th>
                        <th style="padding:8px 12px">Фасування</th>
                        <th style="padding:8px 12px" title="Короткий напис на плитці на сайті, наприклад «0,75 кВт». Якщо порожньо — береться з назви.">Підпис на сайті</th>
                        <th style="padding:8px 12px">Артикул</th>
                        <th style="padding:8px 12px">Залишки</th>
                        <th style="padding:8px 12px">Ціна</th>
                        <th style="padding:8px 12px"></th>
                    </tr>
                </thead>

                <tbody id="aq-pv-rows">
                    @foreach ($members as $m)
                        <tr data-aq-row="{{ $m->id }}" style="border-top:1px solid #e4e4e7;{{ $m->id == $product->id ? 'background:#e3f3fa' : '' }}">
                            <td style="padding:8px 12px">
                                <div data-f="thumb" style="width:48px;height:48px;border:1px solid #e4e4e7;border-radius:6px;overflow:hidden;background:#fff;display:flex;align-items:center;justify-content:center">
                                    @if ($m->thumb)
                                        <img src="{{ $m->thumb }}" alt="" style="max-width:100%;max-height:100%;object-fit:contain">
                                    @endif
                                </div>
                            </td>
                            <td style="padding:8px 12px;max-width:340px" data-f="name">{{ $m->name }}@unless ($m->status) <span style="color:#b91c1c"> (вимкнено)</span>@endunless</td>
                            <td style="padding:8px 12px;font-weight:600" data-f="label">{{ $m->label }}</td>
                            <td style="padding:8px 12px">
                                <input type="text" maxlength="80" data-aq-label="{{ $m->id }}" value="{{ $m->custom }}" placeholder="напр. 0,75 кВт" style="{{ $inputStyle }};width:150px">
                            </td>
                            <td style="padding:8px 12px" data-f="sku">{{ $m->sku }}</td>
                            <td style="padding:8px 12px" data-f="stock">{{ $m->stock }}</td>
                            <td style="padding:8px 12px;white-space:nowrap" data-f="price">{{ $m->price ? number_format($m->price, 2, '.', '') : '—' }} грн</td>
                            <td style="padding:8px 12px;white-space:nowrap;text-align:right">
                                @if ($m->id == $product->id)
                                    <span style="color:#71717a">основний товар</span>
                                @else
                                    <span data-aq-edit="{{ $m->id }}" title="Редагувати різновид" style="cursor:pointer;color:#0a78a8;margin-right:12px">✎ Редагувати</span>

                                    <span data-aq-unlink="{{ $m->id }}" title="Прибрати з різновидів" style="cursor:pointer;color:#b91c1c">✕</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div id="aq-pv-drawer" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.35)">
            <div style="position:absolute;top:0;right:0;bottom:0;width:560px;max-width:100%;background:#fff;box-shadow:-4px 0 20px rgba(0,0,0,.2);display:flex;flex-direction:column">
                <div style="display:flex;justify-content:space-between;align-items:center;padding:16px 20px;border-bottom:1px solid #e4e4e7">
                    <span style="font-size:18px;font-weight:700;color:#18181b">Редагування різновиду</span>
                    <span id="aq-dr-close" style="cursor:pointer;font-size:22px;color:#52525b">×</span>
                </div>

                <div id="aq-dr-body" style="flex:1;overflow-y:auto;padding:16px 20px;color:#27272a"></div>

                <div style="display:flex;justify-content:flex-end;gap:10px;padding:12px 20px;border-top:1px solid #e4e4e7">
                    <span id="aq-dr-msg" style="flex:1;font-size:13px;align-self:center"></span>
                    <span class="secondary-button" id="aq-dr-cancel" style="cursor:pointer">Скасувати</span>
                    <span class="primary-button" id="aq-dr-save" style="cursor:pointer">Зберегти</span>
                </div>
            </div>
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


            let variant = null;

            const field = (label, inner, extra = '') => '<div style="margin-bottom:12px;' + extra + '"><label style="display:block;font-size:13px;font-weight:600;margin-bottom:4px">' + label + '</label>' + inner + '</div>';

            const inputCss = 'border:1px solid #d4d4d8;border-radius:6px;padding:8px 10px;font-size:14px;width:100%;background:#fff;color:#27272a';

            const imagesHtml = (images) => '<div style="display:flex;flex-wrap:wrap;gap:8px">' + images.map((im, i) =>
                '<div data-aq-img-id="' + im.id + '" draggable="true" title="Перетягніть, щоб змінити порядок" style="position:relative;width:96px;height:96px;cursor:grab;border:' + (i === 0 ? '2px solid #0a78a8' : '1px solid #d4d4d8') + ';border-radius:8px;overflow:hidden;background:#fff">' +
                '<img src="' + esc(im.url) + '" draggable="false" style="width:100%;height:100%;object-fit:contain;pointer-events:none">' +
                (i === 0 ? '<span style="position:absolute;left:3px;top:3px;background:#0a78a8;color:#fff;font-size:10px;font-weight:700;padding:1px 5px;border-radius:4px">ГОЛОВНА</span>' : '<span data-aq-img-main="' + im.id + '" title="Зробити головною" style="position:absolute;left:3px;top:3px;background:#fff;border:1px solid #0a78a8;color:#0a78a8;font-size:11px;padding:3px 7px;border-radius:4px;cursor:pointer;z-index:2">головна</span>') +
                '<span data-aq-img-del="' + im.id + '" title="Видалити фото" style="position:absolute;right:3px;top:3px;background:#fff;border:1px solid #b91c1c;color:#b91c1c;font-size:12px;line-height:14px;padding:0 5px;border-radius:4px;cursor:pointer">×</span></div>').join('') +
                '<label style="width:96px;height:96px;border:1px dashed #a1a1aa;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:28px;color:#a1a1aa;cursor:pointer">+<input id="aq-dr-file" type="file" accept="image/*" multiple style="display:none"></label></div>';

            const renderDrawer = (v) => {
                variant = v;

                const groups = {};

                v.options.forEach((o) => { (groups[o.group] = groups[o.group] || []).push(o); });

                const select = '<select id="aq-dr-pack" style="' + inputCss + '"><option value=""' + (v.pack ? '' : ' selected') + '>— без фасування —</option>' + Object.keys(groups).map((g) => '<optgroup label="' + g + '">' + groups[g].map((o) => '<option value="' + esc(o.value) + '"' + (o.value === v.pack ? ' selected' : '') + (o.disabled ? ' disabled' : '') + '>' + esc(o.label) + (o.disabled ? ' (вже є)' : '') + '</option>').join('') + '</optgroup>').join('') + '</select>';

                $('aq-dr-body').innerHTML =
                    field('Назва (українська)', '<input id="aq-dr-name-uk" style="' + inputCss + '" value="' + esc(v.name_uk) + '">') +
                    field('Назва (російська)', '<input id="aq-dr-name-ru" style="' + inputCss + '" value="' + esc(v.name_ru) + '">') +
                    field('Зображення (' + v.images.length + ')', '<div id="aq-dr-images">' + imagesHtml(v.images) + '</div><div style="font-size:12px;color:#71717a;margin-top:4px">Перше фото — головне. Перетягуйте фото, щоб змінити порядок, або натисніть «головна». Зміни зберігаються одразу.</div>') +
                    field('Наявність (що бачить покупець)', '<select id="aq-dr-avail" style="' + inputCss + '"><option value="">— за залишками —</option>' + v.availability_options.map((o) => '<option value="' + o.id + '"' + (o.id === v.availability ? ' selected' : '') + '>' + esc(o.label) + '</option>').join('') + '</select>') +
                    field('Залишки, шт.', '<input id="aq-dr-stock" type="number" min="0" style="' + inputCss + ';width:140px" value="' + esc(v.stock) + '">') +
                    '<div style="font-size:13px;font-weight:600;margin-bottom:4px">Габаритні розміри</div><div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-bottom:12px">' +
                    [['width', 'Ширина, см'], ['height', 'Висота, см'], ['length', 'Довжина, см'], ['weight', 'Вага, кг']].map(([k, l]) => '<div><label style="font-size:12px;color:#71717a">' + l + '</label><input id="aq-dr-' + k + '" style="' + inputCss + '" value="' + esc(v[k]) + '"></div>').join('') + '</div>' +
                    '<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">' +
                    field('Ціна, грн', '<input id="aq-dr-price" type="number" step="0.01" min="0" style="' + inputCss + '" value="' + esc(v.price) + '">') +
                    field('Артикул', '<input id="aq-dr-sku" style="' + inputCss + '" value="' + esc(v.sku) + '">') + '</div>' +
                    field('Фасування', select) +
                    '<label style="display:flex;gap:8px;align-items:center;font-size:14px"><input id="aq-dr-status" type="checkbox"' + (v.status ? ' checked' : '') + '> Показувати на сайті</label>';
            };

            const openDrawer = async (vid) => {
                $('aq-dr-msg').textContent = '';
                $('aq-pv-drawer').style.display = 'block';
                $('aq-dr-body').textContent = 'Завантаження…';

                try {
                    renderDrawer(await call(box().dataset.urlItem + '/' + vid));
                } catch (error) {
                    $('aq-dr-body').textContent = error.message;
                }
            };

            const closeDrawer = () => { $('aq-pv-drawer').style.display = 'none'; };

            const updateRow = (v) => {
                const row = document.querySelector('[data-aq-row="' + v.id + '"]');

                if (! row) {
                    return;
                }

                row.querySelector('[data-f="name"]').innerHTML = esc(v.name_uk) + (v.status ? '' : ' <span style="color:#b91c1c"> (вимкнено)</span>');
                row.querySelector('[data-f="label"]').textContent = v.pack_label;
                row.querySelector('[data-f="sku"]').textContent = v.sku;
                row.querySelector('[data-f="stock"]').textContent = v.stock;
                row.querySelector('[data-f="price"]').textContent = v.price + ' грн';
                row.querySelector('[data-f="thumb"]').innerHTML = v.thumb ? '<img src="' + esc(v.thumb) + '" alt="" style="max-width:100%;max-height:100%;object-fit:contain">' : '';
            };

            let dragId = null;

            document.addEventListener('dragstart', (e) => {
                const item = e.target.closest ? e.target.closest('[data-aq-img-id]') : null;

                if (! item) {
                    return;
                }

                dragId = item.dataset.aqImgId;
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', dragId);
            });

            document.addEventListener('dragover', (e) => {
                if (dragId && e.target.closest('[data-aq-img-id]')) {
                    e.preventDefault();
                }
            });

            document.addEventListener('drop', async (e) => {
                const target = e.target.closest ? e.target.closest('[data-aq-img-id]') : null;

                if (! dragId || ! target) {
                    return;
                }

                e.preventDefault();

                const fromId = dragId;

                dragId = null;

                if (fromId === target.dataset.aqImgId) {
                    return;
                }

                const ids = [...document.querySelectorAll('#aq-dr-images [data-aq-img-id]')].map((el) => el.dataset.aqImgId);

                ids.splice(ids.indexOf(fromId), 1);
                ids.splice(ids.indexOf(target.dataset.aqImgId), 0, fromId);

                try {
                    const data = await post(box().dataset.urlItem + '/' + variant.id + '/images-order', { order: ids });

                    variant.images = data.images;
                    $('aq-dr-images').innerHTML = imagesHtml(data.images);
                    updateRow({ ...variant, thumb: data.images[0] ? data.images[0].url : null, status: $('aq-dr-status').checked, name_uk: $('aq-dr-name-uk').value, price: $('aq-dr-price').value, sku: $('aq-dr-sku').value, stock: $('aq-dr-stock').value, pack_label: $('aq-dr-pack').value ? $('aq-dr-pack').selectedOptions[0].textContent.replace(' (вже є)', '') : '—' });
                } catch (error) {
                    $('aq-dr-msg').style.color = '#b91c1c';
                    $('aq-dr-msg').textContent = error.message;
                }
            });

            document.addEventListener('dragend', () => { dragId = null; });

            document.addEventListener('click', async (e) => {
                const t = e.target;
                const edit = t.closest('[data-aq-edit]');

                if (edit) {
                    openDrawer(edit.dataset.aqEdit);

                    return;
                }

                if (t.closest('#aq-dr-close, #aq-dr-cancel')) {
                    closeDrawer();

                    return;
                }

                const imgMain = t.closest('[data-aq-img-main]');
                const imgDel = t.closest('[data-aq-img-del]');

                if (imgMain || imgDel) {
                    if (imgDel && ! confirm('Видалити це фото?')) {
                        return;
                    }

                    const imageId = (imgMain || imgDel).dataset.aqImgMain || (imgMain || imgDel).dataset.aqImgDel;

                    try {
                        const data = await post(box().dataset.urlItem + '/' + variant.id + '/image/' + imageId, { action: imgDel ? 'delete' : 'main' });

                        variant.images = data.images;
                        $('aq-dr-images').innerHTML = imagesHtml(data.images);
                        updateRow({ ...variant, thumb: data.images[0] ? data.images[0].url : null, status: $('aq-dr-status').checked, name_uk: $('aq-dr-name-uk').value, price: $('aq-dr-price').value, sku: $('aq-dr-sku').value, stock: $('aq-dr-stock').value, pack_label: $('aq-dr-pack').value ? $('aq-dr-pack').selectedOptions[0].textContent.replace(' (вже є)', '') : '—' });
                    } catch (error) {
                        $('aq-dr-msg').style.color = '#b91c1c';
                        $('aq-dr-msg').textContent = error.message;
                    }

                    return;
                }

                if (t.closest('#aq-dr-save')) {
                    const msg = $('aq-dr-msg');

                    try {
                        msg.style.color = '#52525b';
                        msg.textContent = 'Зберігаю…';

                        const body = {
                            name_uk: $('aq-dr-name-uk').value,
                            name_ru: $('aq-dr-name-ru').value,
                            price: $('aq-dr-price').value,
                            sku: $('aq-dr-sku').value,
                            stock: $('aq-dr-stock').value || 0,
                            status: $('aq-dr-status').checked ? 1 : 0,
                            pack: $('aq-dr-pack').value,
                            availability: $('aq-dr-avail').value || null,
                        };

                        ['width', 'height', 'length', 'weight'].forEach((k) => { body[k] = $('aq-dr-' + k).value; });

                        const data = await post(box().dataset.urlItem + '/' + variant.id, body);

                        updateRow(data.variant);
                        closeDrawer();
                    } catch (error) {
                        msg.style.color = '#b91c1c';
                        msg.textContent = error.message;
                    }
                }
            });

            document.addEventListener('change', async (e) => {
                if (e.target.id !== 'aq-dr-file' || ! variant) {
                    return;
                }

                const msg = $('aq-dr-msg');

                for (const file of e.target.files) {
                    const form = new FormData();

                    form.append('image', file);

                    msg.style.color = '#52525b';
                    msg.textContent = 'Завантажую «' + file.name + '»…';

                    const response = await fetch(box().dataset.urlItem + '/' + variant.id + '/image', {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': box().dataset.token, 'X-Requested-With': 'XMLHttpRequest' },
                        body: form,
                    });

                    const data = await response.json();

                    if (! response.ok) {
                        msg.style.color = '#b91c1c';
                        msg.textContent = data.message || Object.values(data.errors || {}).flat().join(' ') || 'Помилка завантаження';

                        return;
                    }

                    variant.images = data.images;
                    $('aq-dr-images').innerHTML = imagesHtml(data.images);
                }

                msg.textContent = 'Фото додано.';
                updateRow({ ...variant, thumb: variant.images[0] ? variant.images[0].url : null, status: $('aq-dr-status').checked, name_uk: $('aq-dr-name-uk').value, price: $('aq-dr-price').value, sku: $('aq-dr-sku').value, stock: $('aq-dr-stock').value, pack_label: $('aq-dr-pack').value ? $('aq-dr-pack').selectedOptions[0].textContent.replace(' (вже є)', '') : '—' });
            });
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
                            ? data.data.map((p) => '<div style="display:flex;justify-content:space-between;gap:8px;align-items:center;padding:6px 0;border-bottom:1px solid #f4f4f5"><span>' + esc(p.name) + ' <span style="color:#71717a">(' + esc(p.sku) + (p.label ? ', ' + esc(p.label) : '') + (p.price ? ', ' + esc(p.price) + ' грн' : '') + ')</span></span><span class="secondary-button" data-aq-link="' + p.id + '" style="cursor:pointer;white-space:nowrap">Додати</span></div>').join('')
                            : '<span style="color:#71717a">Нічого не знайдено</span>';
                    } catch (error) {
                        out.textContent = error.message;
                    }
                }, 350);
            });

            document.addEventListener('change', async (e) => {
                const input = e.target.closest ? e.target.closest('[data-aq-label]') : null;

                if (! input) {
                    return;
                }

                try {
                    await post(box().dataset.urlLabel, { product_id: input.dataset.aqLabel, label: input.value });

                    input.style.borderColor = '#16a34a';

                    say('Підпис збережено.', false);
                } catch (error) {
                    input.style.borderColor = '#b91c1c';

                    say(error.message);
                }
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

                        if (price === '') {
                            throw new Error('Вкажіть ціну.');
                        }

                        if (! pack && $('aq-pv-name').value.trim() === '') {
                            throw new Error('Без фасування вкажіть назву нового товару.');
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
