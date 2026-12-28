<?php
namespace App\Services\Biscuit;

use InvalidArgumentException;

final class ProductionMath
{
    public const MAX_PIECES=100000000;
    // Calendar months (no month overflow). Match the browser calculation.
    public static function expiryDate(string $producedOn, ?int $months): ?string
    {
        if ($months===null||$months<1||$months>120) return null;
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$producedOn,$parts)) return null;
        $year=(int)$parts[1];$month=(int)$parts[2];$day=(int)$parts[3];
        if (!checkdate($month,$day,$year)) return null;
        $total=$year*12+$month-1+$months;
        $y=intdiv($total,12);$m=$total%12+1;
        if ($y>9999) return null;
        $leap=$y%4===0&&($y%100!==0||$y%400===0);
        $days=[31,$leap?29:28,31,30,31,30,31,31,30,31,30,31];
        return sprintf('%04d-%02d-%02d',$y,$m,min($day,$days[$m-1]));
    }
    public static function amount(string $qty,string $unit,bool $allowZero=false): int
    {
        $n=StockMath::scaled($qty);
        if ((!$allowZero&&$n===0)||$n>StockMath::MAX_INPUT_MILLI) throw new InvalidArgumentException('实际数量必须为有效正数（最多1000000录入单位）。');
        if ($unit==='个'&&$n%1000!==0) throw new InvalidArgumentException('包材只能按整数个录入。');
        return $n*match($unit){'克','个'=>1,'斤'=>500,'千克'=>1000,default=>throw new InvalidArgumentException('数量单位不正确。')};
    }
    public static function add(int $a,int $b): int
    {
        if ($a<0||$b<0||$a>StockMath::MAX_MILLI-$b) throw new InvalidArgumentException('合计重量超出范围。');
        return $a+$b;
    }
    // Actual manually recorded loss divided by all external food input; no inferred loss.
    public static function lossRate(?int $loss,int $food): ?string
    {
        if ($loss===null||$food<=0) return null;
        if ($loss<0||$loss>$food||$loss>intdiv(PHP_INT_MAX-intdiv($food,2),10000))
            throw new InvalidArgumentException('损耗重量不得超过本批实际食品原料投入。');
        $basis=intdiv($loss*10000+intdiv($food,2),$food);
        return intdiv($basis,100).'.'.str_pad((string)($basis%100),2,'0',STR_PAD_LEFT);
    }
    public static function packed(int $cartons,int $boxes,int $loose,?int $perCarton,?int $perBox): int
    {
        if ($cartons<0||$boxes<0||$loose<0||$cartons>self::MAX_PIECES||$boxes>self::MAX_PIECES||$loose>self::MAX_PIECES)
            throw new InvalidArgumentException('包装数量不正确。');
        if (($cartons>0&&(!$perCarton||$perCarton>100000))||($boxes>0&&(!$perBox||$perBox>10000)))
            throw new InvalidArgumentException('该SKU尚未配置有效的箱或盒规格。');
        $total=$cartons*($perCarton??0)+$boxes*($perBox??0)+$loose;
        if ($total>self::MAX_PIECES) throw new InvalidArgumentException('包装块数超过允许范围。');
        return $total;
    }
}
