<?php

declare(strict_types=1);

namespace Optio\Tests\Types;

use Optio\Control\Either;
use Optio\Control\Option;
use Optio\Control\TryTo\Failure;
use Optio\Control\TryTo\Success;
use Optio\Control\Validation;

use function PHPStan\Testing\assertType;

/**
 * Checked by PHPStan only (never executed): callbacks on a union of variants built by hand
 * (with optio's extension.neon; without it PHPStan types the callback parameter as never).
 */
final class VariantUnionTypes
{
    public function callbacks(bool $condition, int $value): void
    {
        $option = $condition ? Option::some($value) : Option::none();
        $option->map(function (int $present): int {
            assertType('int', $present);

            return $present;
        });
        $option->filter(function (int $present): bool {
            assertType('int', $present);

            return $present > 0;
        });

        $either = $condition ? Either::left('error') : Either::right($value);
        $either->map(function (int $right): int {
            assertType('int', $right);

            return $right;
        });
        $either->fold(
            function (string $left): int {
                assertType("'error'", $left);

                return 0;
            },
            function (int $right): int {
                assertType('int', $right);

                return $right;
            },
        );

        $validation = $condition ? Validation::valid($value) : Validation::invalid('bad');
        $validation->map(function (int $valid): int {
            assertType('int', $valid);

            return $valid;
        });

        $try = $condition ? new Success($value) : new Failure(new \RuntimeException('failed'));
        $try->map(function (int $success): int {
            assertType('int', $success);

            return $success;
        });
    }

    public function edges(bool $condition, int $value): void
    {
        $option = $condition ? Option::some($value) : Option::none();
        assertType("'none'|int", $option->getOrElse('none'));

        $ambiguous = $condition ? Option::some($value) : ($value > 0 ? Option::some('text') : Option::none());
        $ambiguous->map(function (int|string $present): int {
            assertType("'text'|int", $present);

            return 1;
        });
    }
}
