<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Перехід на оплату</title>
</head>
<body style="font-family:sans-serif;text-align:center;padding-top:80px;color:#0c4a6e">
    <p>Переходимо на сторінку безпечної оплати WayForPay…</p>

    <form action="{{ $url }}" id="wayforpay_checkout" method="POST" accept-charset="utf-8">
        @foreach ($fields as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach

        <noscript>
            <input type="submit" value="Перейти до оплати">
        </noscript>
    </form>

    <script>
        document.getElementById('wayforpay_checkout').submit();
    </script>
</body>
</html>
