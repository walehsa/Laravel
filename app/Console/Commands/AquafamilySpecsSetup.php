<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AquafamilySpecsSetup extends Command
{
    /**
     * The name and signature of the command.
     *
     * @var string
     */
    protected $signature = 'aquafamily:specs-setup';

    /**
     * The description of the command.
     *
     * @var string
     */
    protected $description = 'Create the specification filter attributes, their options and category assignments';

    /**
     * Run the command. Safe to run again: existing attributes and options are kept.
     */
    public function handle(): int
    {
        $position = 60;

        foreach (config('aquafamily.spec_filters') as $code => $definition) {
            $attributeId = $this->ensureAttribute($code, $definition, $position += 10);

            foreach ($this->optionLabels($definition) as $index => [$uk, $ru]) {
                $this->ensureOption($attributeId, $uk, $ru, $index);
            }

            foreach ($definition['shop_categories'] as $categoryId) {
                DB::table('category_filterable_attributes')->updateOrInsert(['category_id' => $categoryId, 'attribute_id' => $attributeId]);
            }

            $this->info("OK $code");
        }

        return self::SUCCESS;
    }

    /**
     * Create the filterable select attribute when it does not exist yet.
     */
    protected function ensureAttribute(string $code, array $definition, int $position): int
    {
        $existing = DB::table('attributes')->where('code', $code)->value('id');

        if ($existing) {
            return (int) $existing;
        }

        $id = DB::table('attributes')->insertGetId([
            'code' => $code,
            'admin_name' => $definition['name'][0],
            'type' => 'select',
            'position' => $position,
            'is_required' => 0,
            'is_unique' => 0,
            'is_filterable' => 1,
            'is_comparable' => 0,
            'is_configurable' => 0,
            'is_user_defined' => 1,
            'is_visible_on_front' => 1,
            'value_per_locale' => 0,
            'value_per_channel' => 0,
            'enable_wysiwyg' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (['uk' => 0, 'ru' => 1] as $locale => $index) {
            DB::table('attribute_translations')->insert(['attribute_id' => $id, 'locale' => $locale, 'name' => $definition['name'][$index]]);
        }

        DB::table('attribute_group_mappings')->insert(['attribute_id' => $id, 'attribute_group_id' => 1, 'position' => $position]);

        return $id;
    }

    /**
     * List the Ukrainian and Russian labels of a filter's options.
     *
     * @return array<int, array{0: string, 1: string}>
     */
    protected function optionLabels(array $definition): array
    {
        if ($definition['type'] === 'range') {
            return array_map(fn ($bucket) => [$bucket[0], $bucket[1]], $definition['buckets']);
        }

        $labels = [];

        foreach ($definition['rules'] as [, $label]) {
            $labels[$label] = [$label, $definition['ru'][$label] ?? $label];
        }

        return array_values($labels);
    }

    /**
     * Create one option with its translations when it does not exist yet.
     */
    protected function ensureOption(int $attributeId, string $uk, string $ru, int $order): void
    {
        if (DB::table('attribute_options')->where('attribute_id', $attributeId)->where('admin_name', $uk)->exists()) {
            return;
        }

        $id = DB::table('attribute_options')->insertGetId(['attribute_id' => $attributeId, 'admin_name' => $uk, 'sort_order' => $order]);

        DB::table('attribute_option_translations')->insert([
            ['attribute_option_id' => $id, 'locale' => 'uk', 'label' => $uk],
            ['attribute_option_id' => $id, 'locale' => 'ru', 'label' => $ru],
        ]);
    }
}
