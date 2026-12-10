@php
    $translationChannel = core()->getRequestedChannel();

    $requestedLocaleCode = $translationChannel->resolveLocaleCode(core()->getRequestedLocaleCode());

    $otherLocales = $translationChannel->locales->where('code', '!=', $requestedLocaleCode);

    $localeLabels = [
        'ru' => 'Російська версія',
        'uk' => 'Українська версія',
    ];
@endphp

@foreach ($otherLocales as $locale)
    @php
        $code = $locale->code;

        $stored = $product->attribute_values
            ->where('locale', $code)
            ->filter(fn ($value) => $value->attribute)
            ->mapWithKeys(fn ($value) => [$value->attribute->code => $value->text_value]);

        $field = fn (string $attribute) => old("translations.{$code}.{$attribute}", $stored[$attribute] ?? '');
    @endphp

    <div class="box-shadow relative rounded-sm bg-white p-4 dark:bg-gray-900">
        <p class="mb-1 text-base font-semibold text-gray-800 dark:text-white" v-pre>
            {{ $localeLabels[$code] ?? $locale->name }}
        </p>

        <p class="mb-4 text-xs text-gray-600 dark:text-gray-300" v-pre>
            Поля цього блоку зберігаються разом із товаром. Порожні поля не змінюють уже збережений переклад.
        </p>

        <x-admin::form.control-group>
            <x-admin::form.control-group.label>
                Назва ({{ $locale->name }})
            </x-admin::form.control-group.label>

            <x-admin::form.control-group.control
                type="text"
                :id="'translations_' . $code . '_name'"
                :name="'translations[' . $code . '][name]'"
                :value="$field('name')"
                label="Назва"
            />

            <x-admin::form.control-group.error :control-name="'translations[' . $code . '][name]'" />
        </x-admin::form.control-group>

        <x-admin::form.control-group>
            <x-admin::form.control-group.label>
                URL-ключ ({{ $locale->name }})
            </x-admin::form.control-group.label>

            <x-admin::form.control-group.control
                type="text"
                :id="'translations_' . $code . '_url_key'"
                :name="'translations[' . $code . '][url_key]'"
                :value="$field('url_key')"
                label="URL-ключ"
            />

            <p class="mt-1 text-xs text-gray-600 dark:text-gray-300" v-pre>
                Якщо залишити порожнім для нового перекладу, ключ створиться з назви автоматично.
            </p>

            <x-admin::form.control-group.error :control-name="'translations[' . $code . '][url_key]'" />
        </x-admin::form.control-group>

        <x-admin::form.control-group>
            <x-admin::form.control-group.label>
                Короткий опис ({{ $locale->name }})
            </x-admin::form.control-group.label>

            <x-admin::form.control-group.control
                type="textarea"
                :id="'translations_' . $code . '_short_description'"
                :name="'translations[' . $code . '][short_description]'"
                :value="$field('short_description')"
                label="Короткий опис"
                :tinymce="true"
            />
        </x-admin::form.control-group>

        <x-admin::form.control-group>
            <x-admin::form.control-group.label>
                Опис ({{ $locale->name }})
            </x-admin::form.control-group.label>

            <x-admin::form.control-group.control
                type="textarea"
                :id="'translations_' . $code . '_description'"
                :name="'translations[' . $code . '][description]'"
                :value="$field('description')"
                label="Опис"
                :tinymce="true"
            />
        </x-admin::form.control-group>

        <x-admin::form.control-group>
            <x-admin::form.control-group.label>
                Характеристики ({{ $locale->name }})
            </x-admin::form.control-group.label>

            <x-admin::form.control-group.control
                type="textarea"
                :id="'translations_' . $code . '_characteristics'"
                :name="'translations[' . $code . '][characteristics]'"
                :value="$field('characteristics')"
                label="Характеристики"
                rows="6"
            />

            <p class="mt-1 text-xs text-gray-600 dark:text-gray-300" v-pre>
                Кожен рядок: Назва: значення
            </p>
        </x-admin::form.control-group>

        <x-admin::form.control-group>
            <x-admin::form.control-group.label>
                Мета-заголовок ({{ $locale->name }})
            </x-admin::form.control-group.label>

            <x-admin::form.control-group.control
                type="text"
                :id="'translations_' . $code . '_meta_title'"
                :name="'translations[' . $code . '][meta_title]'"
                :value="$field('meta_title')"
                label="Мета-заголовок"
            />
        </x-admin::form.control-group>

        <x-admin::form.control-group>
            <x-admin::form.control-group.label>
                Мета-опис ({{ $locale->name }})
            </x-admin::form.control-group.label>

            <x-admin::form.control-group.control
                type="textarea"
                :id="'translations_' . $code . '_meta_description'"
                :name="'translations[' . $code . '][meta_description]'"
                :value="$field('meta_description')"
                label="Мета-опис"
            />
        </x-admin::form.control-group>

        <x-admin::form.control-group class="last:mb-0!">
            <x-admin::form.control-group.label>
                Ключові слова ({{ $locale->name }})
            </x-admin::form.control-group.label>

            <x-admin::form.control-group.control
                type="textarea"
                :id="'translations_' . $code . '_meta_keywords'"
                :name="'translations[' . $code . '][meta_keywords]'"
                :value="$field('meta_keywords')"
                label="Ключові слова"
            />
        </x-admin::form.control-group>
    </div>
@endforeach
