<?php

namespace App\Listeners;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Webkul\Admin\Validations\ProductCategoryUniqueSlug;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Product\Repositories\ProductAttributeValueRepository;
use Webkul\Product\Repositories\ProductRepository;

class ProductTranslations
{
    /**
     * Attribute codes that can be edited for a second language on the product form.
     */
    public const TRANSLATABLE_CODES = [
        'name',
        'url_key',
        'short_description',
        'description',
        'characteristics',
        'meta_title',
        'meta_description',
        'meta_keywords',
    ];

    /**
     * Attribute codes whose empty value must never overwrite a stored translation.
     */
    public const REQUIRED_CODES = [
        'name',
        'url_key',
        'short_description',
        'description',
    ];

    /**
     * Attribute codes that hold rich text and are sanitised before saving.
     */
    public const RICH_TEXT_CODES = [
        'short_description',
        'description',
    ];

    /**
     * Create a new listener instance.
     */
    public function __construct(
        protected ProductRepository $productRepository,
        protected AttributeRepository $attributeRepository,
        protected ProductAttributeValueRepository $productAttributeValueRepository
    ) {}

    /**
     * Save the translations of the other languages submitted together with the product form.
     */
    public function beforeUpdate(int|string $productId): void
    {
        $submitted = request()->input('translations');

        if (! is_array($submitted)) {
            return;
        }

        $product = $this->productRepository->find($productId);

        if (! $product) {
            return;
        }

        $localeCodes = core()->getAllLocales()->pluck('code')->all();

        foreach ($submitted as $localeCode => $values) {
            if (
                ! is_array($values)
                || ! in_array($localeCode, $localeCodes, true)
                || $localeCode === core()->getRequestedLocaleCode()
            ) {
                continue;
            }

            $this->saveLocale($product, $localeCode, $values);
        }
    }

    /**
     * Store the attribute values of one language for the product.
     */
    protected function saveLocale($product, string $localeCode, array $values): void
    {
        $values = $this->normalize($product, $localeCode, $values);

        if ($values === []) {
            return;
        }

        $this->validateUrlKey($product->id, $localeCode, $values);

        $attributes = $this->attributeRepository->findWhereIn('code', array_keys($values));

        $this->productAttributeValueRepository->saveValues(array_merge($values, [
            'locale' => $localeCode,
            'channel' => core()->getRequestedChannelCode(),
        ]), $product, $attributes);
    }

    /**
     * Keep only the allowed fields, trim them and drop empty required values.
     */
    protected function normalize($product, string $localeCode, array $values): array
    {
        $normalized = [];

        foreach (self::TRANSLATABLE_CODES as $code) {
            if (! array_key_exists($code, $values) || ! is_string($values[$code])) {
                continue;
            }

            $value = trim($values[$code]);

            if (in_array($code, self::RICH_TEXT_CODES, true) && $value !== '') {
                $value = clean_content($value);
            }

            if ($value === '' && in_array($code, self::REQUIRED_CODES, true)) {
                continue;
            }

            $normalized[$code] = $value;
        }

        if (
            ! empty($normalized['name'])
            && empty($normalized['url_key'])
            && ! $this->hasStoredValue($product, $localeCode, 'url_key')
        ) {
            $normalized['url_key'] = Str::slug($normalized['name'], '-', substr($localeCode, 0, 2));
        }

        return $normalized;
    }

    /**
     * Determine whether the product already has a value of the attribute in the language.
     */
    protected function hasStoredValue($product, string $localeCode, string $code): bool
    {
        return $product->attribute_values->contains(
            fn ($value) => $value->locale === $localeCode
                && $value->attribute?->code === $code
                && $value->text_value !== null
                && $value->text_value !== ''
        );
    }

    /**
     * Make sure the URL key of the language is free, reporting the error on the language field.
     */
    protected function validateUrlKey(int $productId, string $localeCode, array $values): void
    {
        if (empty($values['url_key'])) {
            return;
        }

        $validator = Validator::make(
            ['url_key' => $values['url_key']],
            ['url_key' => ['max:255', new ProductCategoryUniqueSlug('products', $productId)]]
        );

        if ($validator->fails()) {
            throw ValidationException::withMessages([
                "translations.{$localeCode}.url_key" => $validator->errors()->get('url_key'),
            ]);
        }
    }
}
