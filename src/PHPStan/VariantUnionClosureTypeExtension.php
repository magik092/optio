<?php

declare(strict_types=1);

namespace Optio\PHPStan;

use Optio\Control\Either;
use Optio\Control\Option;
use Optio\Control\TryTo;
use Optio\Control\Validation;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ParameterReflection;
use PHPStan\Type\MethodParameterClosureTypeExtension;
use PHPStan\Type\NeverType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\UnionType;

/**
 * Types callbacks passed to methods of a union of Option/Either/TryTo/Validation variants
 * (e.g. `$c ? Either::left($e) : Either::right($v)`).
 *
 * The variant without a value (None, Left for the right side, ...) takes Closure(never). On a union
 * PHPStan intersects the members' callback parameter types, so the callback would get never and its
 * body would not be checked. This gives PHPStan the callback types of the members that can call it.
 */
final class VariantUnionClosureTypeExtension implements MethodParameterClosureTypeExtension
{
    private const ROOTS = [Option::class, Either::class, TryTo::class, Validation::class];

    public function isMethodSupported(MethodReflection $methodReflection, ParameterReflection $parameter): bool
    {
        if (!$parameter->getType()->isCallable()->yes()) {
            return false;
        }

        $class = $methodReflection->getDeclaringClass();
        foreach (self::ROOTS as $root) {
            if ($class->is($root)) {
                return true;
            }
        }

        return false;
    }

    public function getTypeFromMethodCall(
        MethodReflection $methodReflection,
        MethodCall $methodCall,
        ParameterReflection $parameter,
        Scope $scope,
    ): ?Type {
        $receiver = $scope->getType($methodCall->var);
        if (!$receiver instanceof UnionType) {
            return null;
        }

        $callbackTypes = [];
        foreach ($receiver->getTypes() as $member) {
            $callbackType = self::callbackType($member, $methodReflection->getName(), $parameter->getName(), $scope);
            if ($callbackType === null) {
                return null;
            }
            if (self::takesNever($callbackType, $scope)) {
                continue;
            }
            if (self::hasUnresolvedParameter($callbackType, $scope)) {
                // e.g. recoverFrom()'s E, resolved by PHPStan from the other arguments
                return null;
            }
            $callbackTypes[] = $callbackType;
        }

        return $callbackTypes === [] ? null : TypeCombinator::union(...$callbackTypes);
    }

    private static function callbackType(Type $member, string $methodName, string $parameterName, Scope $scope): ?Type
    {
        if (!$member->hasMethod($methodName)->yes()) {
            return null;
        }

        foreach ($member->getMethod($methodName, $scope)->getVariants() as $variant) {
            foreach ($variant->getParameters() as $memberParameter) {
                if ($memberParameter->getName() === $parameterName) {
                    return $memberParameter->getType()->isCallable()->yes() ? $memberParameter->getType() : null;
                }
            }
        }

        return null;
    }

    /**
     * The callback of a variant that never calls it: a parameter typed never, or a list of never
     * (Validation's errors on Valid).
     */
    private static function takesNever(Type $callbackType, Scope $scope): bool
    {
        foreach ($callbackType->getCallableParametersAcceptors($scope) as $acceptor) {
            foreach ($acceptor->getParameters() as $callbackParameter) {
                $type = $callbackParameter->getType();
                if ($type instanceof NeverType) {
                    return true;
                }
                if ($type->isList()->yes() && $type->getIterableValueType() instanceof NeverType) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function hasUnresolvedParameter(Type $callbackType, Scope $scope): bool
    {
        foreach ($callbackType->getCallableParametersAcceptors($scope) as $acceptor) {
            foreach ($acceptor->getParameters() as $callbackParameter) {
                if ($callbackParameter->getType()->hasTemplateOrLateResolvableType()) {
                    return true;
                }
            }
        }

        return false;
    }
}
