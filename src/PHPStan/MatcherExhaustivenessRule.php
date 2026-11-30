<?php

declare(strict_types=1);

namespace Optio\PHPStan;

use Optio\Value\Matcher;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\NeverType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\VerbosityLevel;

/**
 * Reports Matcher::get() on a chain that neither covers every variant of the value nor has a default().
 *
 * @implements Rule<MethodCall>
 */
final class MatcherExhaustivenessRule implements Rule
{
    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier || $node->name->toLowerString() !== 'get') {
            return [];
        }

        $receiverType = $scope->getType($node->var);
        if (!(new ObjectType(Matcher::class))->isSuperTypeOf($receiverType)->yes()) {
            return [];
        }

        $remaining = $receiverType->getTemplateType(Matcher::class, 'TRemaining');
        if ($remaining instanceof NeverType) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'Matcher is not exhaustive: %s is not covered. Add case() for it or default().',
                $remaining->describe(VerbosityLevel::typeOnly()),
            ))->identifier('optio.matcherNotExhaustive')->build(),
        ];
    }
}
