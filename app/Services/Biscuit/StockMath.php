<?php
namespace App\Services\Biscuit;

use InvalidArgumentException;

final class StockMath
{
    public const MAX_MILLI=999999999999999999;
    public const MAX_INPUT_MILLI=1000000000; // one million actual input units
    public const FOOD_UNITS=['克','斤','千克','袋','件'];
    public const PACK_UNITS=['个','件','袋','盒','箱'];

    public static function scaled(string $v,bool $signed=false): int
    {
        if (PHP_INT_SIZE<8) throw new InvalidArgumentException('需要64位PHP环境。');
        if (!preg_match('/^'.($signed?'-?':'').'\d{1,15}(?:\.\d{1,3})?$/D',$v)) throw new InvalidArgumentException('请输入最多3位小数的有效数量。');
        $negative=str_starts_with($v,'-');
        $parts=explode('.',ltrim($v,'-'),2);
        $n=(int)($parts[0].str_pad($parts[1]??'',3,'0'));
        return $negative?-$n:$n;
    }

    public static function format(int $n): string
    {
        $s=str_pad((string)abs($n),4,'0',STR_PAD_LEFT);
        return ($n<0?'-':'').substr($s,0,-3).'.'.substr($s,-3);
    }

    public static function inbound(int $type,string $unit,string $qty,?string $content): array
    {
        if (!in_array($type,[1,2],true)) throw new InvalidArgumentException('无效物料类型。');
        $food=$type===1;
        if (!in_array($unit,$food?self::FOOD_UNITS:self::PACK_UNITS,true)) throw new InvalidArgumentException('选择的录入单位与物料类型不符。');
        $q=self::scaled($qty);
        if ($q<1||$q>self::MAX_INPUT_MILLI) throw new InvalidArgumentException('实收数量须大于0且不超过1000000。');
        $packed=$food?in_array($unit,['袋','件'],true):$unit!=='个';
        $u=null;
        if ($packed) {
            if ($q%1000!==0) throw new InvalidArgumentException('按袋、件、盒、箱录入须为整数。');
            if ($content===null || $content==='') throw new InvalidArgumentException('请填写每个录入单位的实际'.($food?'净重（克）':'内含个数').'。');
            $u=self::scaled($content);
            if ($u<1||$u>self::MAX_INPUT_MILLI||(!$food&&$u%1000!==0)) throw new InvalidArgumentException('单位换算量须为正数，包材必须为整数且不超过1000000。');
            $value=intdiv($q,1000)*$u;
        } else {
            if (!$food && $q%1000!==0) throw new InvalidArgumentException('包材按个计数必须是整数。');
            $value=$q*match($unit){'斤'=>500,'千克'=>1000,default=>1};
        }
        if ($value<1||$value>self::MAX_MILLI) throw new InvalidArgumentException('实际基础库存量超出允许范围。');
        return ['input_qty'=>self::format($q),'input_unit'=>$unit,'unit_content'=>$u===null?null:self::format($u),'actual_qty'=>self::format($value),'base_unit'=>$food?'g':'pcs'];
    }
}
