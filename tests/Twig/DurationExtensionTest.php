<?php

namespace App\Tests\Twig;

use App\Twig\DurationExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DurationExtensionTest extends TestCase
{
    /**
     * @return iterable<array{?int, string}>
     */
    public static function durations(): iterable
    {
        yield [2700, '45 min'];
        yield [5400, '1 h 30 min'];
        yield [3605, '1 h 5 s'];
        yield [45, '45 s'];
        yield [0, '0 s'];
        yield [null, ''];
    }

    #[DataProvider('durations')]
    public function testFormat(?int $seconds, string $expected): void
    {
        $this->assertSame($expected, DurationExtension::format($seconds));
    }
}
