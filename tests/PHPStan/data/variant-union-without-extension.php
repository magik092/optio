<?php

declare(strict_types=1);

namespace Optio\Tests\PHPStan\Data\WithoutExtension;

use Optio\Control\Either;

use function PHPStan\Testing\assertType;

/**
 * Documents PHPStan's own behaviour that extension.neon corrects: on a union of variants the
 * callback parameter is never. If PHPStan fixes this, these asserts fail and can be updated.
 */
final class VariantUnionCases
{
    public function run(bool $condition, int $value): void
    {
        $either = $condition ? Either::left('error') : Either::right($value);
        $either->map(function ($right) {
            assertType('never', $right);

            return 1;
        });
    }
}
