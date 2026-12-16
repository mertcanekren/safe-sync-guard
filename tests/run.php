<?php

declare(strict_types=1);

require __DIR__ . '/../src/SyncDecision.php';
require __DIR__ . '/../src/SyncGuard.php';

use SafeSyncGuard\SyncGuard;

$failures = 0;
$count = 0;

/**
 * Minimal assertion helper so the tests need no dependency.
 *
 * @author Mertcan Ekren <mertcanekren@gmail.com>
 * @param string $name      Test name.
 * @param bool   $condition Expected to be true.
 * @return void
 */
function check(string $name, bool $condition): void
{
    global $failures, $count;
    $count++;
    if ($condition) {
        echo "ok   - {$name}\n";
        return;
    }
    $failures++;
    echo "FAIL - {$name}\n";
}

$guard = new SyncGuard();
$current = range(1, 1000);

// Normal sync: 5 removed, 3 added.
$incoming = array_merge(range(6, 1000), [1001, 1002, 1003]);
$d = $guard->evaluate($current, $incoming);
check('normal sync is safe', $d->isSafe());
check('normal sync finds 5 deletes', count($d->toDelete()) === 5);
check('normal sync finds 3 adds', count($d->toAdd()) === 3);
check('normal sync keeps 995', count($d->toKeep()) === 995);

// success=true but empty list.
$d = $guard->evaluate($current, []);
check('empty response is blocked', !$d->isSafe());
check('empty response gives reasons', count($d->reasons()) >= 1);

// Single broken record.
$d = $guard->evaluate($current, [42]);
check('one-item response is blocked', !$d->isSafe());

// Partial page: remote says 1000, sends 200.
$d = $guard->evaluate($current, range(1, 200), 1000);
check('partial response is blocked', !$d->isSafe());

// declared total matches.
$d = $guard->evaluate($current, range(1, 1000), 1000);
check('matching total is safe', $d->isSafe());

// Large delete within ratio limits but over delete limit (30% removed).
$d = $guard->evaluate($current, range(301, 1000));
check('30% delete is blocked with default 20% limit', !$d->isSafe());

// Custom limits allow it.
$loose = new SyncGuard(1, 0.5, 0.5);
$d = $loose->evaluate($current, range(301, 1000));
check('30% delete is allowed with 50% limit', $d->isSafe());

// First import: nothing local yet.
$d = $guard->evaluate([], range(1, 50));
check('first import is safe', $d->isSafe());
check('first import adds 50', count($d->toAdd()) === 50);

// Duplicate and mixed-type ids.
$d = $guard->evaluate([1, 2, 3], ['1', '2', '3', '3']);
check('string and int ids are treated the same', $d->isSafe() && count($d->toDelete()) === 0);

// Invalid config.
$threw = false;
try {
    new SyncGuard(1, 1.5);
} catch (InvalidArgumentException $e) {
    $threw = true;
}
check('invalid ratio throws', $threw);

echo "\n{$count} tests, {$failures} failed\n";
exit($failures === 0 ? 0 : 1);
