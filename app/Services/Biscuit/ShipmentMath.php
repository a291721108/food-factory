<?php
namespace App\Services\Biscuit;

use InvalidArgumentException;

final class ShipmentMath
{
    /** Quote using historical order specs, never today's product or a user-supplied factor. No pricing calculation. */
    public static function pieces(array $s,string $unit,string $quantity): array
    {
        $w=OrderPricing::scaled((string)($s['piece_weight_g']??''),3,7);
        $q=OrderPricing::scaled($quantity,3,7);
        if($w<1||$w>1000000000||$q<1||$q>OrderPricing::MAX_QUANTITY_MILLI) throw new InvalidArgumentException('规格或实际发货数量不正确。');
        if($unit==='斤'){
            $mg=$q*500;
            if($mg%$w!==0) throw new InvalidArgumentException('实际斤数不能换算为完整独立包装块数。');
            $pieces=intdiv($mg,$w);
        }else{
            $factor=match($unit){'块'=>1,'盒'=>(int)($s['pieces_per_box']??0),'箱'=>(int)($s['pieces_per_carton']??0),default=>0};
            if($factor<1||$factor>($unit==='盒'?10000:100000)||$q%1000!==0) throw new InvalidArgumentException('未配置该包装规格，或块/盒/箱数量不是整数。');
            $pieces=intdiv($q,1000)*$factor;
        }
        if($pieces<1||$pieces>OrderPricing::MAX_PIECES) throw new InvalidArgumentException('实际发货块数超出允许范围。');
        $mg=$pieces*$w;
        return ['sale_unit'=>$unit,'quantity'=>OrderPricing::format($q,3),'piece_count'=>$pieces,'weight_g'=>OrderPricing::format($mg,3)];
    }
    public static function matches($line,$batch): bool
    {
        return (string)$line->product_id===(string)$batch->product_id
            && (string)$line->sku_code===(string)$batch->sku_code
            && (string)$line->recipe_code===(string)$batch->recipe_code
            && (string)$line->flavor===(string)$batch->flavor
            && (string)$line->piece_weight_g===(string)$batch->piece_weight_g
            && $line->pieces_per_box===$batch->pieces_per_box && $line->pieces_per_carton===$batch->pieces_per_carton;
    }
}
