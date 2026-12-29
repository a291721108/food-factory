<?php
namespace App\Support\Biscuit;

use InvalidArgumentException;
final class TraceCode
{
    public static function create(): string {return bin2hex(random_bytes(16));}
    public static function normalize(string $value): ?string
    {
        $value=trim($value);
        if(preg_match('/^[a-f0-9]{32}$/iD',$value))return strtolower($value);
        $parts=parse_url($value);
        if(is_array($parts)&&in_array(strtolower($parts['scheme']??''),['http','https'],true)&&
            preg_match('#/biscuit/trace/s/([a-f0-9]{32})/?$#iD',$parts['path']??'',$m))return strtolower($m[1]);
        return null;
    }
    public static function url(string $base,string $code): string
    {
        $base=rtrim(trim($base),'/');
        $p=parse_url($base);
        if(!is_array($p)||!in_array(strtolower($p['scheme']??''),['http','https'],true)||empty($p['host'])||
            isset($p['user'])||isset($p['pass'])||isset($p['query'])||isset($p['fragment'])||
            !preg_match('#^[\x21-\x7e]+$#D',$base)||strpbrk($base,"<>\"'\\")!==false||strlen($base)>180||
            !preg_match('/^[a-f0-9]{32}$/D',$code))throw new InvalidArgumentException('扫码域名或公开码不合法，请配置 BISCUIT_TRACE_BASE_URL。');
        return $base.'/biscuit/trace/s/'.$code;
    }
}
