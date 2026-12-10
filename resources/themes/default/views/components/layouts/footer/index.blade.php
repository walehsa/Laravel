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
        [route('shop.home.contact_us'), 'Контактна інформація'],
        [url('page/terms-of-use'), 'Угода користувача'],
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
                    style="width:170px;height:auto"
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
                <svg width="18" height="18" viewBox="0 0 24 24" fill="#555" aria-hidden="true"><path d="M6.6 10.8a15 15 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.6 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.250.2 2.450.6 3.600a1 1 0 0 1-.25 1l-2.250 2.200Z"/></svg>
                <a href="tel:{{ config('aquabass.phone_link') }}">{{ config('aquabass.phone') }}</a>
            </div>

            <p class="aqf-small" style="margin:6px 0 0 28px">
                <a href="mailto:{{ config('aquabass.email') }}?subject=Передзвоніть мені">Передзвонити вам?</a>
            </p>

            <div class="aqf-row" style="margin-top:14px">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="#555" aria-hidden="true"><path d="M3 5h18a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Zm9 7 8-5H4l8 5Zm0 2L4 9v8h16V9l-8 5Z"/></svg>
                <a href="mailto:{{ config('aquabass.email') }}">{{ config('aquabass.email') }}</a>
            </div>
        </div>

        <div>
            <h3>Адреса</h3>

            <div class="aqf-row">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="#555" aria-hidden="true"><path d="M12 2a7 7 0 0 0-7 7c0 5 7 13 7 13s7-8 7-13a7 7 0 0 0-7-7Zm0 9.500A2.500 2.500 0 1 1 12 6.500a2.500 2.500 0 0 1 0 5Z"/></svg>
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

        aqFooterStyle.textContent = `.aqf{margin-top:56px;background:#f8fafc;color:#222;font-size:14px}
    .aqf-grid{display:grid;grid-template-columns:1.3fr 1.3fr 1.1fr 1.4fr 1.4fr;gap:32px;padding:40px 60px}
    .aqf h3{margin:0 0 14px;font-size:15px;font-weight:700;color:#0a78a8}
    .aqf ul{margin:0;padding:0;list-style:none}
    .aqf li{padding:4px 0}
    .aqf a:hover{color:#0891b2}
    .aqf-note{margin:14px 0;font-size:13px;color:#444}
    .aqf-pay{display:flex;gap:8px}
    .aqf-pay span{padding:4px 12px;border:1px solid #cbd5e1;border-radius:4px;background:#fff;font-size:12px;font-weight:700;color:#334155}
    .aqf-row{display:flex;align-items:flex-start;gap:10px;padding:2px 0}
    .aqf-row svg{flex:none;margin-top:2px}
    .aqf-small{font-size:12px;color:#666}
    @media (max-width:1100px){.aqf-grid{grid-template-columns:1fr 1fr;padding:28px 16px}}`;

        document.head.appendChild(aqFooterStyle);
    </script>
@endPushOnce
