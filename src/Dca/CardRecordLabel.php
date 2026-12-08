<?php

declare(strict_types=1);

namespace DiamondsNetwork\MenuCardBundle\Dca;

use Contao\DataContainer;

/**
 * Backend list label of a card: title followed by the free-text validity in
 * brackets, e.g. "Frühjahr-Sommer (ab 1. März – bis 30. Juni)". The brackets are
 * omitted if neither validity text is set.
 */
class CardRecordLabel
{
    public static function render(array $row, string $label, DataContainer $dc, array $args = []): string
    {
        $title = self::escape((string) ($row['title'] ?? ''));

        $validity = array_filter([
            trim((string) ($row['validFrom'] ?? '')),
            trim((string) ($row['validUntil'] ?? '')),
        ], static fn (string $value): bool => '' !== $value);

        if (!$validity) {
            return $title;
        }

        return $title.' <span class="tl_gray">('.self::escape(implode(' – ', $validity)).')</span>';
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}
