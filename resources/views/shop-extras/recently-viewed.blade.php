<v-recently-viewed></v-recently-viewed>

@pushOnce('scripts')
    <script type="text/x-template" id="v-recently-viewed-template">
        <section v-if="products.length" style="max-width:1440px;margin:60px auto 0;padding:0 90px" class="aq-recent">
            <h2 style="font-size:28px;font-weight:600;color:#0c4a6e;margin-bottom:20px">
                @{{ title }}
            </h2>

            <div style="display:flex;gap:24px;overflow-x:auto;overflow-y:hidden;align-items:flex-start;padding-bottom:12px">
                <div v-for="product in products" :key="product.id" style="flex:0 0 240px;max-width:240px">
                    <v-product-card :product="product" mode="grid"></v-product-card>
                </div>
            </div>
        </section>
    </script>

    <script type="module">
        app.component('v-recently-viewed', {
            template: '#v-recently-viewed-template',

            data() {
                return {
                    products: [],
                    title: @json(app()->getLocale() === 'ru' ? 'Вы недавно просматривали' : 'Ви нещодавно переглядали'),
                };
            },

            mounted() {
                try {
                    this.products = JSON.parse(localStorage.getItem('aq_recent') || '[]').slice(0, 12);
                } catch (e) {
                    this.products = [];
                }
            },
        });
    </script>
@endPushOnce

<style>
    @media (max-width: 1024px) { .aq-recent { padding: 0 16px !important; } }
</style>
