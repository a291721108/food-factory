<?php

namespace App\Support\Biscuit;

/** Presentation only. Never use rounded strings for validation, allocation, or posting. */
final class NumberDisplay
{
    private static function parts($value): ?array
    {
        if (!is_scalar($value) || !preg_match('/^(-?)(\d+)(?:\.(\d+))?$/D', (string)$value, $m)) return null;
        return [$m[1], ltrim($m[2], '0') ?: '0', $m[3] ?? ''];
    }

    private static function increment(string $digits): string
    {
        for ($i=strlen($digits)-1; $i>=0; $i--) {
            if ($digits[$i]!=='9') {
                $digits[$i]=(string)((int)$digits[$i]+1);
                return $digits;
            }
            $digits[$i]='0';
        }
        return '1'.$digits;
    }

    private static function cents(string $digits, string $sign): string
    {
        $digits=str_pad(ltrim($digits,'0') ?: '0',3,'0',STR_PAD_LEFT);
        return (trim($digits,'0')===''?'':$sign).substr($digits,0,-2).'.'.substr($digits,-2);
    }

    public static function decimal($value, string $missing='—'): string
    {
        $p=self::parts($value);
        if ($p===null) return $missing;
        [$sign,$whole,$fraction]=$p;
        $fraction=str_pad($fraction,3,'0');
        $digits=$whole.substr($fraction,0,2);
        if ($fraction[2]>='5') $digits=self::increment($digits);
        return self::cents($digits,$sign);
    }

    /** 1 斤 = 500 g. Compute hundredths of a 斤 by dividing grams by 5. */
    public static function jin($grams, string $missing='—'): string
    {
        $p=self::parts($grams);
        if ($p===null) return $missing;
        [$sign,$whole,$fraction]=$p;
        $digits='';$remainder=0;
        foreach (str_split($whole) as $digit) {
            $n=$remainder*10+(int)$digit;
            $digits.=(string)intdiv($n,5);
            $remainder=$n%5;
        }
        if ($remainder>2 || ($remainder===2 && ($fraction[0]??'0')>='5')) $digits=self::increment($digits);
        return self::cents($digits,$sign);
    }

    public static function quantity($value, ?string $unit=null, string $missing='—'): string
    {
        $p=self::parts($value);
        if ($p===null) return $missing;
        if (in_array($unit,['pcs','个','块','盒','箱','袋','件'],true) && trim($p[2],'0')==='') {
            return ($p[1]==='0'?'':$p[0]).$p[1];
        }
        return self::decimal($value,$missing);
    }

    /** Pad exact editable numbers; never round non-zero historical precision. */
    public static function input($value): string
    {
        $p=self::parts($value);
        if ($p===null) return is_scalar($value)?(string)$value:'';
        return strlen(rtrim($p[2],'0'))<=2?self::decimal($value):(string)$value;
    }
}
