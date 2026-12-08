<?php

declare(strict_types=1);

namespace DiamondsNetwork\MenuCardBundle\Renderer;

use Contao\StringUtil;
use DiamondsNetwork\MenuCardBundle\Dca\CardCacheTags;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

/**
 * Builds the template data for the full content of menu cards (either one selected
 * card or all cards of a card type): categories, items (dishes/drinks), price variants, additives, allergens.
 * Shared by the content element and the frontend module.
 *
 * The content has its own publication state and display window on the card
 * ("contentPublished", "contentStart/contentStop"), independent of the teaser
 * ("published", "start/stop"). Categories and items are shown when they are published.
 */
class MenuCardContentBuilder
{
    public const SOURCE_TYPE = 'type';
    public const SOURCE_CARD = 'card';

    public function __construct(
        private readonly Connection $connection,
        private readonly FigureFactory $figures,
        private readonly TranslationLoader $translations,
    ) {
    }

    /**
     * @return array{cards: list<array<string, mixed>>, max_age: int|null, tags: list<string>}
     */
    public function build(string $source, int $id, string $locale, mixed $imageSize = null): array
    {
        if ($id < 1) {
            return ['cards' => [], 'max_age' => null, 'tags' => []];
        }

        $realNow = time();
        $language = $this->translations->normalize($locale);

        // "card": exactly one selected card; "type": all cards of a card type (the display
        // windows then decide which of them is shown right now)
        $cardRows = $this->connection->fetchAllAssociative(
            sprintf('SELECT * FROM tl_menu_card WHERE %s = ? AND contentPublished = 1 ORDER BY sorting, id', self::SOURCE_CARD === $source ? 'id' : 'type'),
            [$id],
        );

        ['visible' => $cardRows, 'change_at' => $changeAt] = DisplayWindow::filter($cardRows, 'contentStart', 'contentStop', $realNow);

        $cardIds = $this->ids($cardRows);
        $categoryRows = $this->fetchChildren('tl_menu_category', $cardIds);
        $itemRows = $this->fetchChildren('tl_menu_item', $this->ids($categoryRows));
        $priceRows = $this->fetchChildren('tl_menu_item_price', $this->ids($itemRows), false);

        $additiveIds = [];
        $allergenIds = [];

        foreach ($itemRows as $row) {
            $additiveIds = array_merge($additiveIds, $this->idList($row['additives']));
            $allergenIds = array_merge($allergenIds, $this->idList($row['allergens']));
        }

        $additives = $this->loadMasterData('tl_menu_additive', 'number', array_unique($additiveIds), $language);
        $allergens = $this->loadMasterData('tl_menu_allergen', 'code', array_unique($allergenIds), $language);

        $cardT = $this->translations->load('tl_menu_card_translation', $cardIds, $language, ['title', 'description']);
        $categoryT = $this->translations->load('tl_menu_category_translation', $this->ids($categoryRows), $language, ['title', 'description']);
        $itemT = $this->translations->load('tl_menu_item_translation', $this->ids($itemRows), $language, ['title', 'description']);
        $priceT = $this->translations->load('tl_menu_item_price_translation', $this->ids($priceRows), $language, ['label']);

        // Prices by item
        $pricesByItem = [];

        foreach ($priceRows as $row) {
            $pricesByItem[(int) $row['pid']][] = [
                'label' => TranslationLoader::pick($priceT[(int) $row['id']]['label'] ?? null, $row['label']),
                'value' => (float) $row['price'],
                'formatted' => $this->formatPrice((string) $row['price'], $language),
            ];
        }

        // Items by category
        $itemsByCategory = [];

        foreach ($itemRows as $row) {
            $id = (int) $row['id'];
            $itemAdditives = $this->pickMaster($additives, $this->idList($row['additives']));
            $itemAllergens = $this->pickMaster($allergens, $this->idList($row['allergens']));
            $dietary = StringUtil::deserialize($row['dietary'], true);

            $itemsByCategory[(int) $row['pid']][] = [
                'id' => $id,
                'title' => TranslationLoader::pick($itemT[$id]['title'] ?? null, $row['title']),
                'description' => TranslationLoader::pick($itemT[$id]['description'] ?? null, $row['description']),
                'vegan' => \in_array('vegan', $dietary, true),
                'vegetarian' => \in_array('vegetarian', $dietary, true),
                'prices' => $pricesByItem[$id] ?? [],
                'additives' => $itemAdditives,
                'allergens' => $itemAllergens,
                // Additive numbers and allergen codes, ready to print as superscript
                'marks' => array_merge(array_column($itemAdditives, 'key'), array_column($itemAllergens, 'key')),
            ];
        }

        // Categories by card
        $categoriesByCard = [];

        foreach ($categoryRows as $row) {
            $id = (int) $row['id'];

            $categoriesByCard[(int) $row['pid']][] = [
                'id' => $id,
                'title' => TranslationLoader::pick($categoryT[$id]['title'] ?? null, $row['title']),
                'description' => TranslationLoader::pick($categoryT[$id]['description'] ?? null, $row['description']),
                'figure' => $this->figures->create($row['singleSRC'], $imageSize),
                'items' => $itemsByCategory[$id] ?? [],
            ];
        }

        $cards = [];
        $usedAdditiveIds = [];
        $usedAllergenIds = [];

        foreach ($cardRows as $row) {
            $id = (int) $row['id'];
            $categories = $categoriesByCard[$id] ?? [];

            // Legend: only the additives/allergens actually used on this card
            $legendAdditives = [];
            $legendAllergens = [];

            foreach ($categories as $category) {
                foreach ($category['items'] as $item) {
                    foreach ($item['additives'] as $additive) {
                        $legendAdditives[$additive['id']] = $additive;
                        $usedAdditiveIds[$additive['id']] = true;
                    }

                    foreach ($item['allergens'] as $allergen) {
                        $legendAllergens[$allergen['id']] = $allergen;
                        $usedAllergenIds[$allergen['id']] = true;
                    }
                }
            }

            $cards[] = [
                'id' => $id,
                'alias' => (string) $row['alias'],
                'title' => TranslationLoader::pick($cardT[$id]['title'] ?? null, $row['title']),
                'description' => TranslationLoader::pick($cardT[$id]['description'] ?? null, $row['description']),
                'valid_from' => (string) $row['validFrom'],
                'valid_until' => (string) $row['validUntil'],
                'figure' => $this->figures->create($row['singleSRC'], $imageSize),
                'categories' => $categories,
                'additives' => $this->sortByKey($legendAdditives),
                'allergens' => $this->sortByKey($legendAllergens),
            ];
        }

        // Cache tags: saving a category, item or price also invalidates the card tag
        // (Contao adds the tags of all parent records), the master data has no parent.
        $tags = array_merge(
            self::SOURCE_TYPE === $source ? [CardCacheTags::TABLE_TAG] : [],
            array_map(static fn (int $id): string => 'contao.db.tl_menu_card.'.$id, $cardIds),
            array_map(static fn (int $id): string => 'contao.db.tl_menu_additive.'.$id, array_keys($usedAdditiveIds)),
            array_map(static fn (int $id): string => 'contao.db.tl_menu_allergen.'.$id, array_keys($usedAllergenIds)),
        );

        return [
            'cards' => $cards,
            'max_age' => DisplayWindow::maxAge($changeAt, $realNow),
            'tags' => $tags,
        ];
    }

