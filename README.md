# Optio

Immutable, monadic functional programming for PHP 8.1+, inspired by [Vavr](https://www.vavr.io/).

Optio is a spiritual successor to `munusphp/munus` (itself inspired by Vavr,
formerly Javaslang), rebuilt from scratch around real hash-based collections
(a HAMT, not a linear-scan array) and PHPStan `level: max` as the enforced
type guarantee rather than a best-effort one. Optio is for PHP developers
who want functional idioms — `Option` instead of `null`, `Either`/`TryTo`/
`Validation` instead of exceptions as control flow, immutable collections
instead of defensive copying.

## Requirements

PHP 8.1 or newer. Optio relies on `readonly` properties, `enum`, `match`
and first-class callable syntax, all used to keep the implementation
immutable and expressive.

## Installation

```bash
composer require magik092/optio
```

## Monads

### Option

Makes absence explicit instead of relying on `null`.

```php
use Optio\Control\Option;

$name = Option::of($_GET['name'] ?? null)   // null -> None, otherwise Some
    ->map(fn (string $n): string => trim($n))
    ->filter(fn (string $n): bool => $n !== '')
    ->getOrElse('anonymous');
```

For static analysis, `Option::of()` is typed `Option<T>` (`Option<never>` for
a `null` literal), so PHPStan checks the callbacks chained after it. Use
`Option::some()` when you need the `Some<T>` type itself.

An `Option` is also a collection of 0 or 1 elements: it is iterable and
`toArray()` returns `[]` or `[$value]`, so optional sources can be spread
into a list.

```php
Option::some(5)->toArray();                  // [5]
[...Option::some(1), ...Option::none()];     // [1]

// the closure runs only when the condition holds
Option::when($user->isAdmin(), fn (): array => loadAuditLog());
```

### Either

Right-biased: `map`/`flatMap` operate on `Right`, `Left` (conventionally an
error) passes through unchanged.

```php
use Optio\Control\Either;

$message = Either::right(10)
    ->map(fn (int $n): int => $n * 2)
    ->fold(
        fn (string $error): string => "error: {$error}",
        fn (int $value): string => "ok: {$value}",
    );
// "ok: 20"
```

### TryTo

Wraps a computation that may throw. Exceptions thrown inside `map`/`flatMap`
are caught automatically and turned into a `Failure`.

```php
use Optio\Control\TryTo;

$value = TryTo::run(fn (): int => intdiv(10, 0))
    ->recover(fn (\Throwable $e): int => 0)
    ->fold(
        fn (\Throwable $e): string => 'failure',
        fn (int $v): string => "value: {$v}",
    );
// "value: 0"
```

`recoverFrom()` recovers only from a given exception type (subclasses and
interfaces included); any other `Failure` passes through. `get()` returns the
value or rethrows the original exception.

```php
$content = TryTo::run(fn (): array => json_decode($body, true, flags: JSON_THROW_ON_ERROR))
    ->recoverFrom(\JsonException::class, fn (): array => [])
    ->get(); // [] for invalid JSON; any other exception is rethrown as-is
```

### Validation

Like `Either`, but built for accumulating errors instead of failing fast —
useful for validating several form/DTO fields at once and reporting every
problem, not just the first one.

```php
use Optio\Control\Validation;

$email = Validation::valid('a@b.com');
$age = Validation::invalid('age must be a number');

$result = $email->combine($age, fn (string $e, int $a): array => [$e, $a])
    ->fold(
        fn (array $errors): string => 'errors: ' . implode(', ', $errors),
        fn (array $v): string => 'ok',
    );
// "errors: age must be a number"
```

### Lazy

A memoized computation: the supplier runs at most once, on the first `get()`.

```php
use Optio\Control\Lazy;

$lazy = Lazy::of(function (): int {
    echo "computing...\n";
    return 42;
});

$lazy->get(); // prints "computing...", returns 42
$lazy->get(); // returns 42, no recomputation
```

Conversions between monads (`toOption()`, `toEither()`, `toTryTo()`) are
always explicit method calls — a chain never silently jumps from one monad
type to another.

## Collections

### HashMap and HashSet

Both are backed by a real HAMT (Hash Array Mapped Trie, 32-way branching,
path copying) — not a linear array scan. Mutating operations (`put`, `add`,
`remove`) return a new, structurally-shared instance in `O(log32 n)`, they
never copy the whole structure.

```php
use Optio\Collection\HashMap;
use Optio\Collection\HashSet;

$map = HashMap::empty()
    ->put('a', 1)
    ->put('b', 2);

$map->get('a')->getOrElse(0); // 1
$map->length();               // 2

$roles = HashSet::of('admin', 'editor')->add('viewer');
$roles->contains('viewer'); // true
```

Custom objects can be used as keys/elements as long as they implement
`Optio\Value\Hashable`.

Objects that can't (or shouldn't) implement `Hashable` can instead supply a
`Hasher` — a plain closure the collection remembers and uses for every
subsequent operation, instead of requiring the object to know how to hash
itself:

