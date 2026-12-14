@php
    $sizeLocale = app()->getLocale();

    $sizeGroupAttributeId = \Illuminate\Support\Facades\DB::table('attributes')->where('code', 'size_group')->value('id');

    $sizeGroup = \Illuminate\Support\Facades\DB::table('product_attribute_values')
        ->where('product_id', $product->id)
        ->where('attribute_id', $sizeGroupAttributeId)
        ->value('text_value');

    $sizeItems = collect();

    if ($sizeGroup) {
        $packAttributeIds = \Illuminate\Support\Facades\DB::table('attributes')
            ->whereIn('code', ['pack_volume', 'pack_weight'])
            ->pluck('id');

        $sizeItems = \Illuminate\Support\Facades\DB::table('product_attribute_values as g')
            ->join('product_flat as f', function ($join) use ($sizeLocale) {
                $join->on('f.product_id', '=', 'g.product_id')->where('f.locale', $sizeLocale);
            })
            ->where('g.attribute_id', $sizeGroupAttributeId)
            ->where('g.text_value', $sizeGroup)
            ->where('f.status', 1)
            ->where('f.visible_individually', 1)
            ->orderBy('f.price')
            ->get(['f.product_id', 'f.url_key', 'f.price', 'f.name'])
            ->map(function ($item) use ($packAttributeIds, $sizeLocale) {
                $optionId = \Illuminate\Support\Facades\DB::table('product_attribute_values')
                    ->where('product_id', $item->product_id)
                    ->whereIn('attribute_id', $packAttributeIds)
                    ->whereNotNull('integer_value')
                    ->value('integer_value');

                $item->label = \Illuminate\Support\Facades\DB::table('attribute_option_translations')
                    ->where('attribute_option_id', $optionId)
                    ->whereIn('locale', [$sizeLocale, 'uk'])
                    ->orderByRaw('locale = ? desc', [$sizeLocale])
                    ->value('label');

                $item->pack = $item->label;

                $item->custom = \Illuminate\Support\Facades\DB::table('variant_labels')->where('product_id', $item->product_id)->value('label');

                return $item;
            })
            ->values();

        $sizeHasPack = $sizeItems->contains(fn ($item) => filled($item->pack));

        $sizeCut = 0;

        if (! $sizeHasPack && $sizeItems->count() > 1) {
            $sizeWords = $sizeItems->map(fn ($item) => preg_split('/\s+/u', trim((string) $item->name)));

            $sizeShortest = $sizeWords->map(fn ($words) => count($words))->min();

            while (
                $sizeCut < $sizeShortest - 1
                && $sizeWords->pluck($sizeCut)->unique()->count() === 1
            ) {
                $sizeCut++;
            }
        }

        $sizeItems = $sizeItems->map(function ($item) use ($sizeHasPack, $sizeCut) {
            $short = $sizeCut > 0
                ? implode(' ', array_slice(preg_split('/\s+/u', trim((string) $item->name)), $sizeCut))
                : (string) $item->name;

            $item->label = filled($item->pack)
                ? $item->pack
                : (filled($item->custom) ? $item->custom : \Illuminate\Support\Str::limit($short, 40));

            return $item;
        })->filter(fn ($item) => filled($item->label))->values();
    }
@endphp

@if ($sizeItems->count() > 1)
    <div style="margin:20px 0 4px">
        <p style="margin-bottom:8px;font-size:15px;font-weight:600">
            @if ($sizeHasPack)
                {{ $sizeLocale === 'ru' ? 'Фасовка' : 'Фасування' }}
            @else
                {{ $sizeLocale === 'ru' ? 'Варианты' : 'Варіанти' }}
            @endif
        </p>

        <div style="display:flex;flex-wrap:wrap;gap:8px">
            @foreach ($sizeItems as $item)
                <a
                    href="{{ url($item->url_key) }}"
                    style="display:block;min-width:92px;padding:8px 14px;border:2px solid {{ $item->product_id == $product->id ? '#0a78a8' : '#d4d4d8' }};border-radius:10px;text-align:center;background:{{ $item->product_id == $product->id ? '#e3f3fa' : '#fff' }};color:#18181b"
                >
                    <span style="display:block;font-size:15px;font-weight:700">{{ $item->label }}</span>

                    @if ($item->price)
                        <span style="display:block;font-size:12px;color:#52525b">{{ core()->formatPrice($item->price) }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    </div>
@endif
