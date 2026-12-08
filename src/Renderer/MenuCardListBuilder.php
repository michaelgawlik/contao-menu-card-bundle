<?php

declare(strict_types=1);

namespace DiamondsNetwork\MenuCardBundle\Renderer;

use Doctrine\DBAL\Connection;

/**
 * Builds the template data for a list of published menu cards of one card type.
 * Shared by the content element and the frontend module.
 */
class MenuCardListBuilder
{
    public function __construct(
        private readonly Connection $connection,
        private readonly FigureFactory $figures,
        private readonly TranslationLoader $translations,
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
        $language = $this->translations->normalize($locale);

        $rows = $this->connection->fetchAllAssociative(
            'SELECT * FROM tl_menu_card WHERE type = ? AND published = 1 ORDER BY sorting, id',
            [$cardTypeId],
        );

        ['visible' => $visible, 'change_at' => $changeAt] = DisplayWindow::filter($rows, 'start', 'stop', $realNow);

        $translations = $this->translations->load('tl_menu_card_translation', array_column($visible, 'id'), $language, ['title', 'description', 'linkUrl', 'linkText']);

        $cards = [];

        foreach ($visible as $row) {
            $translation = $translations[(int) $row['id']] ?? [];

            $cards[] = [
                'id' => (int) $row['id'],
                'alias' => (string) $row['alias'],
                'title' => TranslationLoader::pick($translation['title'] ?? null, $row['title']),
                'description' => TranslationLoader::pick($translation['description'] ?? null, $row['description']),
                'valid_from' => (string) $row['validFrom'],
                'valid_until' => (string) $row['validUntil'],
                'figure' => $this->figures->create($row['singleSRC'], $imageSize),
                'link_url' => TranslationLoader::pick($translation['linkUrl'] ?? null, $row['linkUrl']),
                'link_text' => TranslationLoader::pick($translation['linkText'] ?? null, $row['linkText']),
            ];
        }

        return [
            'cards' => $cards,
            'max_age' => DisplayWindow::maxAge($changeAt, $realNow),
        ];
    }
}
