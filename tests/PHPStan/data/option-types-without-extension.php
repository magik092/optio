<?php

declare(strict_types=1);

namespace Optio\Tests\PHPStan\Data\WithoutExtension;

use Optio\Control\Option;

use function PHPStan\Testing\assertType;

final class OptionCases
{
    public function of(?int $nullable, mixed $mixed): void
    {
        assertType('Optio\Control\Option<int>', Option::of($nullable));
        assertType('Optio\Control\Option<never>', Option::of(null));
        assertType('Optio\Control\Option<mixed~null>', Option::of($mixed));

        Option::of($nullable)->map(function (int $value): int {
            assertType('int', $value);

            return $value;
        });
    }
}
