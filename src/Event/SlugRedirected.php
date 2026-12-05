<?php

declare(strict_types=1);

namespace Kaveraa\SlugHistory\Event;

/**
 * A visitor came through a past address and was sent to the current one.
 */
final class SlugRedirected
{
    public function __construct(
        /** The path that was asked for. */
        public readonly string $from,
        /** The path the visitor is sent to. */
        public readonly string $to,
        public readonly int $status,
    ) {
    }
}
