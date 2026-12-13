<x-shop::layouts>
    <x-slot:title>
        Відстеження посилки Нової Пошти
    </x-slot>

    <div
        v-pre
        style="max-width:720px;margin:40px auto 60px;padding:0 16px"
    >
        <h1 style="font-size:28px;font-weight:600;color:#0c4a6e;margin-bottom:8px">Відстеження посилки</h1>

        <p style="color:#475569;margin-bottom:20px">Введіть номер експрес-накладної Нової Пошти (14 цифр). Номер ви отримуєте в повідомленні, коли замовлення відправлено.</p>

        <form
            id="np-track-form"
            style="display:flex;gap:10px;flex-wrap:wrap"
        >
            <input
                id="np-track-input"
                type="text"
                inputmode="numeric"
                maxlength="14"
                autocomplete="off"
                placeholder="20450000000000"
                value="{{ preg_replace('/\D+/', '', (string) request('ttn')) }}"
                style="flex:1 1 240px;padding:12px 14px;border:1px solid #cbd5e1;border-radius:8px;font-size:16px"
            >

            <button
                type="submit"
                style="padding:12px 24px;border-radius:8px;background:#0ea5e9;color:#fff;font-weight:600;border:0;cursor:pointer"
            >
                Дізнатись статус
            </button>
        </form>

        <div
            id="np-track-result"
            style="margin-top:24px;padding:16px;border:1px solid #e2e8f0;border-radius:8px;display:none;line-height:1.7"
        ></div>
    </div>

    @include('shop-extras.np-status')

    @push ('scripts')
        <script>
            (function () {
                function go() {
                    var box = document.getElementById('np-track-result');
                    var input = document.getElementById('np-track-input');

                    box.style.display = 'block';

                    window.npTrack(box, input.value.trim());
                }

                document.addEventListener('submit', function (e) {
                    if (e.target && e.target.id === 'np-track-form') {
                        e.preventDefault();

                        go();
                    }
                });

                setTimeout(function () {
                    var input = document.getElementById('np-track-input');

                    if (input && input.value.length === 14) {
                        go();
                    }
                }, 900);
            })();
        </script>
    @endpush
</x-shop::layouts>
