<?php

namespace App\Services\Biscuit;

use App\Models\Biscuit\Product;
use Illuminate\Validation\ValidationException;

final class ProductPricing
{
    public static function units(Product $product): array
    {
        $units = [[
            'sale_unit' => $product->sale_unit,
            'sale_unit_pieces' => $product->sale_unit_pieces,
            'sale_unit_weight_g' => $product->sale_unit_weight_g,
            'unit_price' => $product->unit_price,
        ]];
        foreach (is_array($product->sale_options) ? $product->sale_options : [] as $option) {
            if (is_array($option) && isset($option['sale_unit'], $option['unit_price'], $option['sale_unit_weight_g'])
                && $option['sale_unit'] !== $product->sale_unit) {
                $units[] = $option;
            }
        }
        return $units;
    }

    public static function quote(Product $product, string $unit, string $field): array
    {
        if ((int)$product->status !== 1) {
            throw ValidationException::withMessages([$field => '商品未启用。']);
        }

        foreach (self::units($product) as $option) {
            if ($option['sale_unit'] === $unit) {
                return [
                    'sale_unit' => $unit,
                    'sale_unit_pieces' => isset($option['sale_unit_pieces']) ? (int)$option['sale_unit_pieces'] : null,
                    'unit_weight_g' => Decimal::number((string)$option['sale_unit_weight_g'], 3, $field, true),
                    'unit_price' => Decimal::number((string)$option['unit_price'], 4, $field),
                ];
            }
        }
        throw ValidationException::withMessages([$field => '该商品未配置所选销售单位。']);
    }
}
