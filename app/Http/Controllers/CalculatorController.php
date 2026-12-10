<?php

namespace App\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CalculatorController extends Controller
{
    /**
     * Preparations offered by the calculator and the product name filters that select them.
     *
     * @var array<string, array<string, mixed>>
     */
    protected const PREPARATIONS = [
        'mct' => ['like' => ['%MC-T%', '%200 г%'], 'unit' => 'kg'],
        'c90' => ['like' => ['%C-90T%'], 'unit' => 'kg'],
        'c60' => ['like' => ['%C-60T%'], 'unit' => 'kg'],
        'ac' => ['like' => ['%Альгіцид%AquaDoctor AC%'], 'unit' => 'l'],
    ];

    /**
     * Show the pool calculator page.
     */
    public function index(): View
    {
        return view('shop-extras.calculator', ['preps' => $this->preparations(), 'extras' => $this->extras()]);
    }

    /**
     * Collect the available pack sizes with price and url for every preparation.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    protected function preparations(): array
    {
        $locale = app()->getLocale() === 'ru' ? 'ru' : 'uk';

        $result = [];

        foreach (self::PREPARATIONS as $key => $config) {
            $query = DB::table('product_flat')->where('locale', $locale)->where('status', 1)->where('visible_individually', 1);

            foreach ($config['like'] as $pattern) {
                $query->where('name', 'like', $pattern);
            }

            $items = [];

            foreach ($query->get(['product_id', 'name', 'price', 'url_key']) as $row) {
                $amount = $this->packAmount((int) $row->product_id, $config['unit']);

                if ($amount === null) {
                    continue;
                }

                $items[] = [
                    'id' => (int) $row->product_id,
                    'name' => $row->name,
                    'amount' => $amount,
                    'price' => (float) $row->price,
                    'url' => url($row->url_key),
                ];
            }

            usort($items, fn ($a, $b) => $a['amount'] <=> $b['amount']);

            $result[$key] = $items;
        }

        return $result;
    }

    /**
     * Collect the products an admin has marked to show in the calculator.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function extras(): array
    {
        $locale = app()->getLocale() === 'ru' ? 'ru' : 'uk';

        $ids = DB::table('attributes')->whereIn('code', ['calc_show', 'calc_group', 'calc_dose'])->pluck('id', 'code');

        $shown = DB::table('product_attribute_values')->where('attribute_id', $ids['calc_show'])->where('boolean_value', 1)->pluck('product_id');

        $items = [];

        foreach (DB::table('product_flat')->where('locale', $locale)->where('status', 1)->where('visible_individually', 1)->whereIn('product_id', $shown)->orderBy('name')->get(['product_id', 'name', 'price', 'url_key']) as $row) {
            $value = fn (string $code, string $column) => DB::table('product_attribute_values')->where('product_id', $row->product_id)->where('attribute_id', $ids[$code])->value($column);

            $groupName = (string) DB::table('attribute_options')->where('id', $value('calc_group', 'integer_value'))->value('admin_name');

            $dose = (float) str_replace(',', '.', (string) $value('calc_dose', 'text_value'));

            $isDose = $dose > 0 && ! str_starts_with($groupName, 'Аксесуар');

            $amount = $this->packAmount((int) $row->product_id, 'kg') ?? $this->packAmount((int) $row->product_id, 'l');

            $items[] = [
                'id' => (int) $row->product_id,
                'name' => $row->name,
                'price' => (float) $row->price,
                'url' => url($row->url_key),
                'kind' => $isDose && $amount ? 'dose' : 'item',
                'dose' => $isDose ? $dose : 0,
                'amount' => $amount ?? 1,
                'unit' => str_contains((string) $groupName, 'pH') || $isDose ? ($this->packAmount((int) $row->product_id, 'l') !== null && $this->packAmount((int) $row->product_id, 'kg') === null ? 'l' : 'kg') : 'pc',
            ];
        }

        return $items;
    }

    /**
     * Read the pack size of a product in kilograms or litres.
     */
    protected function packAmount(int $productId, string $unit): ?float
    {
        $codes = $unit === 'l' ? ['pack_volume'] : ['pack_weight'];

        $attributeId = DB::table('attributes')->whereIn('code', $codes)->value('id');

        $optionId = DB::table('product_attribute_values')
            ->where('product_id', $productId)
            ->where('attribute_id', $attributeId)
            ->value('integer_value');

        $label = $optionId ? DB::table('attribute_options')->where('id', $optionId)->value('admin_name') : null;

        if (! $label || ! preg_match('/([\d]+(?:[.,]\d+)?)\s*(кг|г|л|мл)/u', $label, $m)) {
            return null;
        }

        $number = (float) str_replace(',', '.', $m[1]);

        return match ($m[2]) {
            'г', 'мл' => $number / 1000,
            default => $number,
        };
    }
}
