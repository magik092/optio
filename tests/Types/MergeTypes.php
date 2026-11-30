<?php

declare(strict_types=1);

namespace Optio\Tests\Types;

use Optio\Collection\HashMap;
use Optio\Collection\LinkedHashMap;

use function PHPStan\Testing\assertType;

/**
 * Checked by PHPStan only (never executed): guards the types inferred for merge().
 */
final class MergeTypes
{
    /**
     * @param HashMap<string, int>    $ints
     * @param HashMap<string, string> $strings
     */
    public function hashMap(HashMap $ints, HashMap $strings): void
    {
        $literalInts = HashMap::empty()->put('a', 2)->put('c', 100);
        $literalStrings = HashMap::empty()->put('z', 'txt');

        assertType('Optio\Collection\HashMap<string, int>', $ints->merge($ints));
        assertType('Optio\Collection\HashMap<string, int>', $ints->merge($ints, fn (int $l, int $r): int => $l + $r));
        assertType('Optio\Collection\HashMap<string, int>', $ints->merge($literalInts, fn (int $l, int $r): int => $l + $r));
        assertType('Optio\Collection\HashMap<string, int>', $ints->merge($ints, fn ($l, $r) => $r));
        assertType('Optio\Collection\HashMap<string, int|string>', $ints->merge($strings, fn (int|string $l, string $r): string => $r));
        assertType('Optio\Collection\HashMap<string, \'txt\'|int>', $ints->merge($literalStrings, fn (int|string $l, string $r): string => $r));
        assertType('Optio\Collection\HashMap<string, int|string>', $ints->merge($strings, fn ($l, $r) => $r));
    }

    /**
     * @param LinkedHashMap<string, int>    $ints
     * @param LinkedHashMap<string, string> $strings
     */
    public function linkedHashMap(LinkedHashMap $ints, LinkedHashMap $strings): void
    {
        $literalInts = LinkedHashMap::empty()->put('a', 2)->put('c', 100);

        assertType('Optio\Collection\LinkedHashMap<string, int>', $ints->merge($ints));
        assertType('Optio\Collection\LinkedHashMap<string, int>', $ints->merge($literalInts, fn (int $l, int $r): int => $l + $r));
        assertType('Optio\Collection\LinkedHashMap<string, int>', $ints->merge($ints, fn ($l, $r) => $r));
        assertType('Optio\Collection\LinkedHashMap<string, int|string>', $ints->merge($strings, fn ($l, $r) => $r));
    }
}
