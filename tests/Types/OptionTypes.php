<?php

declare(strict_types=1);

namespace Optio\Tests\Types;

use Optio\Control\Option;
use Optio\Control\Option\None;
use Optio\Control\Option\Some;
use Optio\Value\Matcher;

use function PHPStan\Testing\assertType;

/**
 * Checked by PHPStan only (never executed): guards the types inferred for Option::of().
 */
final class OptionTypes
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
        Option::of($nullable)->fold(fn (): int => 0, function (int $value): int {
            assertType('int', $value);

            return $value;
        });

        assertType(
            "'none'|'some'",
            Matcher::value(Option::of($nullable))
                ->case(Some::class, fn (): string => 'some')
                ->case(None::class, fn (): string => 'none')
                ->get(),
        );
    }
}
