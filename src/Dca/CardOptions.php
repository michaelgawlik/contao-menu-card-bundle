<?php

declare(strict_types=1);

namespace DiamondsNetwork\MenuCardBundle\Dca;

use Contao\Database;
use Contao\DataContainer;

/**
 * Options of the "Karte" select in the card content element/module:
 * all cards, grouped by card type.
 */
class CardOptions
{
    /**
     * @return array<string, array<int, string>>
     */
    public static function get(DataContainer|null $dc = null): array
    {
        $rows = Database::getInstance()->execute(
            'SELECT c.id, c.title, t.title AS type_title
             FROM tl_menu_card c
             LEFT JOIN tl_menu_card_type t ON t.id = c.type
             ORDER BY t.sorting, t.title, c.sorting, c.id'
        );

        $options = [];

        while ($rows->next()) {
            $group = '' !== (string) $rows->type_title ? (string) $rows->type_title : '-';
            $options[$group][(int) $rows->id] = (string) $rows->title;
        }

        return $options;
    }
}
