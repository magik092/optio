<?php

declare(strict_types=1);

namespace Optio\PHPStan;

use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\Type;

/**
 * The class a Matcher::case() argument names, when it names exactly one known class. A union of
 * class names or a non-constant class-string could match several variants at runtime, so nothing
 * can be subtracted from (or reported about) the remaining type.
 */
final class MatchedClass
{
    public static function of(Type $classArgumentType, ReflectionProvider $reflectionProvider): ?string
    {
        $constantStrings = $classArgumentType->getConstantStrings();
        if (count($constantStrings) !== 1) {
            return null;
        }

        // instanceof accepts a leading backslash and any letter case, so normalise to the declared name.
        $className = ltrim($constantStrings[0]->getValue(), '\\');

        return $reflectionProvider->hasClass($className) ? $reflectionProvider->getClass($className)->getName() : null;
    }
}
