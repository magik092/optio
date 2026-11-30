<?php

declare(strict_types=1);

namespace Optio\Tests\PHPStan;

use PHPStan\Testing\TypeInferenceTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Option and variant-union types as most users see them: PHPStan's default configuration, without optio's
 * extension.neon and without bleedingEdge.
 */
final class OptionTypesWithoutExtensionTest extends TypeInferenceTestCase
{
    /**
     * @return iterable<mixed>
     */
    public static function dataFileAsserts(): iterable
    {
        yield from self::gatherAssertTypes(__DIR__.'/data/option-types-without-extension.php');
        yield from self::gatherAssertTypes(__DIR__.'/data/variant-union-without-extension.php');
    }

    #[DataProvider('dataFileAsserts')]
    public function testFileAsserts(string $assertType, string $file, mixed ...$args): void
    {
        $this->assertFileAsserts($assertType, $file, ...$args);
    }
}