```php
final class Person
{
    public function __construct(
        public readonly string $name,
        public readonly int $age,
    ) {
    }
}

$hasher = fn (Person $p): string => $p->name.':'.$p->age;

$people = HashSet::ofHashed(
    $hasher,
    new Person('Karol', 33),
    new Person('Karol', 33), // deduplicated — same hash
);
$people->length(); // 1
```

`filter()` and `HashMap::keys()` carry the hasher forward (the element/key
type doesn't change); `map()` resets it to the default `Hashable`-based
hashing, since the mapped type might be different — use `mapHashed()`
instead to supply a new hasher for the mapped type in one step.

`merge()` combines two instances of the same collection into a new one.
`HashMap::merge()` takes an optional callback to resolve key conflicts —
without one, the argument's value wins:

```php
$defaults = HashMap::empty()->put('timeout', 30)->put('retries', 3);
$overrides = HashMap::empty()->put('timeout', 60);

$defaults->merge($overrides)->get('timeout')->getOrElse(0); // 60 — $overrides wins

$defaults->merge($overrides, fn (int $left, int $right): int => $left + $right)
    ->get('timeout')->getOrElse(0); // 90 — callback invoked only for the shared key

$roles = HashSet::of('admin', 'editor')->merge(HashSet::of('editor', 'viewer'));
$roles->length(); // 3 — plain union, no duplicates
```

Insertion during `merge()` always uses the receiver's `Hasher` (if any) —
the argument's `Hasher`, if different, is ignored.

`HashMap`, `HashSet`, `Vector` and `LinkedList` all support `sliding()`/
`grouped()`, chunking the collection into a `Vector` of same-type windows:

```php
$map = HashMap::empty()->put('a', 1)->put('b', 2)->put('c', 3);

$map->grouped(2)->length(); // 2 windows — window membership follows hash order, not insertion order
```

### LinkedHashMap and LinkedHashSet

`LinkedHashMap`/`LinkedHashSet` iterate in insertion order — unlike
`HashMap`/`HashSet`, whose order follows their HAMT's internal layout.
They share the same `Hasher`/`merge()` API:

```php
use Optio\Collection\LinkedHashMap;
use Optio\Collection\LinkedHashSet;

$audit = LinkedHashMap::empty()
    ->put('created', 'user-1')
    ->put('approved', 'user-2');

$audit->toArray(); // [Tuple2('created', 'user-1'), Tuple2('approved', 'user-2')] — in this order

$roles = LinkedHashSet::of('viewer', 'editor')->add('admin');
$roles->toArray(); // ['viewer', 'editor', 'admin']
```

Re-inserting a previously-removed key/element moves it to the **end**,
not back to its old position — the same rule `java.util.LinkedHashMap`
and Vavr's `LinkedHashMap` follow. `sliding()`/`grouped()`'s window order
is also insertion order here (unlike on `HashMap`/`HashSet`, where it is
unspecified) — this is the whole point of reaching for these classes.

### Vector and LinkedList

`Vector` is an indexed sequence backed by a 32-way branching trie with
path-copying, giving O(log32 n) `get`/`update`/`append`. `LinkedList` is a classic
immutable Cons/Nil chain with O(1) `prepend`/`head`/`tail`. Use `Vector`
when you need indexed access or append; use `LinkedList` when you need
O(1) prepend/head/tail instead.

```php
use Optio\Collection\Vector;

$vector = Vector::of(1, 2, 3)->append(4);
$vector->get(3);   // 4
$vector->length(); // 4
```

```php
use Optio\Collection\LinkedList;

$list = LinkedList::of(1, 2, 3)->prepend(0);
$list->head();     // 0
$list->toArray();  // [0, 1, 2, 3]
```

`distinct()` and `distinctBy()` (on both `Vector` and `LinkedList`) drop
duplicates and keep the first occurrence, in order. Equality is strict
(`===`) and keys must be hashable (int/string/bool/float or `Hashable`).
For other values, such as arrays, give a key extractor.

```php
Vector::of(3, 1, 3, 2)->distinct()->toArray();                 // [3, 1, 2]
Vector::of([1], [2], [1])->distinctBy(json_encode(...))->toArray(); // [[1], [2]]
```

### Tuple

`Tuple0` through `Tuple8`, accessed either positionally (`ArrayAccess`) or
via generated named methods.

```php
use Optio\Tuple;

$pair = Tuple::of('x', 1);
$pair[0]; // 'x'
$pair[1]; // 1
```

### Stream

A lazy, possibly infinite sequence: elements are computed on demand, so
`map`/`filter` can be chained over infinite generators as long as the
final consumer (`take`, `toArray`, ...) stays finite.

```php
use Optio\Collection\Stream;

$stream = Stream::iterate(1, fn (int $n): int => $n + 1)
    ->filter(fn (int $n): bool => $n % 2 === 0)
    ->take(3);

$stream->toArray(); // [2, 4, 6]
```

### Matcher

Runtime pattern matching by type: dispatches to the first `case()` whose
class matches the value's actual type, falling back to `default()` if
none matches.

```php
use Optio\Control\Option\None;
use Optio\Control\Option\Some;
use Optio\Value\Matcher;

$label = Matcher::value($value)
    ->case(Some::class, fn (Some $some): string => 'present')
    ->case(None::class, fn (None $none): string => 'absent')
    ->default(fn (mixed $v): string => 'unknown')
    ->get();
```

`Matcher` is generic for static analysis. `get()` returns the union of the
handlers' return types instead of `mixed`: here `string`, or
`'present'|'absent'|'unknown'` with PHPStan's bleedingEdge.
A `case()` handler must accept the class it is registered for, so
`case(Some::class, fn (None $none) => …)` is reported.

#### PHPStan extension

Optio ships a PHPStan extension that also tracks which variants of the
value are still uncovered. It is opt-in. Add it to your `phpstan.neon`:

```neon
includes:
    - vendor/magik092/optio/extension.neon
```

With the extension enabled, PHPStan reports:

- `get()` on a chain without `default()` that does not cover every
  variant of the value (`optio.matcherNotExhaustive`);
- a `case()` whose class cannot match what is still uncovered, because an
  earlier `case()` already took it or it is not a type of the value at all
  (`optio.matcherUnreachableCase`).

```php
/** @param Option<int> $option */
function describe(Option $option): string
{
    return Matcher::value($option)
        ->case(Some::class, fn (Some $some): string => 'present')
        ->get(); // Matcher is not exhaustive: Optio\Control\Option\None is not covered.
}
```

`Option`, `Either`, `TryTo` and `Validation` declare their two variants
with `@phpstan-sealed`, so two `case()` calls cover them without
`default()`. For your own types, use `@phpstan-sealed` on the parent
class or interface. Final classes and enums (matched as a whole class) are
covered by their own `case()`. Any other type, including interfaces,
non-final classes without `@phpstan-sealed`, scalars and `mixed`, needs
`default()`. On a PHPStan version without `@phpstan-sealed` support,
optio's own types count as open as well.

A `case()` is only taken into account when its class is a single class
name known to PHPStan, such as `Some::class`. With a `class-string`
variable, nothing counts as covered. A `case()` placed after every
variant is already covered is not reported.

The extension also types callbacks on a union of variants built by hand,
such as `$ok ? Either::right($value) : Either::left($error)`. Without it,
PHPStan types the parameter of a callback passed to `map()`, `fold()` and
similar methods on such a union as `never`, so it does not check the
callback body. With the extension, the parameter gets the value type
(`int` for the right side above). One gap remains: a callback whose
parameter type does not match the value, such as `fn (string $x)` for an
`int`, is not reported on such a union.

#### Static analysis changes

These apply with or without the extension:

- The `default()` handler receives whatever is still uncovered. Without
  the extension, that is the full value type, so a narrowly typed handler
  such as `default(fn (None $none) => …)` on an `Option` is reported.
  Accept the value's type, or enable the extension.
- Because `Option`, `Either`, `TryTo` and `Validation` are sealed, PHPStan
  knows that `$option instanceof Some` and `$option instanceof None` are
  the only possibilities. A defensive fallback after checking both (an
  `else` branch that throws, or a third `match` arm) is reported as
  unreachable.
- A `Matcher` type without type arguments (in a property, parameter or
  return type) is reported at level 6 and above. Write
  `Matcher<Option<int>, string>` or similar.
- `Option::of()` is typed `Option<T>`, not `Some<T>` or `None`. Code that
  passes `Option::of(5)` where a `Some<int>` is expected, or matches it with
  `case(Some::class, …)` alone, is now reported. Use `Option::some()`
  there.
- `Validation::valid()` and `Validation::invalid()` return `Valid<T>` and
  `Invalid<E>` (subtypes of the `Validation` types they returned before).

### Future / Promise

`Future::of()` runs its closure eagerly and synchronously — the computation
finishes before the call returns — so `map`/`flatMap` compose the *result*
of a computation the way `TryTo` does, but with `onSuccess`/`onFailure`/
`onComplete` callbacks. Optio's `Future` has no real concurrency: it is
eager, single-threaded and backed by no event loop, unless it is instead
obtained from `Promise::make()`, a writable handle whose `success()`/
`failure()` complete the associated (initially pending) `Future` exactly
once, typically from callback-based code that doesn't itself produce a
`Future`.

```php
use Optio\Control\Future;
use Optio\Control\Promise;

$future = Future::of(fn (): int => 2 + 2)->map(fn (int $n): int => $n * 10);
$future->get(); // 40

$promise = Promise::make();
$pending = $promise->future();
$pending->isCompleted(); // false
$promise->success(42);
$pending->get(); // 42
```

## Philosophy

Everything here is immutable — operations return new instances rather than
mutating in place — and every monadic method is fully generic
(`@template`/`@template-covariant`) so PHPStan `level: max` catches type
mistakes, like a `flatMap` callback returning the wrong type, at analysis
time instead of at runtime. PHP has no higher-kinded types, so this only
gets you so far: `flatMap` takes a typed `\Closure` instead of a bare
`callable` because that's as close as PHP's type system gets, and the
guarantee is entirely static — there's no `assert()` backstop checking
things at runtime.

## Examples

The [`examples/`](examples/) directory has complete, runnable scripts that
go beyond the snippets above:

- `01_registration_pipeline.php` — validating and registering a user with
  `Validation`, `Either` and `HashMap`/`HashSet`.
- `02_event_ledger.php` — an append-only event ledger built on immutable
  collections.
- `03_recommendations.php` — a small recommendation engine composing
  `Option`, `HashMap` and `HashSet`.
- `04_benchmark_vs_munus.php` — measures `HashMap`'s O(log32 n) put/get
  against munusphp/munus's O(n) linear-scan `Map`.
- `05_hasher_without_hashable.php` — using `Hasher` to hash/dedupe plain
  objects that don't implement `Hashable`.
- `06_vector_basics.php` — `Vector` as a duplicate-preserving, ordered
  sequence, contrasted with `HashSet`'s deduplication.
- `07_merge_basics.php` — combining `HashMap`/`HashSet` with `merge()`:
  overrides, conflict resolution via callback, unions, and how a custom
  `Hasher` interacts with merging.
- `08_linked_hash_collections.php` — `LinkedHashMap`/`LinkedHashSet` as
  insertion-order-preserving collections: a recently-viewed-products
  tracker showing order preservation, the remove-then-reinsert-moves-to-
  the-end rule, and `merge()`'s resulting order.

Run any of them with `php examples/01_registration_pipeline.php`.

## License

MIT — see [`LICENSE`](LICENSE).

## Acknowledgements

- [Vavr](https://www.vavr.io/) — the library Optio's API is modeled on.
- [munusphp/munus](https://github.com/munusphp/munus) — the PHP port Optio
  succeeds; several ideas (the `Tuple` generator, the overall shape of the
  Control layer) are carried over directly.
- [freyr/monadic](https://github.com/freyr/monadic) — inspiration for
  modeling each ADT as an abstract base with sealed `final` variant
  subclasses (`Some`/`None`, `Left`/`Right`), the pattern used throughout
  Optio's Control layer.
