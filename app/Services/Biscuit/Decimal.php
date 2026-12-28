<?php

namespace App\Services\Biscuit;

use Illuminate\Validation\ValidationException;
use RuntimeException;

/** MySQL DECIMAL precision, no float for authoritative accounting. */
final class Decimal
{
    public static function ensureBcMath(): void
    {
        if (!function_exists('bcadd')) {
            throw new RuntimeException('饼干业务需要 PHP BCMath 扩展，请先安装/启用 ext-bcmath。');
        }
    }

    public static function number($value, int $scale, string $field, bool $positive = false): string
    {
        self::ensureBcMath();
        if (!is_string($value) && !is_int($value)) {
            // Form values and DB decimal casts are strings. Do not silently round floats.
            throw ValidationException::withMessages([$field => '请输入有效的十进制数字。']);
        }

        $value = trim((string) $value);
        $pattern = '/^\d+(?:\.\d{1,' . $scale . '})?$/D';
        if (!preg_match($pattern, $value)) {
            throw ValidationException::withMessages([$field => "请输入非负数字，最多 {$scale} 位小数。"]);
        }
        $normalized = bcadd($value, '0', $scale);

        return self::check($normalized, $scale, $field, $positive);
    }

    public static function check(string $value, int $scale, string $field, bool $positive = false): string
    {
        self::ensureBcMath();
        $max = str_repeat('9', 18 - $scale) . '.' . str_repeat('9', $scale);
        if (bccomp($value, '0', $scale) < ($positive ? 1 : 0) || bccomp($value, $max, $scale) === 1) {
            throw ValidationException::withMessages([$field => '数值超出允许范围。']);
        }
        return bcadd($value, '0', $scale);
    }

    public static function optional($value, int $scale, string $field, bool $positive = false): ?string
    {
        return $value === null || $value === '' ? null : self::number($value, $scale, $field, $positive);
    }

    public static function amount(string $quantity, string $price, string $field): string
    {
        // Positive quantity & nonnegative price, round half up to fen.
        $amount = bcadd(bcmul($quantity, $price, 7), '0.005', 2);
        return self::check($amount, 2, $field);
    }

    public static function whole(string $value): bool
    {
        return bccomp($value, bcadd($value, '0', 0), 3) === 0;
    }
}
