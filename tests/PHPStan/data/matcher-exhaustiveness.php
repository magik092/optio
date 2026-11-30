<?php

declare(strict_types=1);

namespace Optio\Tests\PHPStan\Data\Exhaustiveness;

use Optio\Control\Either;
use Optio\Control\Either\Left;
use Optio\Control\Either\Right;
use Optio\Control\Option;
use Optio\Control\Option\None;
use Optio\Control\Option\Some;
use Optio\Control\TryTo;
use Optio\Control\TryTo\Failure;
use Optio\Control\TryTo\Success;
use Optio\Control\Validation;
use Optio\Control\Validation\Invalid;
use Optio\Control\Validation\Valid;
use Optio\Value\Matcher;

/**
 * @phpstan-sealed Circle|Square
 */
abstract class SealedShape
{
}

final class Circle extends SealedShape
{
}

final class Square extends SealedShape
{
}

interface OpenShape
{
}

final class Triangle implements OpenShape
{
}

enum Colour
{
    case Red;
    case Green;
}

final class Cases
{
    /**
     * @param Option<int>             $option
     * @param Either<string, int>     $either
     * @param TryTo<int>              $try
     * @param Validation<string, int> $validation
     * @param class-string<Some<int>> $someClass
     */
    public function run(
        Option $option,
        Either $either,
        TryTo $try,
        Validation $validation,
        SealedShape $sealed,
        OpenShape $open,
        Colour $colour,
        Triangle $triangle,
        mixed $anything,
        string $someClass,
        Matcher $raw,
        bool $flag,
    ): void {
        Matcher::value($option)->case(Some::class, fn (Some $s): int => 1)->get();

        Matcher::value($option)->case(Some::class, fn (Some $s): int => 1)->case(None::class, fn (None $n): int => 2)->get();
        Matcher::value($either)->case(Left::class, fn (Left $l): int => 1)->case(Right::class, fn (Right $r): int => 2)->get();
        Matcher::value($try)->case(Success::class, fn (Success $s): int => 1)->case(Failure::class, fn (Failure $f): int => 2)->get();
        Matcher::value($validation)->case(Valid::class, fn (Valid $v): int => 1)->case(Invalid::class, fn (Invalid $i): int => 2)->get();

        $partial = Matcher::value($option)->case(None::class, fn (None $n): int => 1);
        $partial->case(Some::class, fn (Some $s): int => 2)->get();

        Matcher::value($sealed)->case(Circle::class, fn (Circle $c): int => 1)->case(Square::class, fn (Square $s): int => 2)->get();

        Matcher::value($open)->case(Triangle::class, fn (Triangle $t): int => 1)->get();
        Matcher::value($open)->case(Triangle::class, fn (Triangle $t): int => 1)->default(fn (OpenShape $s): int => 2)->get();

        Matcher::value($colour)->case(Colour::class, fn (Colour $c): int => 1)->get();
        Matcher::value($triangle)->case(Triangle::class, fn (Triangle $t): int => 1)->get();

        Matcher::value(5)->default(fn (int $i): int => $i)->get();
        Matcher::value($anything)->case(Triangle::class, fn (Triangle $t): int => 1)->get();

        $raw->get();

        Matcher::value($option)->case($someClass, fn (Some $s): int => 1)->default(fn (mixed $v): int => 2)->get();
        $variantClass = $flag ? Some::class : None::class;
        Matcher::value($option)->case($variantClass, fn (Some|None $v): int => 1)->get();

        // Last on purpose: with no case() the result type is never, so code after it is unreachable.
        Matcher::value(5)->get();
    }
}

/**
 * @phpstan-sealed Leaf|Branch
 */
abstract class Tree
{
}

final class Leaf extends Tree
{
}

/**
 * @phpstan-sealed FirstBranch|SecondBranch
 */
abstract class Branch extends Tree
{
}

final class FirstBranch extends Branch
{
}

final class SecondBranch extends Branch
{
}

final class MoreCases
{
    /**
     * @param Option<int> $option
     */
    public function run(Tree $tree, Option $option): void
    {
        Matcher::value($tree)->case(FirstBranch::class, fn (FirstBranch $b): int => 1)->case(Branch::class, fn (Branch $b): int => 2)->case(Leaf::class, fn (Leaf $l): int => 3)->get();
        Matcher::value($tree)->case(Leaf::class, fn (Leaf $l): int => 1)->case(FirstBranch::class, fn (FirstBranch $b): int => 2)->case(SecondBranch::class, fn (SecondBranch $b): int => 3)->get();
        Matcher::value($tree)->case(FirstBranch::class, fn (FirstBranch $b): int => 1)->case(Leaf::class, fn (Leaf $l): int => 2)->get();
        Matcher::value($tree)->case(FirstBranch::class, fn (FirstBranch $b): int => 1)->case(SecondBranch::class, fn (SecondBranch $b): int => 2)->case(Leaf::class, fn (Leaf $l): int => 3)->get();
        Matcher::value($tree)->case(Branch::class, fn (Branch $b): int => 1)->case(Leaf::class, fn (Leaf $l): int => 2)->get();
        Matcher::value($tree)->case(SecondBranch::class, fn (SecondBranch $b): int => 1)->get();

        Matcher::value($option)->case('\Optio\Control\Option\Some', fn (Some $s): int => 1)->case('optio\control\option\none', fn (None $n): int => 2)->get();
    }
}
