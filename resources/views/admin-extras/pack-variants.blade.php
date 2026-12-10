@if ($product->type === 'simple' && ! $product->parent_id)
    @php
        $db = \Illuminate\Support\Facades\DB::class;

        $attrIds = $db::table('attributes')->whereIn('code', ['size_group', 'pack_weight', 'pack_volume'])->pluck('id', 'code');

        $groupCode = $db::table('product_attribute_values')
            ->where('product_id', $product->id)
            ->where('attribute_id', $attrIds['size_group'])
            ->value('text_value');

        $memberIds = $groupCode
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
                'option' => $optionId,
                'label' => $optionId ? $labelOf($optionId) : '—',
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
    @endphp

    <div id="aq-pack-variants" class="box-shadow relative rounded-sm bg-white p-4 dark:bg-gray-900">
        <p class="text-base font-semibold text-gray-800 dark:text-white" v-pre>Різновиди (фасування)</p>

        <p class="mb-3 text-xs font-medium text-gray-500 dark:text-gray-300" v-pre>
            Інші фасування цього товару. Кожне — окрема картка зі своєю ціною та фото; на сайті вони перемикаються плитками. Щоб додати нове, виберіть фасування, вкажіть ціну й натисніть «Додати різновид».
        </p>

        <table style="width:100%;font-size:14px;border-collapse:collapse;margin-bottom:12px" v-pre>
            <thead>
                <tr style="text-align:left;color:#71717a;border-bottom:1px solid #e4e4e7">
                    <th style="padding:6px 8px 6px 0">Фасування</th>
                    <th style="padding:6px 8px">Назва</th>
                    <th style="padding:6px 8px">Ціна</th>
                    <th style="padding:6px 8px">Статус</th>
                    <th></th>
                </tr>
            </thead>

            <tbody>
                @foreach ($members as $m)
                    <tr style="border-bottom:1px solid #f4f4f5;{{ $m->id == $product->id ? 'background:#e3f3fa' : '' }}">
                        <td style="padding:6px 8px 6px 0;font-weight:600">{{ $m->label }}</td>
                        <td style="padding:6px 8px">{{ $m->name }}</td>
                        <td style="padding:6px 8px">{{ $m->price ? number_format($m->price, 2, '.', '') : '—' }} грн</td>
                        <td style="padding:6px 8px">{{ $m->status ? 'Увімкнено' : 'Вимкнено' }}</td>
                        <td style="padding:6px 0;text-align:right">
                            @if ($m->id == $product->id)
                                <span style="color:#71717a">ця картка</span>
                            @else
                                <a href="{{ route('admin.catalog.products.edit', $m->id) }}" style="color:#0a78a8">Редагувати</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:flex-end" v-pre>
            <div>
                <label style="display:block;font-size:12px;color:#71717a">Нове фасування</label>
                <select id="aq-pv-pack" style="border:1px solid #d4d4d8;border-radius:6px;padding:7px 9px;min-width:150px;font-size:14px;background:#fff;color:#27272a">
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
                <input id="aq-pv-price" type="number" step="0.01" min="0" value="{{ $currentPrice ? number_format($currentPrice, 2, '.', '') : '' }}" style="border:1px solid #d4d4d8;border-radius:6px;padding:7px 9px;width:110px;font-size:14px;background:#fff;color:#27272a">
            </div>

            <div style="flex:1;min-width:200px">
                <label style="display:block;font-size:12px;color:#71717a">Назва (можна залишити порожньою — створиться сама)</label>
                <input id="aq-pv-name" type="text" style="border:1px solid #d4d4d8;border-radius:6px;padding:7px 9px;width:100%;font-size:14px;background:#fff;color:#27272a">
            </div>

            <button id="aq-pv-add" type="button" class="primary-button">Додати різновид</button>
        </div>

        <p id="aq-pv-msg" style="margin-top:8px;font-size:13px"></p>
    </div>

    <script>
        (() => {
            const btn = document.getElementById('aq-pv-add');

            if (! btn || btn.dataset.ready) {
                return;
            }

            btn.dataset.ready = '1';

            const msg = document.getElementById('aq-pv-msg');

            btn.addEventListener('click', async () => {
                const pack = document.getElementById('aq-pv-pack').value;
                const price = document.getElementById('aq-pv-price').value;
                const name = document.getElementById('aq-pv-name').value;

                if (! pack || price === '') {
                    msg.style.color = '#b91c1c';
                    msg.textContent = 'Виберіть фасування й вкажіть ціну.';

                    return;
                }

                if (! confirm('Спочатку збережіть зміни цього товару, інакше вони зникнуть після додавання. Додати різновид?')) {
                    return;
                }

                btn.disabled = true;
                msg.style.color = '#52525b';
                msg.textContent = 'Додаю…';

                try {
                    const response = await fetch(@json(route('admin.catalog.products.pack_variant.store', $product->id)), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': @json(csrf_token()),
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({ pack, price, name }),
                    });

                    const data = await response.json();

                    if (! response.ok) {
                        throw new Error(data.message || Object.values(data.errors || {}).flat().join(' ') || 'Помилка');
                    }

                    window.location.href = data.edit_url;
                } catch (error) {
                    btn.disabled = false;
                    msg.style.color = '#b91c1c';
                    msg.textContent = error.message;
                }
            });
        })();
    </script>
@endif
