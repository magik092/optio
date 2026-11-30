<?php

declare(strict_types=1);

namespace Optio\Tests\Types;

use Optio\Control\Either;
use Optio\Control\Either\Left;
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

    /**
     * @param Option<int>                  $option
     * @param Either<string, int>          $either
     * @param class-string<Some<int>|None> $class
     */
    public function remaining(Option $option, Either $either, string $class, bool $flag): void
    {
        $afterSome = Matcher::value($option)->case(Some::class, fn (Some $some): string => 'present');
        assertType("Optio\\Value\\Matcher<Optio\\Control\\Option\\None, 'present'>", $afterSome);
        assertType("Optio\\Value\\Matcher<*NEVER*, 'absent'|'present'>", $afterSome->case(None::class, fn (None $none): string => 'absent'));

        assertType('Optio\\Value\\Matcher<Optio\\Control\\Either\\Right, 1>', Matcher::value($either)->case(Left::class, fn (Left $left): int => 1));

        assertType(
            '1|2',
            Matcher::value($option)
                ->case(Some::class, fn (Some $some): int => 1)
                ->case(None::class, fn (None $none): int => 2)
                ->get(),
        );

        assertType('Optio\\Value\\Matcher<Optio\\Control\\Option<int>, 1>', Matcher::value($option)->case($class, fn (Some|None $variant): int => 1));

        $variantClass = $flag ? Some::class : None::class;
        assertType('Optio\\Value\\Matcher<Optio\\Control\\Option<int>, 1>', Matcher::value($option)->case($variantClass, fn (Some|None $variant): int => 1));
    }

    /**
     * A partially built matcher still fits a wider declared type.
     *
     * @param Option<int> $option
     *
     * @return Matcher<Option<int>, string>
     */
    public function partial(Option $option): Matcher
    {
        return Matcher::value($option)->case(Some::class, fn (Some $some): string => 'present');
    }
}
