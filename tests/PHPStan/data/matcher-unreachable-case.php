<?php

declare(strict_types=1);

namespace Optio\Tests\PHPStan\Data\UnreachableCase;

use Optio\Control\Option;
use Optio\Control\Option\None;
use Optio\Control\Option\Some;
use Optio\Value\Matcher;

final class Cases
{
    /**
     * @param Option<int>             $option
     * @param class-string<Some<int>> $someClass
     */
    public function run(Option $option, string $someClass, bool $flag): void
    {
        Matcher::value($option)->case(Some::class, fn (Some $s): int => 1)->case(Some::class, fn (Some $s): int => 2);
        Matcher::value($option)->case(\DateTime::class, fn (\DateTime $d): int => 1);

        Matcher::value($option)->case(Some::class, fn (Some $s): int => 1)->case(None::class, fn (None $n): int => 2);
        Matcher::value($option)->case($someClass, fn (Some $s): int => 1)->case(Some::class, fn (Some $s): int => 2);
        Matcher::value($option)->default(fn (mixed $v): int => 1)->case(Some::class, fn (Some $s): int => 2);
        $variantClass = $flag ? Some::class : None::class;
        Matcher::value($option)->case($variantClass, fn (Some|None $v): int => 1)->case(Some::class, fn (Some $s): int => 2);

        // Accepted gap: once every variant is covered, the remaining type is never, which is
        // indistinguishable from "after default()", where a case() is still live.
        Matcher::value($option)->case(Some::class, fn (Some $s): int => 1)->case(None::class, fn (None $n): int => 2)->case(Some::class, fn (Some $s): int => 3);
    }
}