    /**
     * Published child rows of the given parents, in backend order.
     *
     * @param list<int> $parentIds
     *
     * @return list<array<string, mixed>>
     */
    private function fetchChildren(string $table, array $parentIds, bool $publishedOnly = true): array
    {
        if (!$parentIds) {
            return [];
        }

        return $this->connection->fetchAllAssociative(
            sprintf('SELECT * FROM %s WHERE pid IN (?)%s ORDER BY pid, sorting, id', $table, $publishedOnly ? ' AND published = 1' : ''),
            [$parentIds],
            [ArrayParameterType::INTEGER],
        );
    }

    /**
     * Additives/allergens with their translated title, indexed by id.
     *
     * @param list<int|string> $ids
     *
     * @return array<int, array{id: int, key: string, title: string}>
     */
    private function loadMasterData(string $table, string $keyColumn, array $ids, string $language): array
    {
        $ids = array_map('intval', $ids);

        if (!$ids) {
            return [];
        }

        $rows = $this->connection->fetchAllAssociative(
            sprintf('SELECT id, %s AS master_key, title FROM %s WHERE id IN (?)', $keyColumn, $table),
            [$ids],
            [ArrayParameterType::INTEGER],
        );

        $translations = $this->translations->load($table.'_translation', $ids, $language, ['title']);
        $result = [];

        foreach ($rows as $row) {
            $id = (int) $row['id'];

            $result[$id] = [
                'id' => $id,
                'key' => (string) $row['master_key'],
                'title' => TranslationLoader::pick($translations[$id]['title'] ?? null, $row['title']),
            ];
        }

        return $result;
    }

    /**
     * @param array<int, array{id: int, key: string, title: string}> $master
     * @param list<int>                                              $ids
     *
     * @return list<array{id: int, key: string, title: string}>
     */
    private function pickMaster(array $master, array $ids): array
    {
        $picked = [];

        foreach ($ids as $id) {
            if (isset($master[$id])) {
                $picked[$id] = $master[$id];
            }
        }

        return $this->sortByKey($picked);
    }

    /**
     * Natural order of numbers/codes: 1, 2, 10, 1a, ...
     *
     * @param array<int, array{id: int, key: string, title: string}> $entries
     *
     * @return list<array{id: int, key: string, title: string}>
     */
    private function sortByKey(array $entries): array
    {
        $entries = array_values($entries);
        usort($entries, static fn (array $a, array $b): int => strnatcasecmp($a['key'], $b['key']));

        return $entries;
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return list<int>
     */
    private function ids(array $rows): array
    {
        return array_map(static fn (array $row): int => (int) $row['id'], $rows);
    }

    /**
     * @return list<int>
     */
    private function idList(mixed $serialized): array
    {
        return array_values(array_map('intval', StringUtil::deserialize($serialized, true)));
    }

    private function formatPrice(string $price, string $language): string
    {
        $german = 'de' === $language;

        return number_format((float) $price, 2, $german ? ',' : '.', $german ? '.' : ',').' €';
    }
}
