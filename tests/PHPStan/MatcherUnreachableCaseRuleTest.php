<?php

declare(strict_types=1);

namespace Optio\Tests\PHPStan;

use Optio\PHPStan\MatcherUnreachableCaseRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<MatcherUnreachableCaseRule>
 */
final class MatcherUnreachableCaseRuleTest extends RuleTestCase
{
    public function testReportsCasesThatCanNeverMatch(): void
    {
        $this->analyse([__DIR__.'/data/matcher-unreachable-case.php'], [
            ['Matcher case() for Optio\Control\Option\Some can never match: the remaining value type is Optio\Control\Option\None.', 20],
            ['Matcher case() for DateTime can never match: the remaining value type is Optio\Control\Option<int>.', 21],
        ]);
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__.'/../../extension.neon'];
    }

    protected function getRule(): Rule
    {
        return new MatcherUnreachableCaseRule(self::createReflectionProvider());
    }
}
