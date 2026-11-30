<?php

declare(strict_types=1);

namespace Optio\Value;

use Optio\Exception\MatchNotFoundException;
use Optio\Exception\MultipleDefaultCasesException;

/**
 * Runtime pattern matching by type: dispatches to the first case() whose
 * class matches the value's actual type, or to default() if none matches.
 *
 * TRemaining is the part of the value's type not yet covered by a case(),
 * TResult the union of the handlers' return types. Without the PHPStan
 * extension (extension.neon) TRemaining stays the full value type; with it,
 * every case() subtracts its class, and get() on a chain that has not
 * covered everything (and has no default()) is reported.
 *
 * @template-covariant TRemaining
 * @template-covariant TResult
 */
final class Matcher
{
    /**
     * @param list<array{0: class-string, 1: \Closure}> $cases
     */
    private function __construct(
        private readonly mixed $value,
        private readonly array $cases,
        private readonly ?\Closure $default,
    ) {
    }

    /**
     * @template T
     *
     * @param T $value
     *
     * @return self<T, never>
     */
    public static function value(mixed $value): self
    {
        /** @var self<T, never> $matcher */
        $matcher = new self($value, [], null);

        return $matcher;
    }

    /**
     * @template C of object
     * @template R
     *
     * @param class-string<C> $class
     * @param \Closure(C): R  $handler
     *
     * @return self<TRemaining, TResult|R>
     */
    public function case(string $class, \Closure $handler): self
    {
        /** @var self<TRemaining, TResult|R> $matcher */
        $matcher = new self($this->value, [...$this->cases, [$class, $handler]], $this->default);

        return $matcher;
    }

    /**
     * @template R
     *
     * @param \Closure(TRemaining): R $handler
     *
     * @throws MultipleDefaultCasesException if default() was already called on this chain
     *
     * @return self<never, TResult|R>
     */
    public function default(\Closure $handler): self
    {
        if ($this->default !== null) {
            throw new MultipleDefaultCasesException('Matcher::default() can only be called once per chain.');
        }

        /** @var self<never, TResult|R> $matcher */
        $matcher = new self($this->value, $this->cases, $handler);

        return $matcher;
    }

    /**
     * @throws MatchNotFoundException if no case matched and no default was registered
     *
     * @return TResult
     */
    public function get(): mixed
    {
        foreach ($this->cases as [$class, $handler]) {
            if ($this->value instanceof $class) {
                return $handler($this->value);
            }
        }

        if ($this->default !== null) {
            return ($this->default)($this->value);
        }

        throw new MatchNotFoundException(sprintf('No case matched a value of type %s and no default() was provided.', get_debug_type($this->value)));
    }
}
