<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class AquafamilySpecs
{
    /**
     * Option ids of the spec attributes, keyed by attribute code and Ukrainian label.
     *
     * @var array<string, array<string, int>>|null
     */
    protected ?array $options = null;

    /**
     * Work out the option id of every spec filter that applies to a feed offer.
     *
     * @return array<string, int>
     */
    public function valuesFor(int $feedCategory, string $description): array
    {
        $rows = $this->readRows($description);

        $values = [];

        foreach (config('aquafamily.spec_filters') as $code => $definition) {
            if (! in_array($feedCategory, $definition['feed_categories'], true)) {
                continue;
            }

            $label = $this->resolveLabel($definition, $rows);

            $id = $label ? ($this->optionIds()[$code][$label] ?? null) : null;

            if ($id) {
                $values[$code] = $id;
            }
        }

        return $values;
    }

    /**
     * Read the "name: value" list items of a product description.
     *
     * @return array<int, array{0: string, 1: string}>
     */
    protected function readRows(string $description): array
    {
        preg_match_all('/<li[^>]*>\s*([^<:]{3,45}?):\s*([^<]{1,80})</u', $description, $matches, PREG_SET_ORDER);

        return array_map(fn ($match) => [mb_strtolower(trim($match[1])), trim($match[2])], $matches);
    }

    /**
     * Turn the first matching description row into the label of a filter option.
     */
    protected function resolveLabel(array $definition, array $rows): ?string
    {
        $labels = array_map('mb_strtolower', $definition['labels']);

        foreach ($rows as [$name, $value]) {
            if (! in_array($name, $labels, true)) {
                continue;
            }

            $label = $definition['type'] === 'enum'
                ? $this->matchRule($definition['rules'], $value)
                : $this->matchBucket($definition, $value);

            if ($label) {
                return $label;
            }
        }

        return null;
    }

    /**
     * Pick the first rule label whose pattern matches the value.
     */
    protected function matchRule(array $rules, string $value): ?string
    {
        foreach ($rules as [$pattern, $label]) {
            if (preg_match($pattern, $value)) {
                return $label;
            }
        }

        return null;
    }

    /**
     * Pick the range bucket that holds the first number found before the unit.
     */
    protected function matchBucket(array $definition, string $value): ?string
    {
        if (! preg_match($definition['pattern'], $value, $found)) {
            return null;
        }

        $number = (float) str_replace(',', '.', $found[1]);

        foreach ($definition['buckets'] as [$label, , $min, $max]) {
            if ($number >= $min && ($max === null || $number < $max)) {
                return $label;
            }
        }

        return null;
    }

    /**
     * Load the option ids of all spec attributes once.
     *
     * @return array<string, array<string, int>>
     */
    protected function optionIds(): array
    {
        if ($this->options !== null) {
            return $this->options;
        }

        $this->options = [];

        $rows = DB::table('attribute_options')
            ->join('attributes', 'attributes.id', '=', 'attribute_options.attribute_id')
            ->whereIn('attributes.code', array_keys(config('aquafamily.spec_filters')))
            ->get(['attributes.code', 'attribute_options.admin_name', 'attribute_options.id']);

        foreach ($rows as $row) {
            $this->options[$row->code][$row->admin_name] = (int) $row->id;
        }

        return $this->options;
    }
}
