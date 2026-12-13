<!-- SEO Meta Content -->
@push('meta')
    <meta name="title" content="{{ $page->meta_title }}" />

    <meta name="description" content="{{ $page->meta_description }}" />

    <meta name="keywords" content="{{ $page->meta_keywords }}" />
@endPush

<!-- Page Layout -->
<x-shop::layouts>
    <!-- Page Title -->
    <x-slot:title>
        {{ $page->meta_title }}
    </x-slot>

    @if ((core()->getConfigData('general.general.breadcrumbs.shop')))
        <div class="container px-15 max-lg:px-8">
            <x-shop::breadcrumbs name="cms-page" :entity="$page" />
        </div>
    @endif

    <!-- Page Content -->
    <div class="rich-text container mt-8 px-15 max-lg:px-8">
        {!! $page->html_content !!}
    </div>
</x-shop::layouts>