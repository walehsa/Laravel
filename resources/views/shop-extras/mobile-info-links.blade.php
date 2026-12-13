@php
    $mobileInfoLinks = [
        [route('shop.home.index'), __('catalog-menu.home')],
        [route('shop.home.contact_us'), __('catalog-menu.contacts')],
        [url('page/about-us'), __('catalog-menu.about')],
        [url('page/delivery-and-payment'), __('catalog-menu.delivery')],
        [url('page/return-policy'), __('catalog-menu.returns')],
        [route('shop.blog.index'), 'Блог'],
        [route('shop.tracking.index'), 'Відстеження посилки'],
        [route('shop.calculator.index'), 'Калькулятор'],
    ];
@endphp

<div style="border-top:1px solid #e4e4e7;padding:8px 0">
    @foreach ($mobileInfoLinks as [$href, $title])
        <a
            href="{{ $href }}"
            style="display:block;padding:12px 24px;font-size:15px;color:#27272a"
        >{{ $title }}</a>
    @endforeach

    <a
        href="tel:{{ config('aquabass.phone_link') }}"
        style="display:block;padding:12px 24px;font-size:15px;font-weight:600;color:#0a78a8"
    >{{ config('aquabass.phone') }}</a>
</div>
