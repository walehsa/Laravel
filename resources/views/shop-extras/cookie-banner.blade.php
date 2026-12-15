@php
    $cookieRu = app()->getLocale() === 'ru';
@endphp

<div
    id="aqb-cookie-banner"
    role="dialog"
    aria-label="Cookie"
    style="display:none;position:fixed;left:16px;bottom:16px;z-index:70;max-width:440px;width:calc(100% - 32px);background:#fff;color:#1f2937;border:1px solid #e5e7eb;border-radius:12px;box-shadow:0 8px 28px rgba(0,0,0,.18);padding:16px 18px;font-size:14px;line-height:1.45"
>
    <p style="margin:0 0 12px">
        @if ($cookieRu)
            Мы используем файлы cookie, чтобы сайт и корзина работали, а также для статистики и рекламы. Подробнее в
            <a href="{{ url('page/privacy-policy') }}" style="color:#0c7aab;text-decoration:underline">Политике конфиденциальности</a>.
        @else
            Ми використовуємо файли cookie, щоб працювали сайт і кошик, а також для статистики та реклами. Докладніше в
            <a href="{{ url('page/privacy-policy') }}" style="color:#0c7aab;text-decoration:underline">Політиці конфіденційності</a>.
        @endif
    </p>

    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <button type="button" data-aqb-consent="all" style="flex:1;min-width:120px;padding:9px 14px;border:0;border-radius:999px;background:#0c7aab;color:#fff;font-weight:600;cursor:pointer">
            {{ $cookieRu ? 'Принять все' : 'Прийняти все' }}
        </button>

        <button type="button" data-aqb-consent="necessary" style="flex:1;min-width:120px;padding:9px 14px;border:1px solid #cbd5e1;border-radius:999px;background:#fff;color:#1f2937;font-weight:600;cursor:pointer">
            {{ $cookieRu ? 'Только необходимые' : 'Лише необхідні' }}
        </button>
    </div>
</div>

<script>
    (function () {
        var KEY = 'aqb_cookie_consent';
        var banner = document.getElementById('aqb-cookie-banner');

        if (! banner) {
            return;
        }

        function apply(choice) {
            window.aqbCookieConsent = choice;

            if (typeof window.gtag === 'function') {
                var state = choice === 'all' ? 'granted' : 'denied';

                window.gtag('consent', 'update', {
                    ad_storage: state,
                    ad_user_data: state,
                    ad_personalization: state,
                    analytics_storage: state
                });
            }

            document.dispatchEvent(new CustomEvent('aqb:consent', { detail: choice }));
        }

        var saved = null;

        try {
            saved = localStorage.getItem(KEY);
        } catch (e) {}

        if (saved === 'all' || saved === 'necessary') {
            apply(saved);

            return;
        }

        banner.style.display = 'block';

        banner.addEventListener('click', function (event) {
            var button = event.target.closest('[data-aqb-consent]');

            if (! button) {
                return;
            }

            var choice = button.getAttribute('data-aqb-consent');

            try {
                localStorage.setItem(KEY, choice);
            } catch (e) {}

            banner.style.display = 'none';

            apply(choice);
        });
    })();
</script>
