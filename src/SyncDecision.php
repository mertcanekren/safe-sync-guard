<?php

declare(strict_types=1);

namespace SafeSyncGuard;

/**
 * Result of SyncGuard::evaluate(): what would change and whether it is safe.
 */
final class SyncDecision
{
    /** @var bool */
    private $safe;

    /** @var string[] */
    private $reasons;

    /** @var array<int|string> */
    private $toAdd;

    /** @var array<int|string> */
    private $toDelete;

    /** @var array<int|string> */
    private $toKeep;

    /**
     * @author Mertcan Ekren <mertcanekren@gmail.com>
     * @param bool              $safe     True when no rule was broken.
     * @param string[]          $reasons  Why the sync was blocked; empty when safe.
     * @param array<int|string> $toAdd    Ids only in the remote list.
     * @param array<int|string> $toDelete Ids only in the local list.
     * @param array<int|string> $toKeep   Ids in both lists.
     */
    public function __construct(bool $safe, array $reasons, array $toAdd, array $toDelete, array $toKeep)
    {
        $this->safe = $safe;
        $this->reasons = $reasons;
        $this->toAdd = $toAdd;
        $this->toDelete = $toDelete;
        $this->toKeep = $toKeep;
    }

    /**
     * @author Mertcan Ekren <mertcanekren@gmail.com>
     * @return bool True when the sync may delete items.
     */
    public function isSafe(): bool
    {
        return $this->safe;
    }

    /**
     * @author Mertcan Ekren <mertcanekren@gmail.com>
     * @return string[] Human readable reasons the sync was blocked.
     */
    public function reasons(): array
    {
        return $this->reasons;
    }

    /**
     * @author Mertcan Ekren <mertcanekren@gmail.com>
     * @return array<int|string> Ids to insert. Keys of numeric ids come back as int.
     */
    public function toAdd(): array
    {
        return $this->toAdd;
    }

    /**
     * @author Mertcan Ekren <mertcanekren@gmail.com>
     * @return array<int|string> Ids to delete. Only act on these when isSafe() is true.
     */
    public function toDelete(): array
    {
        return $this->toDelete;
    }

    /**
     * @author Mertcan Ekren <mertcanekren@gmail.com>
     * @return array<int|string> Ids present on both sides.
     */
    public function toKeep(): array
    {
        return $this->toKeep;
    }
}
