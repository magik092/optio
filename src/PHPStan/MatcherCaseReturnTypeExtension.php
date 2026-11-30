<?php

declare(strict_types=1);

namespace Optio\PHPStan;

use Optio\Value\Matcher;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/**
 * Types Matcher::case() as Matcher<TRemaining minus the matched class, TResult|handler result>,
 * so that the type of a chain records which variants of the value are still uncovered.
 */
final class MatcherCaseReturnTypeExtension implements DynamicMethodReturnTypeExtension
{
    public function __construct(
        private readonly ReflectionProvider $reflectionProvider,
    ) {
    }

    public function getClass(): string
    {
        return Matcher::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getName() === 'case';
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): ?Type
    {
        $args = $methodCall->getArgs();
        if (count($args) < 2) {
            return null;
        }

        $handlerType = $scope->getType($args[1]->value);
        if (!$handlerType->isCallable()->yes()) {
            return null;
        }

        $receiverType = $scope->getType($methodCall->var);
        $remaining = $receiverType->getTemplateType(Matcher::class, 'TRemaining');

        $handlerResults = [];
        foreach ($handlerType->getCallableParametersAcceptors($scope) as $acceptor) {
            $handlerResults[] = $acceptor->getReturnType();
        }
        $result = TypeCombinator::union($receiverType->getTemplateType(Matcher::class, 'TResult'), ...$handlerResults);

        $matchedClass = MatchedClass::of($scope->getType($args[0]->value), $this->reflectionProvider);
        if ($matchedClass !== null) {
            $remaining = RemainingType::without($remaining, $matchedClass);
        }

        return new GenericObjectType(Matcher::class, [$remaining, $result]);
    }
}
