{!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.before') !!}

@php
    $infoLinks = [
        [route('shop.home.index'), __('catalog-menu.home')],
        [route('shop.search.index', ['sort' => 'created_at-desc', 'limit' => 12]), __('catalog-menu.catalog')],
        [route('shop.home.contact_us'), __('catalog-menu.contacts')],
        [url('page/about-us'), __('catalog-menu.about')],
        [url('page/delivery-and-payment'), __('catalog-menu.delivery')],
        [url('page/return-policy'), __('catalog-menu.returns')],
        [route('shop.blog.index'), 'Блог'],
        [route('shop.tracking.index'), 'Відстеження посилки'],
    ];
@endphp

<nav class="aq-info" aria-label="{{ __('catalog-menu.info') }}">
    @foreach ($infoLinks as [$href, $title])
        <a
            href="{{ $href }}"
            @class(['is-active' => url()->current() === $href])
        >{{ $title }}</a>
    @endforeach
</nav>

<div class="aq-head flex w-full justify-between px-15 max-1180:px-8">
    <!--
        This section will provide categories for the first, second, and third levels. If
        additional levels are required, users can customize them according to their needs.
    -->
    <!-- Left Nagivation Section -->
    <div class="flex items-center gap-x-10 max-1180:gap-x-5">
        {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.logo.before') !!}

        <a
            href="{{ route('shop.home.index') }}"
            aria-label="@lang('shop::app.components.layouts.header.desktop.bottom.bagisto')"
        >
            <img
                src="{{ core()->getCurrentChannel()->logo_url ?? bagisto_asset('images/logo.svg') }}"
                width="131"
                height="29"
                alt="{{ core()->getCurrentChannel()->logo_alt ?: config('app.name') }}"
            >
        </a>

        {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.logo.after') !!}

    </div>

    <!-- Right Nagivation Section -->
    <div class="aq-right flex items-center gap-x-9 max-[1100px]:gap-x-6 max-lg:gap-x-8">

        {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.search_bar.before') !!}

        <!-- Search Bar Container -->
        <div class="relative w-full">
            <form
                action="{{ route('shop.search.index') }}"
                class="flex max-w-111.25 items-center"
                role="search"
                toolname="search_products"
                tooldescription="{{ trans('shop::app.components.layouts.webmcp.search-products') }}"
                toolautosubmit
            >
                <label
                    for="organic-search"
                    class="sr-only"
                >
                    @lang('shop::app.components.layouts.header.desktop.bottom.search')
                </label>

                <button
                    type="submit"
                    class="icon-search absolute top-2.5 z-10 flex cursor-pointer items-center text-xl transition-all hover:opacity-70 ltr:left-3 rtl:right-3"
                    aria-label="@lang('shop::app.components.layouts.header.desktop.bottom.submit')"
                >
                </button>

                @php
                    $maxQueryLength = ((int) core()->getConfigData('search_engines.elastic.settings.max_query_length')) ?: 1000;

                    $minQueryLength = (int) core()->getConfigData('search_engines.elastic.settings.min_query_length');

                    $minQueryLength = $minQueryLength > 0 && $minQueryLength <= $maxQueryLength ? $minQueryLength : 0;
                @endphp

                <input
                    type="text"
                    id="organic-search"
                    name="query"
                    value="{{ request('query') }}"
                    toolparamdescription="{{ trans('shop::app.components.layouts.webmcp.search-products-query') }}"
                    class="block w-full py-3 text-xs font-medium text-gray-900 transition-all border border-transparent rounded-lg bg-zinc-100 px-11 hover:border-gray-400 focus:border-gray-400"
                    minlength="{{ $minQueryLength }}"
                    maxlength="{{ $maxQueryLength }}"
                    placeholder="@lang('shop::app.components.layouts.header.desktop.bottom.search-text')"
                    aria-label="@lang('shop::app.components.layouts.header.desktop.bottom.search-text')"
                    aria-required="true"
                    pattern="[^\\]+"
                    required
                >

                <button
                    type="submit"
                    class="hidden"
                    aria-label="@lang('shop::app.components.layouts.header.desktop.bottom.submit')"
                >
                </button>

                @if (core()->getConfigData('catalog.products.settings.image_search'))
                    @include('shop::search.images.index')
                @endif
            </form>
        </div>

        {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.search_bar.after') !!}

        <div class="aq-contact">
            <a
                href="tel:{{ config('aquabass.phone_link') }}"
                class="aq-phone"
            >{{ config('aquabass.phone') }}</a>

            <a
                href="mailto:{{ config('aquabass.email') }}?subject=Передзвоніть мені"
                class="aq-callback"
            >Передзвонити вам?</a>
        </div>

        <div class="aq-hours">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="#444" aria-hidden="true"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm1 11h-5v-2h3V6h2v7Z"/></svg>

            <div>
                <strong>Графік роботи:</strong>

                <table>
                    <tr><th>Будні:</th><td>{{ config('aquabass.hours.weekdays') }}</td></tr>
                    <tr><th>Сб:</th><td>{{ config('aquabass.hours.saturday') }}</td></tr>
                    <tr><th>Нд:</th><td>{{ config('aquabass.hours.sunday') }}</td></tr>
                </table>
            </div>
        </div>

        <!-- Right Navigation Links -->
        <div class="mt-1.5 flex gap-x-8 max-[1100px]:gap-x-6 max-lg:gap-x-8">

            {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.compare.before') !!}

            <!-- Compare -->
            @if(core()->getConfigData('catalog.products.settings.compare_option'))
                <a
                    href="{{ route('shop.compare.index') }}"
                    aria-label="@lang('shop::app.components.layouts.header.desktop.bottom.compare')"
                >
                    <span
                        class="inline-block text-2xl cursor-pointer icon-compare"
                        role="presentation"
                    ></span>
                </a>
            @endif

            {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.compare.after') !!}

            {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.mini_cart.before') !!}

            <!-- Mini cart -->
            @if(core()->getConfigData('sales.checkout.shopping_cart.cart_page'))
                @include('shop::checkout.cart.mini-cart')
            @endif

            {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.mini_cart.after') !!}

            {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.profile.before') !!}

            <!-- user profile -->
            <x-shop::dropdown position="bottom-{{ core()->getCurrentLocale()->direction === 'ltr' ? 'right' : 'left' }}">
                <x-slot:toggle>
                    <button
                        type="button"
                        class="inline-block text-2xl cursor-pointer icon-users"
                        aria-label="@lang('shop::app.components.layouts.header.desktop.bottom.profile')"
                    ></button>
                </x-slot>

                <!-- Guest Dropdown -->
                @guest('customer')
                    <x-slot:content>
                        <div class="grid gap-2.5">
                            <p class="text-xl font-dmserif">
                                @lang('shop::app.components.layouts.header.desktop.bottom.welcome-guest')
                            </p>

                            <p class="text-sm">
                                @lang('shop::app.components.layouts.header.desktop.bottom.dropdown-text')
                            </p>
                        </div>

                        <p class="w-full mt-3 border border-zinc-200"></p>

                        {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.customers_action.before') !!}

                        <div class="flex gap-4 mt-6">
                            {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.sign_in_button.before') !!}

                            <a
                                href="{{ route('shop.customer.session.create') }}"
                                class="block m-0 mx-auto text-base text-center primary-button w-max rounded-2xl px-7 max-md:rounded-lg ltr:ml-0 rtl:mr-0"
                            >
                                @lang('shop::app.components.layouts.header.desktop.bottom.sign-in')
                            </a>

                            <a
                                href="{{ route('shop.customers.register.index') }}"
                                class="block m-0 mx-auto text-base text-center border-2 secondary-button w-max rounded-2xl px-7 max-md:rounded-lg max-md:py-3 ltr:ml-0 rtl:mr-0"
                            >
                                @lang('shop::app.components.layouts.header.desktop.bottom.sign-up')
                            </a>

                            {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.sign_up_button.after') !!}
                        </div>

                        @if (core()->getConfigData('sales.eu_withdrawal.general.enabled', core()->getCurrentChannelCode()))
                            <a
                                href="{{ route('shop.eu_withdrawal.guest.lookup') }}"
                                class="mt-4 inline-flex items-center gap-1.5 text-xs font-medium text-navyBlue hover:underline"
                            >
                                @lang('shop::app.eu-withdrawal.guest-dropdown.link')
                            </a>
                        @endif

                        {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.customers_action.after') !!}
                    </x-slot>
                @endguest

                <!-- Customers Dropdown -->
                @auth('customer')
                    <x-slot:content class="p-0!">
                        <div class="grid gap-2.5 p-5 pb-0">
                            <p
                                class="truncate text-xl font-dmserif [contain:inline-size]"
                                v-pre
                            >
                                @lang('shop::app.components.layouts.header.desktop.bottom.welcome')’
                                {{ auth()->guard('customer')->user()->first_name }}
                            </p>

                            <p class="text-sm">
                                @lang('shop::app.components.layouts.header.desktop.bottom.dropdown-text')
                            </p>
                        </div>

                        <p class="w-full mt-3 border border-zinc-200"></p>

                        <div class="mt-2.5 grid gap-1 pb-2.5">
                            {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.profile_dropdown.links.before') !!}

                            <a
                                class="px-5 py-2 text-base cursor-pointer hover:bg-gray-100"
                                href="{{ route('shop.customers.account.profile.index') }}"
                            >
                                @lang('shop::app.components.layouts.header.desktop.bottom.profile')
                            </a>

                            <a
                                class="px-5 py-2 text-base cursor-pointer hover:bg-gray-100"
                                href="{{ route('shop.customers.account.orders.index') }}"
                            >
                                @lang('shop::app.components.layouts.header.desktop.bottom.orders')
                            </a>

                            @if (core()->getConfigData('customer.settings.wishlist.wishlist_option'))
                                <a
                                    class="px-5 py-2 text-base cursor-pointer hover:bg-gray-100"
                                    href="{{ route('shop.customers.account.wishlist.index') }}"
                                >
                                    @lang('shop::app.components.layouts.header.desktop.bottom.wishlist')
                                </a>
                            @endif

                            <!--Customers logout-->
                            @auth('customer')
                                <x-shop::form
                                    method="DELETE"
                                    action="{{ route('shop.customer.session.destroy') }}"
                                    id="customerLogout"
                                />

                                <a
                                    class="px-5 py-2 text-base cursor-pointer hover:bg-gray-100"
                                    href="{{ route('shop.customer.session.destroy') }}"
                                    onclick="event.preventDefault(); document.getElementById('customerLogout').submit();"
                                >
                                    @lang('shop::app.components.layouts.header.desktop.bottom.logout')
                                </a>
                            @endauth

                            {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.profile_dropdown.links.after') !!}
                        </div>
                    </x-slot>
                @endauth
            </x-shop::dropdown>

            {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.profile.after') !!}
        </div>
    </div>
</div>

<div class="aq-navbar">
    {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.category.before') !!}

    <v-catalog-menu>
        <span class="aq-catalog-btn aq-catalog-btn--loading">
            <span class="icon-hamburger"></span>
            {{ __('catalog-menu.button') }}
        </span>
    </v-catalog-menu>

    {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.category.after') !!}
</div>



@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-catalog-menu-template"
    >
        <div class="aq-nav-inner">
            <button
                type="button"
                class="aq-catalog-btn"
                @click="open = true"
            >
                <span class="icon-hamburger"></span>
                {{ __('catalog-menu.button') }}
            </button>

            <a
                class="aq-nav-link"
                v-for="category in categories"
                :key="category.id"
                :href="category.url"
            >@{{ category.name }}</a>

            <a
                class="aq-nav-link"
                href="{{ route('shop.calculator.index') }}"
            >{{ app()->getLocale() === 'ru' ? 'Калькулятор' : 'Калькулятор' }}</a>

            <template v-if="open">
                <div
                    class="aq-catalog-overlay"
                    @click="close"
                ></div>

                <nav
                    class="aq-catalog-panel"
                    aria-label="{{ __('catalog-menu.button') }}"
                >
                  <div
                    class="aq-slide"
                    :class="dir"
                    :key="path.length + ':' + (current ? current.id : 0)"
                  >
                    <div
                        class="aq-catalog-head"
                        v-if="current"
                    >
                        <button
                            type="button"
                            class="aq-catalog-back"
                            aria-label="{{ __('catalog-menu.back') }}"
                            @click="back"
                        >&larr;</button>

                        <a :href="current.url">@{{ current.name }}</a>

                        <button
                            type="button"
                            class="aq-catalog-close"
                            aria-label="{{ __('catalog-menu.close') }}"
                            @click="close"
                        >&times;</button>
                    </div>

                    <div
                        class="aq-catalog-head"
                        v-else
                    >
                        <span>{{ __('catalog-menu.button') }}</span>

                        <button
                            type="button"
                            class="aq-catalog-close"
                            aria-label="{{ __('catalog-menu.close') }}"
                            @click="close"
                        >&times;</button>
                    </div>

                    <template v-for="item in items">
                        <button
                            type="button"
                            class="aq-catalog-item"
                            v-if="item.children && item.children.length"
                            @click="go(item)"
                        >
                            <span>@{{ item.name }}</span>
                            <span class="aq-catalog-arrow">&rsaquo;</span>
                        </button>

                        <a
                            class="aq-catalog-item"
                            :href="item.url"
                            v-else
                        >
                            <span>@{{ item.name }}</span>
                        </a>
                    </template>
                  </div>
                </nav>
            </template>
        </div>
    </script>

    <script type="module">
        const aqStyle = document.createElement('style');

        aqStyle.textContent = `.aq-info{display:flex;flex-wrap:wrap;gap:4px;padding:10px 60px 0}.aq-info a{padding:8px 14px;border-radius:8px;font-size:15px;color:#222}.aq-info a:hover,.aq-info a.is-active{background:#e3f3fa;color:#0a78a8}.aq-navbar{position:relative}.aq-head{align-items:center;padding-top:14px;padding-bottom:14px;gap:24px}
        .aq-right{flex:1;justify-content:flex-end;gap:32px}
        .aq-right > .relative{flex:1;max-width:460px}
        .aq-contact{display:grid;gap:4px;text-align:left;white-space:nowrap}
        .aq-phone{font-size:18px;font-weight:600;color:#222}
        .aq-callback{font-size:12px;color:#666}
        .aq-callback:hover{color:#0891b2}
        .aq-hours{display:flex;gap:8px;align-items:flex-start;font-size:13px;color:#333;white-space:nowrap}
        .aq-hours table{margin-top:4px}
        .aq-hours th{padding-right:14px;text-align:left;font-weight:700}
        .aq-navbar{display:flex;align-items:center;gap:6px;flex:0 0 100%;width:100%;box-sizing:border-box;padding:0 60px;background:#0a78a8}
        .aq-nav-inner{display:flex;align-items:stretch;flex-wrap:wrap;gap:4px}
        .aq-nav-link{display:flex;align-items:center;padding:14px 18px;color:#fff;font-size:15px;font-weight:700;line-height:1.2}
        .aq-nav-link:hover{background:rgba(255,255,255,.15)}
        @media (max-width:1300px){.aq-navbar{padding:0 20px}.aq-info{padding:8px 20px 0}.aq-catalog-panel{left:20px}.aq-nav-link{padding:14px 9px;font-size:14px}.aq-nav-inner .aq-catalog-btn{padding:12px 18px;font-size:16px;margin-right:6px}}
        .aq-nav-inner .aq-catalog-btn{margin:8px 14px 8px 0}
        .aq-catalog-btn{display:inline-flex;align-items:center;gap:12px;padding:14px 26px;border:0;border-radius:8px;background:#fff;color:#0a78a8;font-size:18px;font-weight:700;cursor:pointer;line-height:1}
        .aq-catalog-btn:hover{background:#e3f3fa}
        .aq-catalog-btn .icon-hamburger{font-size:26px}
        .aq-catalog-overlay{position:fixed;inset:0;z-index:999;background:transparent}
        .aq-catalog-panel{position:absolute;top:100%;left:60px;z-index:1000;width:300px;max-width:90vw;max-height:70vh;overflow-y:auto;border-radius:0 0 8px 8px;background:#fff;box-shadow:0 8px 20px rgba(0,0,0,.22)}
        .aq-catalog-head{position:sticky;top:0;display:flex;align-items:center;gap:12px;padding:18px 20px;border-bottom:1px solid #eee;background:#fff;font-weight:700;font-size:16px;color:#333}
        .aq-catalog-head a{color:#333}
        .aq-catalog-head a:hover{color:#ff6a00}
        .aq-catalog-back,.aq-catalog-close{border:0;background:none;cursor:pointer;font-size:22px;line-height:1;color:#333;padding:0}
        .aq-catalog-close{margin-left:auto}
        .aq-catalog-item{display:flex;align-items:center;justify-content:space-between;gap:10px;width:100%;padding:13px 20px;border:0;background:none;text-align:left;font-size:16px;color:#444;cursor:pointer}
        .aq-catalog-item:hover{background:#f6f6f6;color:#ff6a00}
        .aq-catalog-arrow{flex:none;color:#888}
        .aq-catalog-panel{overflow-x:hidden}
        .aq-slide.aq-in-right{animation:aq-slide-right .28s ease-out}
        .aq-slide.aq-in-left{animation:aq-slide-left .28s ease-out}
        @keyframes aq-slide-right{from{transform:translateX(100%);opacity:.4}to{transform:translateX(0);opacity:1}}
        @keyframes aq-slide-left{from{transform:translateX(-100%);opacity:.4}to{transform:translateX(0);opacity:1}}
        img[class*="after:pb-"]{display:block;width:100%;height:auto;aspect-ratio:1/1;object-fit:contain;background:#fff}`;

        document.head.appendChild(aqStyle);
    </script>

    <script type="module">
        app.component('v-catalog-menu', {
            template: '#v-catalog-menu-template',

            data() {
                return {
                    open: false,
                    categories: [],
                    path: [],
                    dir: '',
                };
            },

            computed: {
                /**
                 * The category whose children are shown, or null on the top level.
                 */
                current() {
                    return this.path.length ? this.path[this.path.length - 1] : null;
                },

                /**
                 * The categories listed in the panel right now.
                 */
                items() {
                    return this.current ? this.current.children : this.categories;
                },

                /**
                 * The key the category tree is kept under in the browser, one per channel and locale.
                 */
                storageKey() {
                    return 'categories:{{ core()->getCurrentChannelCode() }}:{{ app()->getLocale() }}';
                },
            },

            mounted() {
                try {
                    const stored = localStorage.getItem(this.storageKey);

                    if (stored) {
                        this.categories = JSON.parse(stored);
                    }
                } catch (e) {}

                this.load();

                document.addEventListener('keydown', this.onKey);
            },

            beforeUnmount() {
                document.removeEventListener('keydown', this.onKey);
            },

            watch: {
                open(value) {
                    if (value) {
                        this.path = [];
                        this.dir = '';
                    }
                },
            },

            methods: {
                /**
                 * Fetch the current category tree and keep it in the browser.
                 */
                load() {
                    this.$axios.get("{{ route('shop.api.categories.tree') }}")
                        .then(response => {
                            this.categories = response.data.data;

                            localStorage.setItem(this.storageKey, JSON.stringify(this.categories));
                        })
                        .catch(() => {});
                },

                /**
                 * Go up one level, or close the panel from the top level.
                 */
                back() {
                    this.dir = 'aq-in-left';
                    this.path.pop();
                },

                /**
                 * Open a subcategory, sliding it in from the right.
                 */
                go(item) {
                    this.dir = 'aq-in-right';
                    this.path.push(item);
                },

                /**
                 * Close the panel.
                 */
                close() {
                    this.open = false;
                },

                /**
                 * Close the panel on Escape.
                 */
                onKey(event) {
                    if (event.key === 'Escape') {
                        this.close();
                    }
                },
            },
        });
    </script>
@endPushOnce

{!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.after') !!}
