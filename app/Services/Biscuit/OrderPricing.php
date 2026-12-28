<?php

namespace App\Services\Biscuit;

use InvalidArgumentException;

/** Integer fixed point, no floats or BCMath. PHP 64 bit required. */
final class OrderPricing
{
    public const MAX_PIECES=100000000;
    public const MAX_CENTS=999999999999999999;
    public const MAX_QUANTITY_MILLI=1000000000;
    public const MAX_WEIGHT_MG=999999999999999999;

    public static function scaled(string $value,int $scale,int $digits=14): int
    {
        if (PHP_INT_SIZE<8) throw new InvalidArgumentException('需要64位PHP环境。');
        if (!preg_match('/^\d{1,'.$digits.'}(?:\.\d{1,'.$scale.'})?$/D',$value)) throw new InvalidArgumentException('请输入有效的小数，最多'.$scale.'位小数。');
        $parts=explode('.',$value,2);
        return (int)($parts[0].str_pad($parts[1]??'',$scale,'0'));
    }

    public static function format(int $value,int $scale): string
    {
        $s=str_pad((string)$value,$scale+1,'0',STR_PAD_LEFT);
        return substr($s,0,-$scale).'.'.substr($s,-$scale);
    }

    public static function quote(array $snapshot,string $unit): array
    {
        $w=self::scaled((string)$snapshot['piece_weight_g'],3,7);
        $p=self::scaled((string)$snapshot['piece_price_snapshot'],4,7);
        $box=$snapshot['pieces_per_box']===null?null:(int)$snapshot['pieces_per_box'];
        $carton=$snapshot['pieces_per_carton']===null?null:(int)$snapshot['pieces_per_carton'];
        if ($w<1 || $w>1000000000 || $p>10000000000 || ($box!==null && ($box<1 || $box>10000)) || ($carton!==null && ($carton<1 || $carton>100000))) {
            throw new InvalidArgumentException('商品的单块规格或售价不符合当前订单规则，请检查商品档案。');
        }
        if ($unit==='斤') {
            return ['weight_mg'=>500000,'pieces'=>500000%$w===0?intdiv(500000,$w):null,'price_scaled'=>intdiv($p*500000+intdiv($w,2),$w)];
        }
        $pieces=match($unit) {'块'=>1,'盒'=>$box,'箱'=>$carton,default=>null};
        if ($pieces===null) throw new InvalidArgumentException('该商品没有配置这个购买单位。');
        return ['weight_mg'=>$w*$pieces,'pieces'=>$pieces,'price_scaled'=>$p*$pieces];
    }

    public static function amountCents(int $quantityMilli,int $priceScaled): int
    {
        if ($quantityMilli<1 || $quantityMilli>self::MAX_QUANTITY_MILLI || $priceScaled<0 || $priceScaled>999999999999999999) {
            throw new InvalidArgumentException('数量或成交单价超出范围。');
        }
        // quantity has 3 decimals, price 4. Half-up to 2 decimals without overflowing.
        $base=intdiv($priceScaled,100000);
        if ($base && $quantityMilli>intdiv(self::MAX_CENTS,$base)) throw new InvalidArgumentException('订单金额超出允许范围。');
        $whole=$quantityMilli*$base;
        $fraction=intdiv($quantityMilli*($priceScaled%100000)+50000,100000);
        if ($whole>self::MAX_CENTS-$fraction) throw new InvalidArgumentException('订单金额超出允许范围。');
        return $whole+$fraction;
    }

    public static function calculate(array $snapshot,string $unit,string $quantity,string $actualPrice): array
    {
        $quote=self::quote($snapshot,$unit);
        $q=self::scaled($quantity,3,7);
        if ($q<1 || $q>self::MAX_QUANTITY_MILLI) throw new InvalidArgumentException('数量必须大于0且不超过1000000。');
        $w=self::scaled((string)$snapshot['piece_weight_g'],3,7);
        if ($unit==='斤') {
            $weight=$q*500; // 0.001斤 = 0.5克 = 500毫克
            if ($weight%$w!==0) throw new InvalidArgumentException('斤数不能换算为完整的块数，请调整购买数量。');
            $pieces=intdiv($weight,$w);
        } else {
            if ($q%1000!==0) throw new InvalidArgumentException('按块、盒、箱购买时数量必须是整数。');
            $pieces=intdiv($q,1000)*$quote['pieces'];
            if ($pieces>self::MAX_PIECES) throw new InvalidArgumentException('明细块数超过100000000块。');
            $weight=$pieces*$w;
        }
        if ($pieces<1 || $pieces>self::MAX_PIECES || $weight>self::MAX_WEIGHT_MG) throw new InvalidArgumentException('明细块数或重量超出允许范围。');
        $price=self::scaled($actualPrice,4,14);
        return [
            'quantity'=>self::format($q,3),'sale_unit'=>$unit,
            'unit_price'=>self::format($price,4),'reference_unit_price'=>self::format($quote['price_scaled'],4),
            'unit_weight_g'=>self::format($quote['weight_mg'],3),'sale_unit_pieces'=>$quote['pieces'],
            'piece_count'=>$pieces,'weight_g'=>self::format($weight,3),
            'amount'=>self::format(self::amountCents($q,$price),2),
        ];
    }
}
