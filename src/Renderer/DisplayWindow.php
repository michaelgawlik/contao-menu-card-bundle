<?php

declare(strict_types=1);

namespace DiamondsNetwork\MenuCardBundle\Renderer;

use Symfony\Component\HttpFoundation\Response;

/**
 * Time-controlled display ("Anzeigen ab/bis") for rows with a start and a stop
 * timestamp column, the same semantics as Contao uses for pages and articles.
 */
final class DisplayWindow
{
    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array{visible: list<array<string, mixed>>, change_at: list<int>}
     *
     * "change_at" holds the timestamps at which the set of visible rows changes by itself.
     */
    public static function filter(array $rows, string $startField, string $stopField, int $realNow): array
    {
        $now = intdiv($realNow, 60) * 60; // Contao rounds to the minute

        $visible = [];
        $changeAt = [];

        foreach ($rows as $row) {
            $start = '' === (string) ($row[$startField] ?? '') ? null : (int) $row[$startField];
            $stop = '' === (string) ($row[$stopField] ?? '') ? null : (int) $row[$stopField];

            if (null !== $start && $start > $now) {
                $changeAt[] = $start;
                continue;
            }

            if (null !== $stop) {
                if ($stop <= $now) {
                    continue;
                }

                $changeAt[] = $stop;
            }

            $visible[] = $row;
        }

        return ['visible' => $visible, 'change_at' => $changeAt];
    }

    /**
     * Seconds until the earliest change, or null if the set never changes by itself.
     *
     * @param list<int> $changeAt
     */
    public static function maxAge(array $changeAt, int $realNow): int|null
    {
        return $changeAt ? max(1, min($changeAt) - $realNow) : null;
    }

    /**
     * Never let a cached page outlive the moment a card appears or disappears.
     */
    public static function limitSharedMaxAge(Response $response, int|null $maxAge): void
    {
        if (null === $maxAge) {
            return;
        }

        $current = $response->headers->getCacheControlDirective('s-maxage');

        $response->setSharedMaxAge(null === $current ? $maxAge : min((int) $current, $maxAge));
    }
}
