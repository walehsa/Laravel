@pushOnce('scripts', 'np-status')
    <script>
        (function () {
            var endpoint = @json(route('shop.api.nova_poshta.track'));

            function esc(text) {
                var d = document.createElement('div');
                d.textContent = text;
                return d.innerHTML;
            }

            function paint(el, d) {
                var color = d.delivered ? '#15803d' : (d.returning ? '#b91c1c' : (d.code === 3 ? '#6b7280' : '#0369a1'));
                var html = '<span style="color:' + color + ';font-weight:600">' + esc(d.status) + '</span>';

                if (d.warehouse && ! d.delivered) {
                    html += '<br><span style="color:#6b7280">Відділення: ' + esc(d.warehouse) + '</span>';
                }

                if (d.expected && ! d.delivered) {
                    html += '<br><span style="color:#6b7280">Очікувана дата: ' + esc(d.expected) + '</span>';
                }

                if (d.received && d.delivered) {
                    html += '<br><span style="color:#6b7280">Отримано: ' + esc(d.received) + '</span>';
                }

                el.innerHTML = html;
            }

            window.npTrack = function (el, ttn) {
                if (! /^\d{14}$/.test(ttn)) {
                    el.innerHTML = '<span style="color:#b91c1c">Номер посилки має складатися з 14 цифр.</span>';

                    return;
                }

                el.innerHTML = '<span style="color:#6b7280">Дізнаємось статус…</span>';

                fetch(endpoint + '?ttn=' + encodeURIComponent(ttn), { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
                    .then(function (res) {
                        if (res.ok && res.body.data) {
                            paint(el, res.body.data);
                        } else {
                            el.innerHTML = '<span style="color:#b91c1c">' + esc(res.body.message || 'Не вдалося отримати статус.') + '</span>';
                        }
                    })
                    .catch(function () {
                        el.innerHTML = '<span style="color:#b91c1c">Не вдалося отримати статус. Спробуйте трохи пізніше.</span>';
                    });
            };

            function run() {
                document.querySelectorAll('[data-np-ttn]').forEach(function (el) {
                    if (el.dataset.npDone) {
                        return;
                    }

                    el.dataset.npDone = '1';

                    window.npTrack(el, (el.dataset.npTtn || '').trim());
                });
            }

            document.addEventListener('DOMContentLoaded', run);

            setTimeout(run, 800);
        })();
    </script>
@endPushOnce
