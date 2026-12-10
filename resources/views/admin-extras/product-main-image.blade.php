@php
    $mainImage = $product->images->sortBy('position')->first();
@endphp

<div
    id="aq-main-image"
    class="box-shadow relative rounded-sm bg-white p-4 dark:bg-gray-900"
>
    <p class="text-base font-semibold text-gray-800 dark:text-white">Головна картинка</p>

    <p class="mb-3 text-xs font-medium text-gray-500 dark:text-gray-300">
        Це фото показується в каталозі, у пошуку та в Google. Головне — завжди перше у списку «Зображення» нижче. Щоб змінити, перетягніть потрібне фото на перше місце й натисніть «Зберегти товар».
    </p>

    <div style="display:flex;align-items:center;gap:16px">
        <div style="width:160px;height:160px;border:2px solid #0a78a8;border-radius:8px;background:#fff;display:flex;align-items:center;justify-content:center;overflow:hidden">
            <img
                id="aq-main-image-preview"
                src="{{ $mainImage?->url }}"
                alt=""
                style="max-width:100%;max-height:100%;object-fit:contain;{{ $mainImage ? '' : 'display:none' }}"
            >

            <span
                id="aq-main-image-empty"
                style="font-size:13px;color:#777;text-align:center;padding:8px;{{ $mainImage ? 'display:none' : '' }}"
            >Головного фото ще немає</span>
        </div>

        <p style="font-size:13px;color:#444;max-width:420px">
            Найкраще підходить квадратне фото 1280×1280 на білому тлі, з самим товаром без написів і рамок.
        </p>
    </div>
</div>

<script>
    (() => {
        if (window.aqMainImageWatcher) {
            return;
        }

        window.aqMainImageWatcher = true;

        let observer = null;
        let timer = null;

        const mark = () => {
            observer.disconnect();
            const items = [...document.querySelectorAll('.group.relative.grid')]
                .filter((item) => item.querySelector(':scope > img'));

            document.querySelectorAll('.aq-main-badge').forEach((badge) => badge.remove());

            const preview = document.getElementById('aq-main-image-preview');
            const empty = document.getElementById('aq-main-image-empty');

            if (! items.length) {
                if (preview) { preview.style.display = 'none'; }
                if (empty) { empty.style.display = ''; }

                observe();

                return;
            }

            const badge = document.createElement('span');

            badge.className = 'aq-main-badge';
            badge.textContent = 'ГОЛОВНА';
            badge.style.cssText = 'position:absolute;top:4px;left:4px;z-index:2;padding:2px 6px;border-radius:4px;background:#0a78a8;color:#fff;font-size:11px;font-weight:700;pointer-events:none';
            items[0].appendChild(badge);
            items[0].style.outline = '3px solid #0a78a8';

            items.slice(1).forEach((item) => { item.style.outline = ''; });

            const src = items[0].querySelector(':scope > img').getAttribute('src');

            if (preview && src) {
                preview.src = src;
                preview.style.display = '';
            }

            if (empty) { empty.style.display = 'none'; }

            observe();
        };

        const observe = () => observer.observe(document.body, { childList: true, subtree: true });

        observer = new MutationObserver(() => {
            clearTimeout(timer);
            timer = setTimeout(mark, 300);
        });

        mark();
    })();
</script>
