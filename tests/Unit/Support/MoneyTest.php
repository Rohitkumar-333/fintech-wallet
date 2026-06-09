<?php

namespace Tests\Unit\Support;

use App\Shared\Support\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_addition_preserves_scale(): void
    {
        $this->assertSame('100.5000', Money::add('100.0000', '0.5000'));
    }

    public function test_subtraction_preserves_scale(): void
    {
        $this->assertSame('75.2500', Money::subtract('100.0000', '24.7500'));
    }

    public function test_multiply_preserves_scale(): void
    {
        $this->assertSame('60.0000', Money::multiply('30.0000', 2));
    }

    public function test_format_normalizes_to_four_decimals(): void
    {
        $this->assertSame('10.0000', Money::format('10'));
        $this->assertSame('10.5000', Money::format('10.5'));
    }

    #[DataProvider('comparisonProvider')]
    public function test_comparisons(string $left, string $right, bool $isPositive, bool $gte): void
    {
        $this->assertSame($isPositive, Money::isPositive($left));
        $this->assertSame($gte, Money::isGreaterThanOrEqual($left, $right));
    }

    /** @return array<string, array{0: string, 1: string, 2: bool, 3: bool}> */
    public static function comparisonProvider(): array
    {
        return [
            'positive amount' => ['1.0000', '0.5000', true, true],
            'zero is not positive' => ['0.0000', '0.0000', false, true],
            'less than' => ['5.0000', '10.0000', true, false],
        ];
    }
}
