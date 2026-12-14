<button
    type="button"
    id="aqb-back-to-top"
    aria-label="{{ app()->getLocale() === 'ru' ? 'Наверх' : 'Нагору' }}"
    title="{{ app()->getLocale() === 'ru' ? 'Наверх' : 'Нагору' }}"
    style="position:fixed;right:20px;bottom:24px;z-index:60;width:46px;height:46px;border-radius:50%;border:0;background:#0c7aab;color:#fff;cursor:pointer;box-shadow:0 4px 14px rgba(0,0,0,.25);display:flex;align-items:center;justify-content:center;opacity:0;visibility:hidden;transition:opacity .25s,visibility .25s,transform .15s"
>
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5"/><path d="M5 12l7-7 7 7"/></svg>
</button>

<script>
    (function () {
        var button = document.getElementById('aqb-back-to-top');

        if (! button) {
            return;
        }

        function toggle() {
            var visible = window.pageYOffset > 400;

            button.style.opacity = visible ? '1' : '0';
            button.style.visibility = visible ? 'visible' : 'hidden';
        }

        window.addEventListener('scroll', toggle, { passive: true });

        button.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });

        toggle();
    })();
</script>
