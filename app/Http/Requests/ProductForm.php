<?php

namespace App\Http\Requests;

use Webkul\Admin\Http\Requests\ProductForm as BaseProductForm;

class ProductForm extends BaseProductForm
{
    /**
     * Get the validation rules, accepting media file names of any length since they are shortened when stored.
     */
    public function rules(): array
    {
        $rules = parent::rules();

        foreach ($rules as $key => $rule) {
            if (
                is_array($rule)
                && str_ends_with((string) $key, 'file_name')
            ) {
                $rules[$key] = array_values(array_filter(
                    $rule,
                    fn ($item) => ! (is_string($item) && str_starts_with($item, 'max:'))
                ));
            }
        }

        return $rules;
    }
}
