<?php

declare(strict_types=1);

namespace DiamondsNetwork\MenuCardBundle\Renderer;

use Contao\CoreBundle\Image\Studio\Studio;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Symfony\Component\HttpFoundation\Response;

/**
 * Builds the template data for a list of published menu cards of one card type.
 * Shared by the content element and the frontend module.
 */
class MenuCardListBuilder
{
    public function __construct(
        private readonly Connection $connection,
        private readonly Studio $studio,
        private readonly string $defaultLanguage,
    ) {
    }

    /**
     * @return array{cards: list<array<string, mixed>>, max_age: int|null}
     *
     * "max_age" is the number of seconds until the visible set of cards changes
     * by itself (a card starts or stops being displayed), or null if it never does.
     */
    public function build(int $cardTypeId, string $locale, mixed $imageSize = null): array
    {
        if ($cardTypeId < 1) {
            return ['cards' => [], 'max_age' => null];
        }

        $realNow = time();
        $now = intdiv($realNow, 60) * 60; // Contao rounds to the minute, like for pages/articles
        $language = $this->normalizeLanguage($locale);

        $rows = $this->connection->fetchAllAssociative(
            'SELECT * FROM tl_menu_card WHERE type = ? AND published = 1 ORDER BY sorting, id',
            [$cardTypeId],
        );

        $visible = [];
        $changeAt = [];

        foreach ($rows as $row) {
            $start = '' === (string) $row['start'] ? null : (int) $row['start'];
            $stop = '' === (string) $row['stop'] ? null : (int) $row['stop'];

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

        $translations = $this->loadTranslations(array_column($visible, 'id'), $language);

        $cards = [];

        foreach ($visible as $row) {
            $translation = $translations[(int) $row['id']] ?? [];

            $cards[] = [
                'id' => (int) $row['id'],
                'alias' => (string) $row['alias'],
                'title' => $this->pick($translation['title'] ?? null, $row['title']),
                'description' => $this->pick($translation['description'] ?? null, $row['description']),
                'valid_from' => (string) $row['validFrom'],
                'valid_until' => (string) $row['validUntil'],
                'figure' => $this->buildFigure($row['singleSRC'], $imageSize),
                'link_url' => $this->pick($translation['linkUrl'] ?? null, $row['linkUrl']),
                'link_text' => $this->pick($translation['linkText'] ?? null, $row['linkText']),
            ];
        }

        return [
            'cards' => $cards,
            'max_age' => $changeAt ? max(1, min($changeAt) - $realNow) : null,
        ];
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

    /**
     * @param list<int|string> $cardIds
     *
     * @return array<int, array{title: string, description: string|null, linkUrl: string|null, linkText: string|null}>
     */
    private function loadTranslations(array $cardIds, string $language): array
    {
        if (!$cardIds || $language === $this->defaultLanguage) {
            return [];
        }

        $rows = $this->connection->fetchAllAssociative(
            'SELECT pid, title, description, linkUrl, linkText FROM tl_menu_card_translation WHERE language = ? AND pid IN (?)',
            [$language, array_map('intval', $cardIds)],
            [ParameterType::STRING, ArrayParameterType::INTEGER],
        );

        $translations = [];

        foreach ($rows as $row) {
            $translations[(int) $row['pid']] = $row;
        }

        return $translations;
    }

    private function buildFigure(mixed $uuid, mixed $imageSize): mixed
    {
        if (!$uuid) {
            return null;
        }

        return $this->studio
            ->createFigureBuilder()
            ->fromUuid($uuid)
            ->setSize($imageSize)
            ->buildIfResourceExists()
        ;
    }

    /**
     * Use the translation if it has content, otherwise fall back to the default language.
     */
    private function pick(mixed $translated, mixed $fallback): string
    {
        $translated = trim((string) $translated);

        return '' !== $translated ? $translated : trim((string) $fallback);
    }

    private function normalizeLanguage(string $locale): string
    {
        return strtolower(preg_split('/[-_]/', $locale)[0] ?? '');
    }
}
