<?php

declare(strict_types=1);

namespace Optio\Control\Validation;

use Optio\Control\Either;
use Optio\Control\Either\Left;
use Optio\Control\Option;
use Optio\Control\Validation;

/**
 * Validation variant holding one or more accumulated errors.
 *
 * @template-covariant E
 *
 * @extends Validation<E, never>
 */
final class Invalid extends Validation
{
    /**
     * @param list<E> $errors
     */
    public function __construct(private readonly array $errors)
    {
    }

    public function isValid(): bool
    {
        return false;
    }

    /**
     * @template U
     *
     * @param \Closure(never): U $mapper
     *
     * @return Invalid<E>
     */
    public function map(\Closure $mapper): Validation
    {
        return $this;
    }

    public function mapError(\Closure $mapper): Validation
    {
        return new self(array_map($mapper, $this->errors));
    }

    /**
     * @template FE
     * @template U
     *
     * @param \Closure(never): Validation<FE, U> $mapper
     *
     * @return Invalid<E>
     */
    public function flatMap(\Closure $mapper): Validation
    {
        return $this;
    }

    /**
     * @template U
     *
     * @param \Closure(list<E>): U $onInvalid
     * @param \Closure(never): U   $onValid
     *
     * @return U
     */
    public function fold(\Closure $onInvalid, \Closure $onValid): mixed
    {
        return $onInvalid($this->errors);
    }

    public function toEither(): Either
    {
        return new Left($this->errors);
    }

    public function toOption(): Option
    {
        return Option::none();
    }
}
