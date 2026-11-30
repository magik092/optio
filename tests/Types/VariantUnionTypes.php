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

    public function results(bool $condition, int $value): void
    {
        $option = $condition ? Option::some($value) : Option::none();
        assertType('Optio\Control\Option<int>', $option->map(fn (int $present): int => $present * 2));
        assertType('int', $option->fold(fn (): int => 0, fn (int $present): int => $present));

        $validation = $condition ? Validation::valid($value) : Validation::invalid('bad');
        assertType('int', $validation->fold(fn (array $errors): int => 0, fn (int $valid): int => $valid));
        $validation->fold(
            function (array $errors): int {
                assertType("list<'bad'>", $errors);

                return 0;
            },
            fn (int $valid): int => $valid,
        );

        $try = $condition ? new Success($value) : new Failure(new \RuntimeException('failed'));
        assertType('int', $try->fold(fn (\Throwable $error): int => 0, fn (int $success): int => $success));
    }

    /**
     * Callback parameters bound to other arguments of the call are left to PHPStan.
     */
    public function boundByArguments(bool $condition, int $value): void
    {
        $try = $condition ? new Success($value) : new Failure(new \RuntimeException('failed'));
        $try->recoverFrom(\LogicException::class, function (\LogicException $error): int {
            assertType('LogicException', $error);

            return 0;
        });

        $validation = $condition ? Validation::valid($value) : Validation::invalid('bad');
        $validation->combine(Validation::valid('x'), function (int $left, string $right): string {
            assertType("'x'", $right);

            return $right;
        });
    }

    public function edges(bool $condition, int $value): void
    {
        $nullable = $condition ? Option::some($value) : ($value > 0 ? Option::none() : null);
        $nullable?->map(function (int $present): int {
            assertType('int', $present);

            return $present;
        });

        $option = $condition ? Option::some($value) : Option::none();
        assertType("'none'|int", $option->getOrElse('none'));

        $ambiguous = $condition ? Option::some($value) : ($value > 0 ? Option::some('text') : Option::none());
        $ambiguous->map(function (int|string $present): int {
            assertType("'text'|int", $present);

            return 1;
        });
    }
}
