@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-checkout-address-form-template"
    >
        <div class="mt-2 max-md:mt-3">
            <x-shop::form.control-group class="hidden">
                <x-shop::form.control-group.control
                    type="text"
                    ::name="controlName + '.id'"
                    ::value="address.id"
                />
            </x-shop::form.control-group>

            <!-- Company Name -->
            <x-shop::form.control-group>
                <x-shop::form.control-group.label ::for="controlName + '_company_name'">
                    @lang('shop::app.checkout.onepage.address.company-name')
                </x-shop::form.control-group.label>

                <x-shop::form.control-group.control
                    type="text"
                    ::name="controlName + '.company_name'"
                    ::value="address.company_name"
                    :placeholder="trans('shop::app.checkout.onepage.address.company-name')"
                    ::id="controlName + '_company_name'"
                />
            </x-shop::form.control-group>

            {!! view_render_event('bagisto.shop.checkout.onepage.address.form.company_name.after') !!}

            <!-- First Name -->
            <div class="grid grid-cols-2 gap-x-5 max-md:grid-cols-1">
                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="required mt-0!" ::for="controlName + '_first_name'">
                        @lang('shop::app.checkout.onepage.address.first-name')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="text"
                        ::name="controlName + '.first_name'"
                        ::value="address.first_name"
                        rules="required"
                        :label="trans('shop::app.checkout.onepage.address.first-name')"
                        :placeholder="trans('shop::app.checkout.onepage.address.first-name')"
                        ::id="controlName + '_first_name'"
                    />

                    <x-shop::form.control-group.error ::name="controlName + '.first_name'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.first_name.after') !!}

                <!-- Last Name -->
                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="required mt-0!" ::for="controlName + '_last_name'">
                        @lang('shop::app.checkout.onepage.address.last-name')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="text"
                        ::name="controlName + '.last_name'"
                        ::value="address.last_name"
                        rules="required"
                        :label="trans('shop::app.checkout.onepage.address.last-name')"
                        :placeholder="trans('shop::app.checkout.onepage.address.last-name')"
                        ::id="controlName + '_last_name'"
                    />

                    <x-shop::form.control-group.error ::name="controlName + '.last_name'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.last_name.after') !!}
            </div>

            <!-- Email -->
            <x-shop::form.control-group>
                <x-shop::form.control-group.label class="required mt-0!" ::for="controlName + '_email'">
                    @lang('shop::app.checkout.onepage.address.email')
                </x-shop::form.control-group.label>

                <x-shop::form.control-group.control
                    type="email"
                    ::name="controlName + '.email'"
                    ::value="address.email"
                    rules="required|email"
                    :label="trans('shop::app.checkout.onepage.address.email')"
                    placeholder="email@example.com"
                    ::id="controlName + '_email'"
                />

                <x-shop::form.control-group.error ::name="controlName + '.email'" />
            </x-shop::form.control-group>

            {!! view_render_event('bagisto.shop.checkout.onepage.address.form.email.after') !!}

            <!-- Vat ID -->
            <template v-if="controlName=='billing'">
                <x-shop::form.control-group>
                    <x-shop::form.control-group.label ::for="controlName + '_vat_id'">
                        @lang('shop::app.checkout.onepage.address.vat-id')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="text"
                        ::name="controlName + '.vat_id'"
                        ::value="address.vat_id"
                        :label="trans('shop::app.checkout.onepage.address.vat-id')"
                        :placeholder="trans('shop::app.checkout.onepage.address.vat-id')"
                        ::id="controlName + '_vat_id'"
                    />

                    <x-shop::form.control-group.error ::name="controlName + '.vat_id'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.vat_id.after') !!}
            </template>

            <!-- Delivery kind -->
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:16px 0 12px">
                <label
                    :style="'cursor:pointer;border:2px solid ' + (mode === 'np' ? '#0ea5e9' : '#d4d4d8') + ';background:' + (mode === 'np' ? '#eff6ff' : '#fff') + ';border-radius:12px;padding:12px 14px;display:flex;gap:8px;align-items:center'"
                >
                    <input type="radio" value="np" v-model="mode" @change="onModeChange">

                    <span style="font-weight:600">Нова Пошта<br><span style="font-weight:400;font-size:12px;color:#52525b">відділення або поштомат</span></span>
                </label>

                <label
                    :style="'cursor:pointer;border:2px solid ' + (mode === 'address' ? '#0ea5e9' : '#d4d4d8') + ';background:' + (mode === 'address' ? '#eff6ff' : '#fff') + ';border-radius:12px;padding:12px 14px;display:flex;gap:8px;align-items:center'"
                >
                    <input type="radio" value="address" v-model="mode" @change="onModeChange">

                    <span style="font-weight:600">Адресна доставка<br><span style="font-weight:400;font-size:12px;color:#52525b">вулиця, область, місто</span></span>
                </label>
            </div>

            <!-- Nova Poshta picker -->
            <div v-show="mode === 'np'" style="border:1px solid #bfdbfe;background:#eff6ff;border-radius:12px;padding:14px 16px;margin:0 0 16px">
                <p style="font-weight:600;margin:0 0 4px">Нова Пошта: оберіть відділення</p>

                <p style="font-size:13px;color:#52525b;margin:0 0 10px">
                    Почніть вводити місто, потім оберіть відділення або поштомат: поля адреси заповняться самі.
                </p>

                <div style="position:relative">
                    <input
                        type="text"
                        v-model="np.cityQuery"
                        placeholder="Місто, наприклад Львів"
                        autocomplete="off"
                        style="width:100%;border:1px solid #d4d4d8;border-radius:8px;padding:10px 12px;background:#fff"
                        @input="onCityInput"
                        @focus="np.showCities = np.cities.length > 0"
                        @blur="hideCities"
                    >

                    <ul
                        v-if="np.showCities && np.cities.length"
                        style="position:absolute;z-index:30;left:0;right:0;top:100%;margin:2px 0 0;padding:4px 0;list-style:none;background:#fff;border:1px solid #d4d4d8;border-radius:8px;max-height:240px;overflow:auto;box-shadow:0 6px 18px rgba(0,0,0,.12)"
                    >
                        <li
                            v-for="city in np.cities"
                            style="padding:8px 12px;cursor:pointer"
                            @mousedown.prevent="pickCity(city)"
                        >
                            @{{ city.full_name }}
                        </li>
                    </ul>
                </div>

                <div
                    v-if="np.city"
                    style="position:relative;margin-top:8px"
                >
                    <input
                        type="text"
                        v-model="np.warehouseQuery"
                        placeholder="Номер відділення або вулиця"
                        autocomplete="off"
                        style="width:100%;border:1px solid #d4d4d8;border-radius:8px;padding:10px 12px;background:#fff"
                        @input="onWarehouseInput"
                        @focus="openWarehouses"
                        @blur="hideWarehouses"
                    >

                    <ul
                        v-if="np.showWarehouses"
                        style="position:absolute;z-index:30;left:0;right:0;top:100%;margin:2px 0 0;padding:4px 0;list-style:none;background:#fff;border:1px solid #d4d4d8;border-radius:8px;max-height:260px;overflow:auto;box-shadow:0 6px 18px rgba(0,0,0,.12)"
                    >
                        <li
                            v-if="np.loading"
                            style="padding:8px 12px;color:#71717a"
                        >
                            Завантаження...
                        </li>

                        <li
                            v-else-if="! np.warehouses.length"
                            style="padding:8px 12px;color:#71717a"
                        >
                            Нічого не знайдено
                        </li>

                        <li
                            v-for="warehouse in np.warehouses"
                            style="padding:8px 12px;cursor:pointer"
                            @mousedown.prevent="pickWarehouse(warehouse)"
                        >
                            @{{ warehouse.name }}
                        </li>
                    </ul>
                </div>

                <x-shop::form.control-group.error class="mt-2" ::name="controlName + '.address.[0]'" />
            </div>

            <div v-show="mode === 'address'">
            @php
                $streetLines = \Webkul\Customer\Facades\AddressSettings::streetLines();

                $firstLineTitle = $streetLines > 1
                    ? trans('shop::app.checkout.onepage.address.street-address-line', ['line' => 1])
                    : trans('shop::app.checkout.onepage.address.street-address');
            @endphp

            <!-- Street, house, apartment -->
            <div>
                <div style="display:grid;grid-template-columns:1fr;gap:10px">
                    <div>
                        <label class="required" style="display:block;margin-bottom:6px;font-size:16px;color:#52525b">Вулиця</label>

                        <input
                            type="text"
                            v-model="addr.street"
                            placeholder="Вулиця"
                            autocomplete="street-address"
                            style="width:100%;border:1px solid #d4d4d8;border-radius:8px;padding:10px 12px;background:#fff"
                            @input="composeAddress"
                        >
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                        <div>
                            <label class="required" style="display:block;margin-bottom:6px;font-size:16px;color:#52525b">Будинок</label>

                            <input
                                type="text"
                                v-model="addr.house"
                                placeholder="Номер будинку"
                                style="width:100%;border:1px solid #d4d4d8;border-radius:8px;padding:10px 12px;background:#fff"
                                @input="composeAddress"
                            >
                        </div>

                        <div>
                            <label style="display:block;margin-bottom:6px;font-size:16px;color:#52525b">Квартира <span style="font-size:12px;color:#71717a">(не обов'язково)</span></label>

                            <input
                                type="text"
                                v-model="addr.apartment"
                                placeholder="Номер квартири"
                                style="width:100%;border:1px solid #d4d4d8;border-radius:8px;padding:10px 12px;background:#fff"
                                @input="composeAddress"
                            >
                        </div>
                    </div>
                </div>

                <p
                    v-if="mode === 'address' && ! composedAddress()"
                    style="font-size:13px;color:#71717a;margin:6px 0 12px"
                >
                    Вкажіть вулицю та номер будинку.
                </p>

                <x-shop::form.control-group.error class="mb-2" ::name="controlName + '.address.[0]'" />
            </div>

            <div v-show="false">
            <!-- Street Address -->
            <x-shop::form.control-group>
                <x-shop::form.control-group.label class="required mt-0!" ::for="controlName + '_address_0'">
                    @lang('shop::app.checkout.onepage.address.street-address')
                </x-shop::form.control-group.label>

                <x-shop::form.control-group.control
                    type="text"
                    ::name="controlName + '.address.[0]'"
                    ::value="address.address[0]"
                    rules="required|address"
                    :label="$firstLineTitle"
                    :placeholder="$firstLineTitle"
                    ::id="controlName + '_address_0'"
                />

                <x-shop::form.control-group.error
                    class="mb-2"
                    ::name="controlName + '.address.[0]'"
                />

                @for ($i = 1; $i < $streetLines; $i++)
                    <x-shop::form.control-group.control
                        type="text"
                        ::name="controlName + '.address.[{{ $i }}]'"
                        ::value="address.address[{{ $i }}]"
                        rules="address"
                        :label="trans('shop::app.checkout.onepage.address.street-address-line', ['line' => $i + 1])"
                        :placeholder="trans('shop::app.checkout.onepage.address.street-address-line', ['line' => $i + 1])"
                        ::id="controlName + '_address_{{ $i }}'"
                    />

                    <x-shop::form.control-group.error
                        class="mb-2"
                        ::name="controlName + '.address.[{{ $i }}]'"
                    />
                @endfor
            </x-shop::form.control-group>

            </div>

            {!! view_render_event('bagisto.shop.checkout.onepage.address.form.address.after') !!}

            <div class="grid grid-cols-2 gap-x-5 max-md:grid-cols-1">
                <!-- Country -->
                <x-shop::form.control-group class="mb-4!" ::for="controlName + '_country'">
                    <x-shop::form.control-group.label class="{{ \Webkul\Customer\Facades\AddressSettings::isCountryRequired() ? 'required' : '' }} mt-0!">
                        @lang('shop::app.checkout.onepage.address.country')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="select"
                        ::name="controlName + '.country'"
                        ::value="address.country"
                        v-model="selectedCountry"
                        rules="{{ \Webkul\Customer\Facades\AddressSettings::isCountryRequired() ? 'required' : '' }}"
                        :label="trans('shop::app.checkout.onepage.address.country')"
                        :placeholder="trans('shop::app.checkout.onepage.address.country')"
                        ::id="controlName + '_country'"
                        @change="selectedState = ''"
                    >
                        <option value="">
                            @lang('shop::app.checkout.onepage.address.select-country')
                        </option>

                        <option
                            v-for="country in countries"
                            :value="country.code"
                        >
                            @{{ country.name }}
                        </option>
                    </x-shop::form.control-group.control>

                    <x-shop::form.control-group.error ::name="controlName + '.country'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.country.after') !!}

                <!-- State -->
                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="{{ \Webkul\Customer\Facades\AddressSettings::isStateRequired() ? 'required' : '' }} mt-0!" ::for="controlName + '_state'">
                        @lang('shop::app.checkout.onepage.address.state')
                    </x-shop::form.control-group.label>

                    <template v-if="states">
                        <template v-if="haveStates">
                            <x-shop::form.control-group.control
                                type="select"
                                ::name="controlName + '.state'"
                                rules="{{ \Webkul\Customer\Facades\AddressSettings::isStateRequired() ? 'required' : '' }}"
                                ::value="address.state"
                                v-model="selectedState"
                                :label="trans('shop::app.checkout.onepage.address.state')"
                                :placeholder="trans('shop::app.checkout.onepage.address.state')"
                                ::id="controlName + '_state'"
                            >
                                <option value="">
                                    @lang('shop::app.checkout.onepage.address.select-state')
                                </option>

                                <option
                                    v-for='(state, index) in states[selectedCountry]'
                                    :value="state.code"
                                >
                                    @{{ state.default_name }}
                                </option>
                            </x-shop::form.control-group.control>
                        </template>

                        <template v-else>
                            <x-shop::form.control-group.control
                                type="text"
                                ::name="controlName + '.state'"
                                ::value="address.state"
                                v-model="selectedState"
                                rules="{{ \Webkul\Customer\Facades\AddressSettings::isStateRequired() ? 'required' : '' }}"
                                :label="trans('shop::app.checkout.onepage.address.state')"
                                :placeholder="trans('shop::app.checkout.onepage.address.state')"
                                ::id="controlName + '_state'"
                            />
                        </template>
                    </template>

                    <x-shop::form.control-group.error ::name="controlName + '.state'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.state.after') !!}
            </div>

            <div class="grid grid-cols-2 gap-x-5 max-md:grid-cols-1">
                <!-- City -->
                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="required mt-0!" ::for="controlName + '_city'">
                        @lang('shop::app.checkout.onepage.address.city')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="text"
                        ::name="controlName + '.city'"
                        ::value="address.city"
                        rules="required"
                        :label="trans('shop::app.checkout.onepage.address.city')"
                        :placeholder="trans('shop::app.checkout.onepage.address.city')"
                        ::id="controlName + '_city'"
                    />

                    <x-shop::form.control-group.error ::name="controlName + '.city'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.city.after') !!}

                <!-- Postcode -->
                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="{{ \Webkul\Customer\Facades\AddressSettings::isPostCodeRequired() ? 'required' : '' }} mt-0!" ::for="controlName + '_postcode'">
                        @lang('shop::app.checkout.onepage.address.postcode')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="text"
                        ::name="controlName + '.postcode'"
                        ::value="address.postcode"
                        rules="{{ \Webkul\Customer\Facades\AddressSettings::isPostCodeRequired() ? 'required' : '' }}|postcode"
                        :label="trans('shop::app.checkout.onepage.address.postcode')"
                        :placeholder="trans('shop::app.checkout.onepage.address.postcode')"
                        ::id="controlName + '_postcode'"
                    />

                    <x-shop::form.control-group.error ::name="controlName + '.postcode'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.postcode.after') !!}
            </div>
            </div>

            <!-- Phone Number -->
            <x-shop::form.control-group>
                <x-shop::form.control-group.label class="required mt-0!" ::for="controlName + '_phone'">
                    @lang('shop::app.checkout.onepage.address.phone')
                </x-shop::form.control-group.label>

                <x-shop::form.control-group.control
                    type="text"
                    ::name="controlName + '.phone'"
                    ::value="address.phone"
                    rules="required|phone"
                    :label="trans('shop::app.checkout.onepage.address.phone')"
                    :placeholder="trans('shop::app.checkout.onepage.address.phone')"
                    ::id="controlName + '_phone'"
                />

                <x-shop::form.control-group.error ::name="controlName + '.phone'" />
            </x-shop::form.control-group>

            {!! view_render_event('bagisto.shop.checkout.onepage.address.form.phone.after') !!}
        </div>
    </script>

    <script type="module">
        app.component('v-checkout-address-form', {
            template: '#v-checkout-address-form-template',

            props: {
                controlName: {
                    type: String,
                    required: true,
                },

                address: {
                    type: Object,

                    default: () => ({
                        id: 0,
                        company_name: '',
                        first_name: '',
                        last_name: '',
                        email: '',
                        address: [],
                        country: '',
                        state: '',
                        city: '',
                        postcode: '',
                        phone: '',
                    }),
                },
            },

            data() {
                return {
                    selectedCountry: this.address.country,

                    selectedState: this.address.state,

                    addr: { street: this.address.address?.[0] && ! /^(Відділення|Поштомат)\s+\d+/.test(this.address.address[0]) ? this.address.address[0] : '', house: '', apartment: '' },

                    mode: this.address.address?.[0] && ! /^(Відділення|Поштомат)\s+\d+/.test(this.address.address[0]) ? 'address' : 'np',

                    countries: [],

                    states: null,

                    np: {
                        cityQuery: '',
                        cities: [],
                        city: null,
                        showCities: false,
                        warehouseQuery: '',
                        warehouses: [],
                        showWarehouses: false,
                        loading: false,
                        cityTimer: null,
                        warehouseTimer: null,
                    },
                }
            },

            computed: {
                haveStates() {
                    return !! this.states[this.selectedCountry]?.length;
                },
            },

            mounted() {
                this.getCountries();

                this.getStates();
            },

            methods: {
                getCountries() {
                    this.$axios.get("{{ route('shop.api.customers.addresses.allowed_countries') }}")
                        .then(response => {
                            this.countries = response.data.data;
                        })
                        .catch(() => {});
                },

                getStates() {
                    this.$axios.get("{{ route('shop.api.customers.addresses.allowed_states') }}")
                        .then(response => {
                            this.states = response.data.data;
                        })
                        .catch(() => {});
                },

                setField(key, value) {
                    const input = document.getElementById(this.controlName + '_' + key);

                    if (! input) {
                        return;
                    }

                    input.value = value;

                    input.dispatchEvent(new Event('input', { bubbles: true }));

                    input.dispatchEvent(new Event('change', { bubbles: true }));
                },

                composedAddress() {
                    const street = this.addr.street.trim();

                    const house = this.addr.house.trim();

                    if (! street || ! house) {
                        return '';
                    }

                    const apartment = this.addr.apartment.trim();

                    return (street + ', буд. ' + house + (apartment ? ', кв. ' + apartment : '')).substring(0, 120);
                },

                composeAddress() {
                    this.setField('address_0', this.composedAddress());
                },

                onModeChange() {
                    this.addr = { street: '', house: '', apartment: '' };

                    this.np.cityQuery = '';

                    this.np.cities = [];

                    this.np.city = null;

                    this.np.warehouseQuery = '';

                    this.np.warehouses = [];

                    ['address_0', 'city', 'postcode'].forEach(key => this.setField(key, ''));
                },

                onCityInput() {
                    this.np.city = null;

                    this.np.warehouses = [];

                    this.np.warehouseQuery = '';

                    clearTimeout(this.np.cityTimer);

                    if (this.np.cityQuery.trim().length < 2) {
                        this.np.cities = [];

                        this.np.showCities = false;

                        return;
                    }

                    this.np.cityTimer = setTimeout(() => {
                        this.$axios.get("{{ route('shop.api.nova_poshta.cities') }}", { params: { q: this.np.cityQuery.trim() } })
                            .then(response => {
                                this.np.cities = response.data.data;

                                this.np.showCities = true;
                            })
                            .catch(() => {});
                    }, 300);
                },

                hideCities() {
                    setTimeout(() => this.np.showCities = false, 150);
                },

                pickCity(city) {
                    this.np.city = city;

                    this.np.cityQuery = city.full_name;

                    this.np.showCities = false;

                    this.np.warehouseQuery = '';

                    this.setField('city', city.name);

                    if (document.getElementById(this.controlName + '_address_0')?.value) {
                        this.setField('address_0', '');
                    }

                    if (this.countries.some(country => country.code === 'UA')) {
                        this.selectedCountry = 'UA';
                    }

                    if (city.region) {
                        this.$nextTick(() => {
                            if (! this.haveStates) {
                                this.selectedState = city.region + ' обл.';
                            }
                        });
                    }

                    this.loadWarehouses();
                },

                onWarehouseInput() {
                    clearTimeout(this.np.warehouseTimer);

                    this.np.warehouseTimer = setTimeout(() => this.loadWarehouses(), 300);
                },

                openWarehouses() {
                    this.np.showWarehouses = true;

                    if (! this.np.warehouses.length) {
                        this.loadWarehouses();
                    }
                },

                hideWarehouses() {
                    setTimeout(() => this.np.showWarehouses = false, 150);
                },

                loadWarehouses() {
                    if (! this.np.city) {
                        return;
                    }

                    this.np.loading = true;

                    this.np.showWarehouses = true;

                    this.$axios.get("{{ route('shop.api.nova_poshta.warehouses') }}", { params: { city: this.np.city.ref, q: this.np.warehouseQuery.trim() } })
                        .then(response => {
                            this.np.warehouses = response.data.data;
                        })
                        .catch(() => {
                            this.np.warehouses = [];
                        })
                        .finally(() => {
                            this.np.loading = false;
                        });
                },

                pickWarehouse(warehouse) {
                    const parts = warehouse.name.match(/^(Відділення|Поштомат)[^№]*№\s*(\d+)[^:]*:\s*(.+)$/);

                    const short = parts ? parts[1] + ' ' + parts[2] + ', ' + parts[3] : warehouse.name;

                    const address = short
                        .replace(/№\s*/g, '')
                        .replace(/\s*:\s*/g, ', ')
                        .replace(/[^a-zA-Z0-9\s.\/*',()\-Ѐ-ӿ]/g, '')
                        .replace(/\s+/g, ' ')
                        .trim()
                        .substring(0, 60)
                        .trim();

                    this.np.warehouseQuery = warehouse.name;

                    this.np.showWarehouses = false;

                    this.setField('address_0', address);

                    if (warehouse.postcode) {
                        this.setField('postcode', warehouse.postcode);
                    }
                },
            }
        });
    </script>
@endPushOnce
