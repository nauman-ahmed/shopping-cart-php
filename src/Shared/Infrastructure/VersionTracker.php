<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure;

use WeakMap;

/**
 * Optimistic locking WITHOUT putting a "version" field in the domain objects.
 * The repository remembers which version each loaded object had.
 * WeakMap: when an object is no longer used, its entry disappears by itself.
 */
final class VersionTracker
{
    /** @var WeakMap<object, int> */
    private WeakMap $versions;

    public function __construct()
    {
        $this->versions = new WeakMap();
    }

    public function remember(object $aggregate, int $version): void
    {
        $this->versions[$aggregate] = $version;
    }

    /** null = this object was never loaded or saved, so it's new */
    public function versionOf(object $aggregate): ?int
    {
        return $this->versions[$aggregate] ?? null;
    }
}
