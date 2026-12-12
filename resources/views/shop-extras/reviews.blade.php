@php
    $db = \Illuminate\Support\Facades\DB::table('product_reviews')->where('status', 'approved');

    $own = (clone $db)->orderByDesc('created_at')->limit(12)->get(['name', 'rating', 'title', 'comment', 'created_at'])->map(fn ($r) => (object) [
        'name' => $r->name,
        'rating' => (int) $r->rating,
        'text' => $r->comment ?: $r->title,
        'date' => \Illuminate\Support\Carbon::parse($r->created_at)->format('d.m.Y'),
    ]);

    $imported = collect(json_decode(file_get_contents(resource_path('views/shop-extras/imported-reviews.json')), true) ?: [])->map(fn ($r) => (object) [
        'name' => $r['n'],
        'rating' => (int) $r['r'],
        'text' => $r['t'],
        'date' => $r['d'],
    ]);

    $reviews = $own->concat($imported);
    $total = $reviews->count();
    $average = $total ? round($reviews->avg('rating'), 1) : 0;
    $isRu = app()->getLocale() === 'ru';
@endphp

@if ($reviews->isNotEmpty())
    <section class="aq-reviews" style="max-width:1440px;margin:60px auto 0;padding:0 90px">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:20px">
            <div>
                <h2 style="font-size:28px;font-weight:600;color:#0c4a6e;margin:0">{{ $isRu ? 'Отзывы покупателей' : 'Відгуки покупців' }}</h2>
                <div style="margin-top:6px;color:#475569">
                    <strong style="font-size:20px;color:#0f172a">{{ number_format($average, 1) }}</strong>
                    <span style="color:#f5b301;letter-spacing:2px">{{ str_repeat('★', (int) round($average)) }}{{ str_repeat('☆', 5 - (int) round($average)) }}</span>
                    <span>({{ $total }})</span>
                </div>
            </div>
        </div>

        <div style="display:flex;gap:20px;overflow-x:auto;padding-bottom:12px">
            @foreach ($reviews as $review)
                <article style="flex:0 0 300px;border-left:1px solid #e2e8f0;padding:4px 16px">
                    <div style="display:flex;align-items:center;gap:10px">
                        <span style="width:36px;height:36px;border-radius:50%;background:#0ea5e9;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-weight:600">{{ mb_strtoupper(mb_substr($review->name, 0, 1)) }}</span>
                        <div>
                            <div style="font-weight:600;color:#0f172a">{{ $review->name }}</div>
                            <div style="font-size:12px;color:#94a3b8">{{ $review->date }}</div>
                        </div>
                    </div>
                    <div style="margin:8px 0;color:#f5b301;letter-spacing:2px">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</div>
                    <p style="color:#334155;font-size:14px;line-height:1.5">{{ \Illuminate\Support\Str::limit($review->text, 220) }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <style>
        @media (max-width: 1024px) { .aq-reviews { padding: 0 16px !important; } }
    </style>
@endif
