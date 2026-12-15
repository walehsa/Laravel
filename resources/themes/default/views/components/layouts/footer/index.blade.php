{!! view_render_event('bagisto.shop.layout.footer.before') !!}

@php
    $footerChannel = core()->getCurrentChannel();

    $footerCategories = app(\Webkul\Category\Repositories\CategoryRepository::class)
        ->getVisibleCategoryTree($footerChannel->root_category_id);

    $clientLinks = [
        [route('shop.customer.session.index'), 'Вхід до кабінету'],
        [url('page/about-us'), 'Про нас'],
        [url('page/delivery-and-payment'), 'Доставка та оплата'],
        [url('page/return-policy'), 'Обмін та повернення'],
        [route('shop.blog.index'), 'Блог'],
        [route('shop.tracking.index'), 'Відстеження посилки'],
        [route('shop.home.contact_us'), 'Контактна інформація'],
        [url('page/terms-of-use'), 'Угода користувача'],
        [url('page/privacy-policy'), 'Політика конфіденційності'],
    ];
@endphp



<footer class="aqf">
    <div class="aqf-grid">
        <div>
            <a href="{{ route('shop.home.index') }}">
                <img
                    src="{{ $footerChannel->logo_url ?? bagisto_asset('images/logo.svg') }}"
                    width="170"
                    height="43"
                    class="aqf-logo" style="width:150px;height:auto"
                    alt="{{ $footerChannel->logo_alt ?: config('app.name') }}"
                >
            </a>

            <p class="aqf-note">
                {{ $footerChannel->name }} — інтернет-магазин хімії та обладнання для басейнів © {{ date('Y') }}
            </p>

            <p class="aqf-note">Приймаємо до оплати</p>

            <div class="aqf-pay">
                <span>VISA</span>
                <span>Mastercard</span>
                <span>Накладений платіж</span>
            </div>
        </div>

        <div>
            <h3>Каталог</h3>

            <ul>
                @foreach ($footerCategories as $category)
                    <li><a href="{{ url($category->slug) }}">{{ $category->name }}</a></li>
                @endforeach
            </ul>
        </div>

        <div>
            <h3>Клієнтам</h3>

            <ul>
                @foreach ($clientLinks as [$href, $title])
                    <li><a href="{{ $href }}">{{ $title }}</a></li>
                @endforeach
            </ul>
        </div>

        <div>
            <h3>Контактна інформація</h3>

            <div class="aqf-row">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="#fff" aria-hidden="true"><path d="M6.6 10.8a15 15 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.6 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.250.2 2.450.6 3.600a1 1 0 0 1-.25 1l-2.250 2.200Z"/></svg>
                <a href="tel:{{ config('aquabass.phone_link') }}">{{ config('aquabass.phone') }}</a>
            </div>

            <p class="aqf-small" style="margin:6px 0 0 28px">
                <a href="mailto:{{ config('aquabass.email') }}?subject=Передзвоніть мені">Передзвонити вам?</a>
            </p>

            <div class="aqf-row" style="margin-top:14px">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="#fff" aria-hidden="true"><path d="M3 5h18a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Zm9 7 8-5H4l8 5Zm0 2L4 9v8h16V9l-8 5Z"/></svg>
                <a href="mailto:{{ config('aquabass.email') }}">{{ config('aquabass.email') }}</a>
            </div>
        </div>

        <div>
            <h3>Адреса</h3>

            <div class="aqf-row">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="#fff" aria-hidden="true"><path d="M12 2a7 7 0 0 0-7 7c0 5 7 13 7 13s7-8 7-13a7 7 0 0 0-7-7Zm0 9.500A2.500 2.500 0 1 1 12 6.500a2.500 2.500 0 0 1 0 5Z"/></svg>
                <span>{{ config('aquabass.address') }}</span>
            </div>

            <p class="aqf-small" style="margin:6px 0 0 28px">
                <a
                    href="https://www.google.com/maps/search/?api=1&query={{ urlencode(config('aquabass.address')) }}"
                    target="_blank"
                    rel="noopener"
                >Мапа проїзду</a>
            </p>
        </div>
    </div>
</footer>

{!! view_render_event('bagisto.shop.layout.footer.after') !!}

@pushOnce('scripts')
    <script type="module">
        const aqFooterStyle = document.createElement('style');

        aqFooterStyle.textContent = `
        .aqf{margin-top:48px;background:#0a78a8;color:#e6f4fa;font-size:14px}
        .aqf-grid{display:grid;grid-template-columns:1.4fr 1fr 1fr 1.2fr 1.3fr;gap:24px;max-width:1400px;margin:0 auto;padding:32px 60px 28px}
        .aqf h3{margin:0 0 10px;font-size:15px;font-weight:700;color:#fff}
        .aqf ul{margin:0;padding:0;list-style:none}
        .aqf li{padding:2px 0}
        .aqf a{color:#e6f4fa}
        .aqf a:hover{color:#fff;text-decoration:underline}
        .aqf-logo{filter:brightness(0) invert(1)}
        .aqf-note{margin:10px 0 6px;font-size:13px;color:#cfe9f5}
        .aqf-pay{display:flex;flex-wrap:wrap;gap:6px}
        .aqf-pay span{padding:3px 10px;border:1px solid rgba(255,255,255,.5);border-radius:4px;font-size:12px;font-weight:600;color:#fff}
        .aqf-row{display:flex;align-items:flex-start;gap:8px;padding:2px 0}
        .aqf-row svg{flex:none;margin-top:2px;fill:#fff}
        .aqf-small{font-size:12px;color:#cfe9f5}
        @media (max-width:1100px){.aqf-grid{grid-template-columns:1fr 1fr;padding:24px 16px}}
        @media (max-width:600px){.aqf-grid{grid-template-columns:1fr}}
    `;

        document.head.appendChild(aqFooterStyle);

        let aqBlogTries = 0;

        const aqBlogTimer = setInterval(() => {
            const box = document.querySelector('[data-aq-blog]');

            if (box || ++aqBlogTries > 40) {
                clearInterval(aqBlogTimer);
            }

            if (box) {
                fetch('{{ route('shop.blog.latest') }}', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then((r) => (r.ok ? r.text() : ''))
                    .then((html) => {
                        if (html) {
                            box.innerHTML = html;
                        }
                    });
            }
        }, 250);
    </script>
@endPushOnce
