<?php

declare(strict_types=1);

namespace Optio\PHPStan;

use Optio\Value\Matcher;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\NeverType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\VerbosityLevel;

/**
 * Reports Matcher::case() whose class cannot be the type of what is still uncovered: already
 * matched by an earlier case(), or never a type of the value at all.
 *
 * Once nothing is left uncovered the rule stays silent: a remaining type of never also follows
 * default(), and a case() registered after default() is still checked first at runtime.
 *
 * @implements Rule<MethodCall>
 */
final class MatcherUnreachableCaseRule implements Rule
{
    public function __construct(
        private readonly ReflectionProvider $reflectionProvider,
    ) {
    }

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier || $node->name->toLowerString() !== 'case') {
            return [];
        }

        $args = $node->getArgs();
        if ($args === []) {
            return [];
        }

        $receiverType = $scope->getType($node->var);
        if (!(new ObjectType(Matcher::class))->isSuperTypeOf($receiverType)->yes()) {
            return [];
        }

        $matchedClass = MatchedClass::of($scope->getType($args[0]->value), $this->reflectionProvider);
        if ($matchedClass === null) {
            return [];
        }

        $remaining = $receiverType->getTemplateType(Matcher::class, 'TRemaining');
        if ($remaining instanceof NeverType) {
            return [];
        }

        if (!TypeCombinator::intersect($remaining, new ObjectType($matchedClass)) instanceof NeverType) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'Matcher case() for %s can never match: the remaining value type is %s.',
                $matchedClass,
                $remaining->describe(VerbosityLevel::precise()),
            ))->identifier('optio.matcherUnreachableCase')->build(),
        ];
    }
}
