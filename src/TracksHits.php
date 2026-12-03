<?php

declare(strict_types=1);

namespace Kaveraa\SlugHistory;

use DateTimeImmutable;

/**
 * A store that counts the visits of each past address.
 *
 * Kept apart from Store so that a store written outside this package keeps
 * working without it.
 */
interface TracksHits
{
    /**
     * Someone followed this past address.
     */
    public function hit(string $slug, string $scope, DateTimeImmutable $at): void;

    /**
     * Deletes the entries nobody followed since this date: last visit before
     * it, or never visited and remembered before it. Returns how many were
     * deleted.
     */
    public function purgeUnused(DateTimeImmutable $before): int;
}
