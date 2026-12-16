<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Polarix\Dinero;

final class DineroTest extends TestCase
{
    #[DataProvider('cantidades')]
    public function test_convierte_a_centavos(mixed $entrada, ?int $esperado): void
    {
        $this->assertSame($esperado, Dinero::aCentavos($entrada));
    }

    public static function cantidades(): array
    {
        return [
            [15, 1500], [15.5, 1550], ['15.05', 1505], ['0', 0], [0.29, 29], [19.99, 1999],
            ['1.999', null], ['-1', null], ['1e3', null], [' 5', null], ["5\n", null], ['', null],
            [null, null], [true, null], [['5'], null], ['999999999', null],
        ];
    }

    public function test_formato_y_lectura_de_decimal(): void
    {
        $this->assertSame('-4.50', Dinero::formato(-450));
        $this->assertSame('1234567.89', Dinero::formato(123456789));
        $this->assertSame(1850, Dinero::desdeDecimal('18.50'));
    }
}
