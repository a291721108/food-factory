<?php
namespace Tests\Unit;

use App\Support\Biscuit\TraceCode;
use PHPUnit\Framework\TestCase;
use InvalidArgumentException;

class BiscuitTraceCodeTest extends TestCase
{
    public function test_unique_random_codes_and_permanent_url(): void
    {
        $codes=[];for($i=0;$i<1000;$i++)$codes[]=TraceCode::create();
        $this->assertCount(1000,array_unique($codes));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/D',$codes[0]);
        $url=TraceCode::url('https://trace.example.test/factory',$codes[0]);
        $this->assertSame('https://trace.example.test/factory/biscuit/trace/s/'.$codes[0],$url);
        $this->assertSame($codes[0],TraceCode::normalize($url));
        $this->assertSame($codes[0],TraceCode::normalize(strtoupper($codes[0])));
        $this->assertNull(TraceCode::normalize('12345'));
    }
    public function test_reject_unsafe_public_base(): void
    {
        $this->expectException(InvalidArgumentException::class);
        TraceCode::url('https://user:pass@host.example/path?token=secret',str_repeat('a',32));
    }
}
