<?php

declare(strict_types=1);

namespace Optio\PHPStan;

use PHPStan\Type\Type;

/**
 * The class a Matcher::case() argument names, when it names exactly one. A union of class
 * names or a non-constant class-string could match several variants at runtime, so nothing
 * can be subtracted from (or reported about) the remaining type.
 */
final class MatchedClass
{
    public static function of(Type $classArgumentType): ?string
    {
        $constantStrings = $classArgumentType->getConstantStrings();

        return count($constantStrings) === 1 ? $constantStrings[0]->getValue() : null;
    }
}
