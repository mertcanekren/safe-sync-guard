<?php

declare(strict_types=1);

namespace SafeSyncGuard;

/**
 * Decides whether a "mirror the remote list" sync is safe to apply.
 *
 * Typical failure it prevents: a supplier API answers success=true but returns
 * an empty or truncated list, and the sync deletes every local item that is
 * "missing" from that list.
 *
 * Compatible with PHP 7.4+ and has no dependencies.
 */
final class SyncGuard
{
    /** @var int */
    private $minIncoming;

    /** @var float */
    private $maxDeleteRatio;

    /** @var float */
    private $minIncomingRatio;

    /**
     * @author Mertcan Ekren <mertcanekren@gmail.com>
     * @param int   $minIncoming      Fewer incoming items than this is treated as a broken response.
     * @param float $maxDeleteRatio   Largest share of current items one sync may delete (0.2 = 20%).
     * @param float $minIncomingRatio Smallest allowed incoming/current ratio (0.5 = list may not shrink by more than half).
     * @throws \InvalidArgumentException When a limit is out of range.
     */
    public function __construct(int $minIncoming = 1, float $maxDeleteRatio = 0.2, float $minIncomingRatio = 0.5)
    {
        if ($minIncoming < 0) {
            throw new \InvalidArgumentException('minIncoming must be 0 or greater.');
        }
        if ($maxDeleteRatio < 0.0 || $maxDeleteRatio > 1.0) {
            throw new \InvalidArgumentException('maxDeleteRatio must be between 0 and 1.');
        }
        if ($minIncomingRatio < 0.0 || $minIncomingRatio > 1.0) {
            throw new \InvalidArgumentException('minIncomingRatio must be between 0 and 1.');
        }

        $this->minIncoming = $minIncoming;
        $this->maxDeleteRatio = $maxDeleteRatio;
        $this->minIncomingRatio = $minIncomingRatio;
    }

    /**
     * Compares local and remote id lists and returns what would change plus whether it is safe.
     *
     * @author Mertcan Ekren <mertcanekren@gmail.com>
     * @param array<int|string> $currentIds    Ids that exist locally now.
     * @param array<int|string> $incomingIds   Ids the remote source returned.
     * @param int|null          $declaredTotal Total count the remote says it has (e.g. a total_count field), if any.
     * @return SyncDecision
     */
    public function evaluate(array $currentIds, array $incomingIds, ?int $declaredTotal = null): SyncDecision
    {
        $current = self::uniqueKeys($currentIds);
        $incoming = self::uniqueKeys($incomingIds);

        $toAdd = array_keys(array_diff_key($incoming, $current));
        $toDelete = array_keys(array_diff_key($current, $incoming));
        $toKeep = array_keys(array_intersect_key($current, $incoming));

        $currentCount = count($current);
        $incomingCount = count($incoming);
        $reasons = [];

        if ($incomingCount < $this->minIncoming) {
            $reasons[] = sprintf(
                'Remote returned %d items, minimum is %d. Looks like an empty or broken response.',
                $incomingCount,
                $this->minIncoming
            );
        }

        if ($declaredTotal !== null && $declaredTotal !== $incomingCount) {
            $reasons[] = sprintf(
                'Remote says it has %d items but returned %d. The response is partial.',
                $declaredTotal,
                $incomingCount
            );
        }

        if ($currentCount > 0) {
            $deleteRatio = count($toDelete) / $currentCount;
            if ($deleteRatio > $this->maxDeleteRatio) {
                $reasons[] = sprintf(
                    'Sync would delete %d of %d items (%.1f%%), limit is %.1f%%.',
                    count($toDelete),
                    $currentCount,
                    $deleteRatio * 100,
                    $this->maxDeleteRatio * 100
                );
            }

            $incomingRatio = $incomingCount / $currentCount;
            if ($incomingRatio < $this->minIncomingRatio) {
                $reasons[] = sprintf(
                    'Remote list is %.1f%% of the local list, minimum is %.1f%%. Sudden drop.',
                    $incomingRatio * 100,
                    $this->minIncomingRatio * 100
                );
            }
        }

        return new SyncDecision($reasons === [], $reasons, $toAdd, $toDelete, $toKeep);
    }

    /**
     * Turns a list of ids into a key set, so diffs stay fast on large lists.
     *
     * @author Mertcan Ekren <mertcanekren@gmail.com>
     * @param array<int|string> $ids Id list.
     * @return array<int|string, true> Ids as keys.
     */
    private static function uniqueKeys(array $ids): array
    {
        $set = [];
        foreach ($ids as $id) {
            $set[(string) $id] = true;
        }

        return $set;
    }
}
