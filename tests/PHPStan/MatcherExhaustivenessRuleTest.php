<?php

declare(strict_types=1);

namespace Optio\Tests\PHPStan;

use Optio\PHPStan\MatcherExhaustivenessRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<MatcherExhaustivenessRule>
 */
final class MatcherExhaustivenessRuleTest extends RuleTestCase
{
    public function testReportsGetOnChainsThatDoNotCoverEveryVariant(): void
    {
        $this->analyse([__DIR__.'/data/matcher-exhaustiveness.php'], [
            ['Matcher is not exhaustive: Optio\Control\Option\None is not covered. Add case() for it or default().', 73],
            ['Matcher is not exhaustive: Optio\Tests\PHPStan\Data\Exhaustiveness\OpenShape~Optio\Tests\PHPStan\Data\Exhaustiveness\Triangle is not covered. Add case() for it or default().', 85],
            ['Matcher is not exhaustive: mixed~Optio\Tests\PHPStan\Data\Exhaustiveness\Triangle is not covered. Add case() for it or default().', 92],
            ['Matcher is not exhaustive: mixed is not covered. Add case() for it or default().', 94],
            ['Matcher is not exhaustive: Optio\Control\Option<int> is not covered. Add case() for it or default().', 98],
            ['Matcher is not exhaustive: int is not covered. Add case() for it or default().', 101],
            ['Matcher is not exhaustive: Optio\Tests\PHPStan\Data\Exhaustiveness\SecondBranch is not covered. Add case() for it or default().', 140],
            ['Matcher is not exhaustive: Optio\Tests\PHPStan\Data\Exhaustiveness\FirstBranch|Optio\Tests\PHPStan\Data\Exhaustiveness\Leaf is not covered. Add case() for it or default().', 143],
        ]);
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__.'/../../extension.neon'];
    }

    protected function getRule(): Rule
    {
        return new MatcherExhaustivenessRule();
    }
}
