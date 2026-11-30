<?php

declare(strict_types=1);

namespace Optio\Tests\Types;

use Optio\Control\Option;
use Optio\Control\Option\None;
use Optio\Control\Option\Some;
use Optio\Value\Matcher;

use function PHPStan\Testing\assertType;

/**
 * Checked by PHPStan only (never executed): guards the types inferred for Matcher.
 */
final class MatcherTypes
{
    /**
     * @param Option<int> $option
     */
    public function results(Option $option): void
    {
        assertType('Optio\Value\Matcher<Optio\Control\Option<int>, never>', Matcher::value($option));
        assertType(
            "'absent'|'present'",
            Matcher::value($option)
                ->case(Some::class, fn (Some $some): string => 'present')
                ->case(None::class, fn (None $none): string => 'absent')
                ->get(),
        );
        assertType(
            "1|'x'",
            Matcher::value($option)
                ->case(Some::class, fn (Some $some): int => 1)
                ->default(fn (mixed $value): string => 'x')
                ->get(),
        );
    }
}
