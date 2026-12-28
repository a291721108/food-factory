<?php
namespace App\Services\Biscuit;

use InvalidArgumentException;

/** Fixed point math for the new single-piece price. No PHP BCMath dependency. */
final class FoundationPricing
{
    private static function scaled(string $v, int $scale): int
    {
        if (!preg_match('/^\d{1,7}(?:\.\d{1,'.$scale.'})?$/D',$v)) {
            throw new InvalidArgumentException('请输入有效的定点小数。');
        }
        $parts=explode('.',$v,2);
        return (int)($parts[0].str_pad($parts[1]??'', $scale,'0'));
    }

    private static function format(int $v, int $scale): string
    {
        $s=str_pad((string)$v,$scale+1,'0',STR_PAD_LEFT);
        return substr($s,0,-$scale).'.'.substr($s,-$scale);
    }

    public static function calculate(string $weight, string $price, ?int $box, ?int $carton): array
    {
        if (PHP_INT_SIZE < 8) throw new InvalidArgumentException('需要64位PHP环境。');
        $w=self::scaled($weight,3);  // milligrams
        $p=self::scaled($price,4);   // 1/10000 CNY
        if ($w<=0 || $w>1000000000 || $p>10000000000 || ($box!==null && ($box<1 || $box>10000)) || ($carton!==null && ($carton<1 || $carton>100000))) {
            throw new InvalidArgumentException('包装重量、数量或售价超出允许范围。');
        }
        $units=[];
        // One catty quote may be fractional in pieces. The order service must later enforce whole pieces.
        $cattyPrice=intdiv($p*500000+intdiv($w,2),$w);
        $units[]=['sale_unit'=>'斤','sale_unit_pieces'=>500000%$w===0?intdiv(500000,$w):null,'sale_unit_weight_g'=>'500.000','unit_price'=>self::format($cattyPrice,4)];
        foreach (['盒'=>$box,'箱'=>$carton] as $unit=>$n) {
            if ($n!==null) $units[]=['sale_unit'=>$unit,'sale_unit_pieces'=>$n,'sale_unit_weight_g'=>self::format($w*$n,3),'unit_price'=>self::format($p*$n,4)];
        }
        return ['piece_weight_g'=>self::format($w,3),'unit_price'=>self::format($p,4),'sale_options'=>$units];
    }
}
