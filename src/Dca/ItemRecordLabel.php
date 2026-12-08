<?php

declare(strict_types=1);

namespace DiamondsNetwork\MenuCardBundle\Dca;

use Contao\Database;
use Contao\DataContainer;
use Contao\StringUtil;

/**
 * Backend list label of an item (label_callback of a parent-view table, Contao 5.7+):
 * the label holds the title with the additive/allergen markers as superscript and all
 * price variants on one line; the description goes into Contao's preview area below.
 */
class ItemRecordLabel
{
    /**
     * @return array{0: string, 1: string} [label, preview]
     */
    public static function render(array $row, string $label, DataContainer $dc, array $args = []): array
    {
        $title = self::escape((string) ($row['title'] ?? ''));
        $description = trim((string) ($row['description'] ?? ''));
        $markers = self::loadMarkers($row);
        $prices = self::loadPrices((int) $row['id']);

        $html = '<strong>'.$title.'</strong>';

        if ($markers !== '') {
            $html .= '<sup>'.self::escape($markers).'</sup>';
        }

        if ($prices !== '') {
            $html .= '<br>'.$prices;
        }

        $preview = '' !== $description ? nl2br(self::escape($description)) : '';

        return [$html, $preview];
    }

    private static function loadMarkers(array $row): string
    {
        $additiveIds = StringUtil::deserialize($row['additives'] ?? null, true);
        $allergenIds = StringUtil::deserialize($row['allergens'] ?? null, true);

        $markers = [
            ...self::loadColumn('tl_menu_additive', 'number', array_filter(array_map('intval', $additiveIds))),
            ...self::loadColumn('tl_menu_allergen', 'code', array_filter(array_map('intval', $allergenIds))),
        ];

        return implode(',', $markers);
    }

    private static function loadColumn(string $table, string $column, array $ids): array
    {
        if (!$ids) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, \count($ids), '?'));

        $result = Database::getInstance()
            ->prepare("SELECT $column FROM $table WHERE id IN ($placeholders) ORDER BY $column ASC")
            ->execute(...$ids);

        $values = [];

        while ($result->next()) {
            $values[] = (string) $result->$column;
        }

        return $values;
    }

    private static function loadPrices(int $itemId): string
    {
        $result = Database::getInstance()
            ->prepare('SELECT label, price FROM tl_menu_item_price WHERE pid = ? ORDER BY sorting')
            ->execute($itemId);

        $parts = [];

        while ($result->next()) {
            $price = number_format((float) $result->price, 2, ',', '.').' €';
            $label = trim((string) $result->label);

            $parts[] = self::escape($label !== '' ? $label.': '.$price : $price);
        }

        return implode(' &nbsp;|&nbsp; ', $parts);
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}
