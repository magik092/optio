<?php

declare(strict_types=1);

namespace Optio\Tests\PHPStan\Data\WithoutExtension;

use Optio\Control\Option;
use Optio\Control\Option\None;
use Optio\Control\Option\Some;
use Optio\Value\Matcher;

use function PHPStan\Testing\assertType;

final class Cases
{
    /**
     * @param Option<int> $option
     */
    public function run(Option $option): void
    {
        $afterSome = Matcher::value($option)->case(Some::class, fn (Some $some): string => 'present');
        assertType('Optio\Value\Matcher<Optio\Control\Option<int>, string>', $afterSome);

        assertType(
            'string',
            $afterSome
                ->case(None::class, fn (None $none): string => 'absent')
                ->default(fn (mixed $value): string => 'unknown')
                ->get(),
        );

        assertType('int|string', $afterSome->default(fn (mixed $value): int => 1)->get());
    }
}
