<?php

declare(strict_types=1);

namespace DiamondsNetwork\MenuCardBundle\Dca;

use Contao\DataContainer;

/**
 * Also invalidate the table-wide cache tag when a card is saved, so pages that list
 * cards by card type notice new cards and cards that changed their type or state.
 */
class CardCacheTags
{
    public const TABLE_TAG = 'contao.db.tl_menu_card';

    /**
     * @param list<string> $tags
     *
     * @return list<string>
     */
    public static function addTableTag(DataContainer $dc, array $tags): array
    {
        $tags[] = self::TABLE_TAG;

        return $tags;
    }
}
