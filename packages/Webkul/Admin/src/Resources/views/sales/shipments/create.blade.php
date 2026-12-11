<!-- Shipment Vue Components -->
<v-create-shipment>
    <div
        class="transparent-button px-1 py-1.5 hover:bg-gray-200 dark:text-white dark:hover:bg-gray-800"
    >
        <span class="icon-ship text-2xl"></span>

        @lang('admin::app.sales.orders.view.ship')
    </div>
</v-create-shipment>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-create-shipment-template"
    >
        <div>
            <div
                class="transparent-button px-1 py-1.5 hover:bg-gray-200 dark:text-white dark:hover:bg-gray-800"
                @click="$refs.shipment.open()"
            >
                <span
                    class="icon-ship text-2xl"
                    role="button"
                    tabindex="0"
                >
                </span>

                @lang('admin::app.sales.orders.view.ship')
            </div>

            <!-- Shipment Create Drawer -->
            <x-admin::form
                method="POST"
                :action="route('admin.sales.shipments.store', $order->id)"
            >
                <x-admin::drawer ref="shipment">
                    <!-- Drawer Header -->
                    <x-slot:header>
                        <div class="grid gap-3 sm:h-8">
                            <div class="flex items-center justify-between">
                                <p class="text-xl font-medium dark:text-white">
                                    @lang('admin::app.sales.shipments.create.title')
                                </p>

                                @if (bouncer()->hasPermission('sales.shipments.create'))
                                    <button
                                        type="submit"
                                        class="primary-button ltr:mr-11 rtl:ml-11"
                                    >
                                        @lang('admin::app.sales.shipments.create.create-btn')
                                    </button>
                                @endif
                            </div>
                        </div>
                    </x-slot>

                    <!-- Drawer Content -->
                    <x-slot:content class="p-0!">
                        <div class="grid p-4 pt-2">
                            @if (
                                config('novaposhta.api_key')
                                && count(config('novaposhta.sender_points', []))
                            )
                                <!-- Nova Poshta Waybill -->
                                <div style="border:1px solid #bfdbfe;background:#eff6ff;border-radius:10px;padding:14px 16px;margin-bottom:16px">
                                    <p style="font-weight:600;margin:0 0 10px;color:#1e293b">Нова Пошта: створити ТТН</p>

                                    <div style="display:grid;gap:10px">
                                        <label style="display:grid;gap:4px;color:#334155;font-size:13px">
                                            Звідки відправляємо
                                            <select v-model="np.point" style="border:1px solid #cbd5e1;border-radius:6px;padding:8px;background:#fff;color:#0f172a">
                                                <option v-for="(point, index) in np.points" :value="index">@{{ point.label }}</option>
                                            </select>
                                        </label>

                                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                                            <label style="display:grid;gap:4px;color:#334155;font-size:13px">
                                                Вага, кг
                                                <input type="number" step="0.1" min="0.1" v-model="np.weight" style="border:1px solid #cbd5e1;border-radius:6px;padding:8px;background:#fff;color:#0f172a">
                                            </label>

                                            <label style="display:grid;gap:4px;color:#334155;font-size:13px">
                                                Доставку платить
                                                <select v-model="np.payer" style="border:1px solid #cbd5e1;border-radius:6px;padding:8px;background:#fff;color:#0f172a">
                                                    <option value="Recipient">Отримувач</option>
                                                    <option value="Sender">Відправник (я)</option>
                                                </select>
                                            </label>
                                        </div>

                                        <label style="display:flex;align-items:center;gap:8px;color:#334155;font-size:13px">
                                            <input type="checkbox" v-model="np.cod">
                                            Післяплата: Нова Пошта збере {{ core()->formatBasePrice($order->base_grand_total) }} з отримувача
                                        </label>

                                        <button
                                            type="button"
                                            class="secondary-button"
                                            :disabled="np.loading"
                                            @click="createWaybill"
                                        >
                                            @{{ np.loading ? 'Створюю ТТН...' : 'Створити ТТН' }}
                                        </button>

                                        <p v-if="np.message" :style="{ color: np.ok ? '#15803d' : '#b91c1c', fontSize: '13px', margin: 0 }">
                                            @{{ np.message }}
                                        </p>
                                    </div>
                                </div>
                            @endif

                            <div class="grid grid-cols-2 gap-x-5">
                                <!-- Carrier Name -->
                                <x-admin::form.control-group>
                                    <x-admin::form.control-group.label>
                                        @lang('admin::app.sales.shipments.create.carrier-name')
                                    </x-admin::form.control-group.label>

                                    <x-admin::form.control-group.control
                                        type="text"
                                        id="shipment[carrier_title]"
                                        name="shipment[carrier_title]"
                                        :label="trans('admin::app.sales.shipments.create.carrier-name')"
                                        :placeholder="trans('admin::app.sales.shipments.create.carrier-name')"
                                    />

                                    <x-admin::form.control-group.error control-name="carrier_name" />
                                </x-admin::form.control-group>

                                <!-- Tracking Number -->
                                <x-admin::form.control-group>
                                    <x-admin::form.control-group.label>
                                        @lang('admin::app.sales.shipments.create.tracking-number')
                                    </x-admin::form.control-group.label>

                                    <x-admin::form.control-group.control
                                        type="text"
                                        id="shipment[track_number]"
                                        name="shipment[track_number]"
                                        :label="trans('admin::app.sales.shipments.create.tracking-number')"
                                        :placeholder="trans('admin::app.sales.shipments.create.tracking-number')"
                                    />

                                    <x-admin::form.control-group.error control-name="shipment[track_number]" />
                                </x-admin::form.control-group>
                            </div>

                            <!-- Resource -->
                            <x-admin::form.control-group>
                                <x-admin::form.control-group.label class="required">
                                    @lang('admin::app.sales.shipments.create.source')
                                </x-admin::form.control-group.label>

                                <x-admin::form.control-group.control
                                    type="select"
                                    id="shipment[source]"
                                    name="shipment[source]"
                                    rules="required"
                                    v-model="source"
                                    :label="trans('admin::app.sales.shipments.create.source')"
                                    :placeholder="trans('admin::app.sales.shipments.create.source')"
                                    @change="onSourceChange"
                                >
                                    @foreach ($order->channel->inventory_sources as $inventorySource)
                                        <option 
                                            value="{{ $inventorySource->id }}"
                                            v-pre
                                        >
                                            {{ $inventorySource->name }}
                                        </option>
                                    @endforeach
                                </x-admin::form.control-group.control>

                                <x-admin::form.control-group.error control-name="shipment[source]" />
                            </x-admin::form.control-group>

                            <div class="grid">
                                <!-- Item Listing -->
                                @foreach ($order->items as $item)
                                    @if (
                                        $item->qty_to_ship > 0
                                        && $item->product
                                    )
                                        @php
                                            $canShipQty = app('\Webkul\RMA\Helpers\Helper')->getRemainingQtyAfterRMA($item->id);

                                            $product = $item->getTypeInstance()->getOrderedItem($item)->product;

                                            $isStockUnmanaged = $product
                                                && $product->getTypeInstance()->isInventoryManageable()
                                                && ! $product->manage_stock;
                                        @endphp

                                        <div class="flex justify-between gap-2.5 py-4">
                                            <div class="flex gap-2.5">
                                                @if ($item->product?->base_image_url)
                                                    <img
                                                        class="relative h-15 max-h-15 w-full max-w-15 rounded-sm"
                                                        src="{{ $item->product?->base_image_url }}"
                                                    >
                                                @else
                                                    <div class="relative h-15 max-h-15 w-full max-w-15 rounded-sm border border-dashed border-gray-300 dark:border-gray-800 dark:mix-blend-exclusion dark:invert">
                                                        <img src="{{ bagisto_asset('images/product-placeholders/front.svg') }}">

                                                        <p class="absolute bottom-1.5 w-full text-center text-[6px] font-semibold text-gray-400">
                                                            @lang('admin::app.sales.invoices.view.product-image')
                                                        </p>
                                                    </div>
                                                @endif

                                                <div class="grid place-content-start gap-1.5">
                                                    <!-- Item Name -->
                                                    <p 
                                                        class="text-base font-semibold text-gray-800 dark:text-white"
                                                        v-pre
                                                    >
                                                        {{ $item->name }}
                                                    </p>

                                                    <div class="flex flex-col place-items-start gap-1.5">
                                                        <p class="text-gray-600 dark:text-gray-300">
                                                            @lang('admin::app.sales.shipments.create.amount-per-unit', [
                                                                'amount' => core()->formatBasePrice($item->base_price),
                                                                'qty'    => $item->qty_ordered,
                                                            ])
                                                        </p>

                                                        <!--Additional Attributes -->
                                                        @if (isset($item->additional['attributes']))
                                                            @foreach ($item->additional['attributes'] as $attribute)
                                                                <p 
                                                                    class="text-gray-600 dark:text-gray-300"
                                                                    v-pre
                                                                >
                                                                    @if (
                                                                        ! isset($attribute['attribute_type'])
                                                                        || $attribute['attribute_type'] !== 'file'
                                                                    )
                                                                        {{ $attribute['attribute_name'] }} : {{ $attribute['option_label'] }}
                                                                    @else
                                                                        {{ $attribute['attribute_name'] }} :

                                                                        <a
                                                                            href="{{ Storage::url($attribute['option_label']) }}"
                                                                            class="text-blue-600 hover:underline"
                                                                            download="{{ File::basename($attribute['option_label']) }}"
                                                                        >
                                                                            {{ File::basename($attribute['option_label']) }}
                                                                        </a>
                                                                    @endif
                                                                </p>
                                                            @endforeach
                                                        @endif

                                                        <!-- Item SKU -->
                                                        <p class="text-gray-600 dark:text-gray-300">
                                                            @lang('admin::app.sales.shipments.create.sku', ['sku' => $item->sku])
                                                        </p>

                                                        <!--Item Status -->
                                                        <p class="text-gray-600 dark:text-gray-300">
                                                            {{ $item->qty_ordered ? trans('admin::app.sales.shipments.create.item-ordered', ['qty_ordered' => $item->qty_ordered]) : '' }}

                                                            {{ $item->qty_invoiced ? trans('admin::app.sales.shipments.create.item-invoice', ['qty_invoiced' => $item->qty_invoiced]) : '' }}

                                                            {{ $item->qty_shipped ? trans('admin::app.sales.shipments.create.item-shipped', ['qty_shipped' => $item->qty_shipped]) : '' }}

                                                            {{ $item->qty_refunded ? trans('admin::app.sales.shipments.create.item-refunded', ['qty_refunded' => $item->qty_refunded]) : '' }}

                                                            {{ $item->qty_canceled ? trans('admin::app.sales.shipments.create.item-canceled', ['qty_canceled' => $item->qty_canceled]) : '' }}
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Stock Not Managed -->
                                        @if ($isStockUnmanaged)
                                            <div class="mb-2.5 flex items-start gap-2.5 rounded-md border border-blue-200 bg-blue-50 p-3 dark:border-gray-800 dark:bg-blue-950">
                                                <i class="icon-information shrink-0 rounded-full bg-blue-200 text-2xl text-blue-600 dark:text-blue-600!"></i>

                                                <div class="grid gap-0.5">
                                                    <p class="text-sm font-semibold text-blue-700 dark:text-blue-300">
                                                        @lang('admin::app.sales.shipments.create.stock-not-managed')
                                                    </p>

                                                    <p class="text-xs text-gray-600 dark:text-gray-300">
                                                        @lang('admin::app.sales.shipments.create.stock-not-managed-info')
                                                    </p>
                                                </div>
                                            </div>
                                        @endif

                                        <!-- Information -->
                                        @foreach ($order->channel->inventory_sources as $inventorySource)
                                            <div class="grid grid-cols-2 gap-2.5 border-b border-slate-300 py-2.5 dark:border-gray-800">
                                                <div class="grid gap-1">
                                                    <!--Inventory Source -->
                                                    <p
                                                        class="text-base font-semibold text-gray-800 dark:text-white"
                                                        v-pre
                                                    >
                                                        {{ $inventorySource->name }}
                                                    </p>

                                                    <!-- Available Quantity -->
                                                    <p class="text-gray-600 dark:text-gray-300">
                                                        @lang('admin::app.sales.shipments.create.qty-available') :

                                                        @php
                                                            $sourceQty = $product?->type == 'bundle' ? $item->qty_ordered : $product?->inventory_source_qty($inventorySource->id);

                                                            $canShipFromSource = $sourceQty || $isStockUnmanaged;
                                                        @endphp

                                                        @if ($isStockUnmanaged)
                                                            <span class="font-medium text-blue-600 dark:text-blue-400">
                                                                @lang('admin::app.sales.shipments.create.not-tracked')
                                                            </span>
                                                        @else
                                                            {{ $sourceQty }}
                                                        @endif
                                                    </p>
                                                </div>

                                                <div class="grid ltr:text-right rtl:text-left">
                                                    @php
                                                        $inputName = "shipment[items][$item->id][$inventorySource->id]";
                                                    @endphp

                                                    <!-- Quantity To Ship -->
                                                    <x-admin::form.control-group class="mb-0!">
                                                        <x-admin::form.control-group.label class="required block!">
                                                            @lang('admin::app.sales.shipments.create.qty-to-ship')
                                                        </x-admin::form.control-group.label>

                                                        <x-admin::form.control-group.control
                                                            type="text"
                                                            class="w-25!"
                                                            :id="$inputName"
                                                            :name="$inputName"
                                                            :rules="'required|numeric|min_value:0|max_value:' . $canShipQty['qty']"
                                                            :value="$canShipQty['qty']"
                                                            :label="trans('admin::app.sales.shipments.create.qty-to-ship')"
                                                            data-original-quantity="{{ $canShipQty['qty'] }}"
                                                            ::disabled="'{{ ! $canShipFromSource }}' || source != '{{ $inventorySource->id }}'"
                                                            :ref="$inputName"
                                                        />

                                                        <x-admin::form.control-group.error :control-name="$inputName" />
                                                    </x-admin::form.control-group>
                                                </div>

                                                @if ($canShipQty['message'])
                                                    <p class="mt-1 text-xs italic text-green-600">{{ $canShipQty['message'] }}</p>
                                                @endif
                                            </div>
                                        @endforeach
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </x-slot>
                </x-admin::drawer>
            </x-admin::form>
        </div>
    </script>

    <script type="module">
    app.component('v-create-shipment', {
        template: '#v-create-shipment-template',

        data() {
            return {
                source: "",

                np: {
                    points: @json(config('novaposhta.sender_points', [])),
                    point: 0,
                    weight: '1',
                    payer: 'Recipient',
                    cod: @json($order->payment?->method === 'cashondelivery'),
                    loading: false,
                    message: '',
                    ok: false,
                },
            };
        },

        methods: {
            setNpField(id, value) {
                const input = document.getElementById(id);

                if (! input) {
                    return;
                }

                input.value = value;

                input.dispatchEvent(new Event('input', { bubbles: true }));
            },

            createWaybill() {
                this.np.loading = true;

                this.np.message = '';

                this.$axios.post("{{ route('admin.sales.novaposhta.waybill.store', $order->id) }}", {
                        point: this.np.point,
                        weight: this.np.weight,
                        payer: this.np.payer,
                        cod: this.np.cod ? 1 : 0,
                    })
                    .then(response => {
                        this.np.ok = true;

                        this.np.message = 'ТТН створено: ' + response.data.number + '. Номер підставлено в поле нижче, натисніть «Створити відправлення».';

                        this.setNpField('shipment[carrier_title]', 'Нова Пошта');

                        this.setNpField('shipment[track_number]', response.data.number);
                    })
                    .catch(error => {
                        this.np.ok = false;

                        this.np.message = error.response?.data?.message ?? 'Не вдалося створити ТТН.';
                    })
                    .finally(() => {
                        this.np.loading = false;
                    });
            },

            onSourceChange() {
                this.setOriginalQuantityToAllShipmentInputElements();
            },

            getAllShipmentInputElements() {
                let allRefs = this.$refs;

                let allInputElements = [];

                Object.keys(allRefs).forEach((key) => {
                    if (key.startsWith('shipment')) {
                        allInputElements.push(allRefs[key]);
                    }
                });

                return allInputElements;
            },

            setOriginalQuantityToAllShipmentInputElements() {
                this.getAllShipmentInputElements().forEach((element) => {
                    let data = Object.assign({}, element.dataset);

                    element.value = data.originalQuantity;
                });
            }
        },
    });
    </script>
@endPushOnce
