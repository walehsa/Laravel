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
    @php
        $colors = ['#0b5394', '#00695c', '#6a1b9a', '#c2185b', '#ef6c00', '#2e7d32', '#455a64'];
        $stars = fn (int $n) => str_repeat('★', $n).str_repeat('☆', 5 - $n);
    @endphp

    <section class="aq-rv" id="aq-rv">
        <div class="aq-rv-head">
            <div>
                <h2><span class="aq-g"><b style="color:#4285f4">G</b><b style="color:#ea4335">o</b><b style="color:#fbbc05">o</b><b style="color:#4285f4">g</b><b style="color:#34a853">l</b><b style="color:#ea4335">e</b></span> {{ $isRu ? 'Отзывы' : 'Відгуки' }}</h2>
                <div class="aq-rv-avg">
                    <strong>{{ number_format($average, 1) }}</strong>
                    <span class="aq-rv-stars">{{ $stars((int) round($average)) }}</span>
                    <span class="aq-rv-cnt">({{ $total }})</span>
                </div>
            </div>
            <button type="button" class="aq-rv-all" data-all data-close="{{ $isRu ? 'СВЕРНУТЬ' : 'ЗГОРНУТИ' }}">{{ $isRu ? 'СМОТРЕТЬ ВСЕ' : 'ДИВИТИСЬ ВСІ' }} ({{ $total }})</button>
        </div>

        <div class="aq-rv-wrap">
            <button type="button" class="aq-rv-arrow aq-rv-prev" aria-label="Назад" data-prev>&#10094;</button>
            <div class="aq-rv-track" data-track>
                @foreach ($reviews as $i => $review)
                    <article class="aq-rv-card">
                        <div class="aq-rv-top">
                            <span class="aq-rv-ava" style="background:{{ $colors[$i % count($colors)] }}">{{ mb_strtoupper(mb_substr($review->name, 0, 1)) }}</span>
                            <div class="aq-rv-who">
                                <div class="aq-rv-name">{{ $review->name }}</div>
                                <div class="aq-rv-date">{{ $review->date }}</div>
                            </div>
                            <span class="aq-rv-stars">{{ $stars($review->rating) }}</span>
                        </div>
                        <p>{{ $review->text }}</p>
                    </article>
                @endforeach
            </div>
            <button type="button" class="aq-rv-arrow aq-rv-next" aria-label="Далі" data-next>&#10095;</button>
        </div>

        <div class="aq-rv-dots" data-dots></div>
    </section>

    @push ('styles')
    <style>
        .aq-rv{max-width:1440px;margin:60px auto 0;padding:0 90px}
        .aq-rv-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:20px}
        .aq-rv-head h2{font-size:26px;font-weight:700;margin:0;color:#111}
        .aq-rv-avg{margin-top:4px;display:flex;align-items:center;gap:8px;color:#111}
        .aq-rv-avg strong{font-size:18px}
        .aq-rv-stars{color:#f0c14b;letter-spacing:2px;white-space:nowrap}
        .aq-rv-cnt{color:#9ca3af;font-size:14px}
        .aq-rv-all{background:#e8eefc;color:#3b6fe0;font-weight:600;font-size:14px;padding:12px 22px;border-radius:6px;border:0;cursor:pointer}
        .aq-rv-wrap{position:relative;padding:0 40px}
        .aq-rv-track{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;scroll-behavior:smooth;scrollbar-width:none}
        .aq-rv-track::-webkit-scrollbar{display:none}
        .aq-rv-card{flex:0 0 25%;box-sizing:border-box;padding:4px 18px;border-left:1px solid #e5e7eb;scroll-snap-align:start;min-height:170px}
        .aq-rv-card:first-child{border-left:0}
        .aq-rv-top{display:flex;align-items:center;gap:10px}
        .aq-rv-ava{width:36px;height:36px;border-radius:50%;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-weight:600;flex:0 0 36px}
        .aq-rv-who{min-width:0;flex:1}
        .aq-rv-name{font-weight:700;color:#222;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .aq-rv-date{font-size:12px;color:#9ca3af;font-weight:600}
        .aq-rv-card p{margin:14px 0 0;color:#333;font-size:14px;line-height:1.5;display:-webkit-box;-webkit-line-clamp:5;-webkit-box-orient:vertical;overflow:hidden}
        .aq-rv-arrow{position:absolute;top:50%;transform:translateY(-50%);width:44px;height:44px;border-radius:50%;border:1px solid #e5e7eb;background:#fff;color:#111;cursor:pointer;box-shadow:0 1px 4px rgba(0,0,0,.08);z-index:2}
        .aq-rv-prev{left:-4px}.aq-rv-next{right:-4px}
        .aq-rv-arrow[disabled]{opacity:.35;cursor:default}
        .aq-rv-dots{display:flex;justify-content:center;gap:6px;margin-top:18px}
        .aq-rv-dots i{width:9px;height:9px;border-radius:50%;background:#cfcfcf;display:block;cursor:pointer}
        .aq-rv-dots i.on{background:#f26a00}
        .aq-rv.open .aq-rv-track{flex-wrap:wrap;overflow:visible}
        .aq-rv.open .aq-rv-card{border-left:0;border-bottom:1px solid #e5e7eb;padding:16px 18px}
        .aq-rv.open .aq-rv-card p{-webkit-line-clamp:unset;display:block}
        .aq-rv.open .aq-rv-arrow,.aq-rv.open .aq-rv-dots{display:none}
        @media (max-width:1024px){.aq-rv{padding:0 16px}.aq-rv-card{flex-basis:50%}.aq-rv-wrap{padding:0 24px}}
        @media (max-width:640px){.aq-rv-card{flex-basis:100%}.aq-rv-head{flex-direction:column}}
    </style>
    @endpush

    @push ('scripts')
    <script>
        (function () {
            function root() { return document.getElementById('aq-rv'); }
            function track() { return root() && root().querySelector('[data-track]'); }

            function draw() {
                var r = root(), tr = track();
                if (!r || !tr) { return; }
                var card = r.querySelector('.aq-rv-card');
                var per = Math.max(1, Math.round(tr.clientWidth / card.offsetWidth));
                var n = Math.ceil(r.querySelectorAll('.aq-rv-card').length / per);
                var c = Math.min(Math.round(tr.scrollLeft / tr.clientWidth), n - 1);
                var dots = r.querySelector('[data-dots]');
                dots.innerHTML = '';
                for (var i = 0; i < n; i++) {
                    var d = document.createElement('i');
                    d.className = i === c ? 'on' : '';
                    d.dataset.i = i;
                    dots.appendChild(d);
                }
                r.querySelector('[data-prev]').disabled = tr.scrollLeft < 5;
                r.querySelector('[data-next]').disabled = tr.scrollLeft + tr.clientWidth >= tr.scrollWidth - 5;
            }

            document.addEventListener('click', function (e) {
                var r = root(), tr = track();
                if (!r || !tr || !r.contains(e.target)) { return; }
                if (e.target.closest('[data-next]')) { tr.scrollBy({ left: tr.clientWidth }); }
                else if (e.target.closest('[data-prev]')) { tr.scrollBy({ left: -tr.clientWidth }); }
                else if (e.target.closest('[data-dots] i')) { tr.scrollTo({ left: e.target.dataset.i * tr.clientWidth }); }
                else if (e.target.closest('[data-all]')) {
                    var b = e.target.closest('[data-all]');
                    b.dataset.label = b.dataset.label || b.textContent;
                    r.classList.toggle('open');
                    b.textContent = r.classList.contains('open') ? b.dataset.close : b.dataset.label;
                }
            });

            document.addEventListener('scroll', function (e) {
                if (e.target === track()) { clearTimeout(window.__aqRv); window.__aqRv = setTimeout(draw, 80); }
            }, true);

            window.addEventListener('resize', draw);
            var tries = 0;
            (function wait() { if (root() && track()) { draw(); } else if (tries++ < 50) { setTimeout(wait, 200); } })();
        })();
    </script>
    @endpush
@endif