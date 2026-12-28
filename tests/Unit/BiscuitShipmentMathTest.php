<?php
namespace Tests\Unit;

use App\Services\Biscuit\ShipmentMath;
use PHPUnit\Framework\TestCase;
use InvalidArgumentException;

class BiscuitShipmentMathTest extends TestCase
{
    private const SPEC=['piece_weight_g'=>'100.000','pieces_per_box'=>6,'pieces_per_carton'=>60];
    public function test_historical_unit_conversion(): void
    {
        foreach([['斤','120.00',600],['箱','10',600],['盒','50',300],['块','100',100]] as [$unit,$qty,$n]){
            $c=ShipmentMath::pieces(self::SPEC,$unit,$qty);
            $this->assertSame($n,$c['piece_count']);
            $this->assertSame((string)($n*100).'.000',$c['weight_g']);
        }
    }
    public function test_partial_piece_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ShipmentMath::pieces(self::SPEC,'斤','0.1');
    }
    public function test_fractional_box_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ShipmentMath::pieces(self::SPEC,'盒','0.5');
    }
}
