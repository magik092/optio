<?php

declare(strict_types=1);

namespace Optio\PHPStan;

use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\UnionType;

/**
 * Subtracts a matched class from the uncovered part of a Matcher's value type.
 *
 * PHPStan collapses a sealed type once one variant is removed (Option<int> without Some is None),
 * but not inside a nested sealed hierarchy: Tree without FirstBranch stays "Tree~FirstBranch", and
 * removing Branch from that changes nothing. After every removal, a sealed type that no longer
 * covers all of its allowed subtypes is therefore spelled out as the subtypes it still covers.
 */
final class RemainingType
{
    public static function without(Type $remaining, string $matchedClass): Type
    {
        return self::expand(TypeCombinator::remove($remaining, new ObjectType($matchedClass)));
    }

    private static function expand(Type $type): Type
    {
        $members = [];
        foreach ($type instanceof UnionType ? $type->getTypes() : [$type] as $member) {
            $members[] = self::expandMember($member);
        }

        return TypeCombinator::union(...$members);
    }

    private static function expandMember(Type $member): Type
    {
        $variants = self::variantsWithin($member, $member);

        return $variants === null ? $member : TypeCombinator::union(...$variants);
    }

    /**
     * The allowed subtypes of a sealed $candidate that $context can still hold (recursing into
     * sealed ones it holds only partly), or null when $candidate is not sealed or no subtype has
     * been ruled out, i.e. nothing needs spelling out.
     *
     * @return list<Type>|null
     */
    private static function variantsWithin(Type $candidate, Type $context): ?array
    {
        $classReflections = $candidate->getObjectClassReflections();
        $allowedSubTypes = count($classReflections) === 1 ? $classReflections[0]->getAllowedSubTypes() : null;
        if ($allowedSubTypes === null) {
            return null;
        }

        $variants = [];
        $narrowed = false;
        foreach ($allowedSubTypes as $allowedSubType) {
            $held = $context->isSuperTypeOf($allowedSubType);
            if ($held->no()) {
                $narrowed = true;
                continue;
            }

            $variant = TypeCombinator::intersect($candidate, $allowedSubType);
            $subVariants = $held->yes() ? null : self::variantsWithin($allowedSubType, $context);
            if ($subVariants === null) {
                $variants[] = $variant;
                continue;
            }

            $narrowed = true;
            array_push($variants, ...$subVariants);
        }

        return $narrowed ? $variants : null;
    }
}
