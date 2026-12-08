<?php

declare(strict_types=1);

use Contao\DataContainer;
use Contao\DC_Table;
use DiamondsNetwork\MenuCardBundle\Dca\AliasGenerator;
use DiamondsNetwork\MenuCardBundle\Dca\CardCacheTags;
use DiamondsNetwork\MenuCardBundle\Dca\CardRecordLabel;

$GLOBALS['TL_DCA']['tl_menu_card'] = [
    'config' => [
        'dataContainer'    => DC_Table::class,
        'ctable'           => ['tl_menu_category', 'tl_menu_card_translation'],
        'switchToEdit'     => true,
        'enableVersioning' => true,
        'markAsCopy'       => 'title',
        'oninvalidate_cache_tags_callback' => [
            [CardCacheTags::class, 'addTableTag'],
        ],
        'sql' => [
            'keys' => [
                'id'    => 'primary',
                'alias' => 'unique',
            ],
        ],
    ],

    'list' => [
        'lazyLoadOperations' => false,
        'sorting' => [
            'mode'               => DataContainer::MODE_SORTED,
            // Grouped by card type (header = type title), then by the manual "Sortierung" value
            'fields'             => ['type', 'sorting'],
            'flag'               => DataContainer::SORT_ASC,
            'panelLayout'        => 'search,filter,limit',
            'defaultSearchField' => 'title',
        ],
        'label' => [
            'fields'         => ['title', 'validFrom', 'validUntil'],
            'format'         => '%s',
            'label_callback' => [CardRecordLabel::class, 'render'],
        ],
        'operations' => [
            'edit' => [
                'href' => 'act=edit',
                'icon' => 'edit.svg',
            ],
            'children' => [
                'href'       => 'table=tl_menu_category',
                'icon'       => 'children.svg',
                'attributes' => 'title="Kategorien"',
            ],
            'translations' => [
                'href'       => 'table=tl_menu_card_translation',
                'icon'       => 'bundles/menucard/language.svg',
                'attributes' => 'title="Weitere Sprachen"',
            ],
            'copy' => [
                'href' => 'act=copy',
                'icon' => 'copy.svg',
            ],
            'delete' => [
                'href'       => 'act=delete',
                'icon'       => 'delete.svg',
                'attributes' => 'onclick="if(!confirm(Contao.lang.confirmDelete))return false;Backend.getScrollOffset()"',
            ],
            'show' => [
                'href' => 'act=show',
                'icon' => 'show.svg',
            ],
        ],
    ],

    'palettes' => [
        'default' => '{title_legend},title,alias,description;{type_legend},type;{image_legend},singleSRC;{validity_legend},validFrom,validUntil;{link_legend},linkUrl,linkText;{teaser_legend},published,start,stop;{content_legend},contentPublished,contentStart,contentStop;{sorting_legend},sorting',
    ],

    'fields' => [
        'id' => [
            'sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true],
        ],
        'tstamp' => [
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'title' => [
            'search'    => true,
            'inputType' => 'text',
            'eval'      => ['mandatory' => true, 'maxlength' => 255, 'tl_class' => 'w50'],
            'sql'       => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
        'alias' => [
            'search'        => true,
            'inputType'     => 'text',
            'eval'          => ['rgxp' => 'alias', 'unique' => true, 'maxlength' => 255, 'tl_class' => 'w50 clr', 'doNotCopy' => true],
            'save_callback' => [
                [AliasGenerator::class, 'generate'],
            ],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
        'description' => [
            'search'    => true,
            'inputType' => 'textarea',
            'eval'      => ['tl_class' => 'clr'],
            'sql'       => ['type' => 'text', 'notnull' => false],
        ],
        'type' => [
            'filter'     => true,
            'flag'       => DataContainer::SORT_ASC,
            'inputType'  => 'select',
            'foreignKey' => 'tl_menu_card_type.title',
            'eval'       => ['mandatory' => true, 'includeBlankOption' => true, 'tl_class' => 'w50'],
            'sql'        => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
            'relation'   => ['type' => 'hasOne', 'load' => 'lazy'],
        ],
        'singleSRC' => [
            'inputType' => 'fileTree',
            'eval'      => ['fieldType' => 'radio', 'filesOnly' => true, 'extensions' => 'jpg,jpeg,png,svg,webp', 'tl_class' => 'clr'],
            'sql'       => ['type' => 'binary', 'length' => 16, 'fixed' => true, 'notnull' => false],
        ],
        // Free link target (page, article, file, external URL, ...) shown as link below the teaser
        'linkUrl' => [
            'search'    => true,
            'inputType' => 'text',
            'eval'      => ['rgxp' => 'url', 'decodeEntities' => true, 'maxlength' => 2048, 'dcaPicker' => true, 'tl_class' => 'w50 wizard'],
            'sql'       => ['type' => 'text', 'notnull' => false],
        ],
        'linkText' => [
            'search'    => true,
            'inputType' => 'text',
            'eval'      => ['maxlength' => 255, 'tl_class' => 'w50'],
            'sql'       => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
        // Free text shown on the page (e.g. "ab 1. März 2027"), NOT used for scheduling
        'validFrom' => [
            'search'    => true,
            'inputType' => 'text',
            'eval'      => ['maxlength' => 255, 'tl_class' => 'w50'],
            'sql'       => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
        'validUntil' => [
            'search'    => true,
            'inputType' => 'text',
            'eval'      => ['maxlength' => 255, 'tl_class' => 'w50'],
            'sql'       => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
        // Teaser (card list / culinary calendar): published + start/stop, the Contao standard
        'published' => [
            'toggle' => true,
            'filter' => true,
            'inputType' => 'checkbox',
            'eval'      => ['doNotCopy' => true],
            'sql'       => ['type' => 'boolean', 'default' => false],
        ],
        // Teaser window (card list / culinary calendar)
        'start' => [
            'inputType' => 'text',
            'eval'      => ['rgxp' => 'datim', 'datepicker' => true, 'tl_class' => 'w50 wizard'],
            'sql'       => ['type' => 'string', 'length' => 10, 'default' => ''],
        ],
        'stop' => [
            'inputType' => 'text',
            'eval'      => ['rgxp' => 'datim', 'datepicker' => true, 'tl_class' => 'w50 wizard'],
            'sql'       => ['type' => 'string', 'length' => 10, 'default' => ''],
        ],
        // Content (categories, items, prices): published separately from the teaser.
        // The SQL default 1 keeps the content of existing cards visible when the column is added;
        // new and copied records start unpublished through the DCA default.
        'contentPublished' => [
            'filter'    => true,
            'default'   => 0,
            'inputType' => 'checkbox',
            'eval'      => ['doNotCopy' => true],
            'sql'       => ['type' => 'boolean', 'default' => true],
        ],
        // Content window: whole card with categories, items and prices (card content element/module)
        'contentStart' => [
            'inputType' => 'text',
            'eval'      => ['rgxp' => 'datim', 'datepicker' => true, 'tl_class' => 'w50 wizard'],
            'sql'       => ['type' => 'string', 'length' => 10, 'default' => ''],
        ],
        'contentStop' => [
            'inputType' => 'text',
            'eval'      => ['rgxp' => 'datim', 'datepicker' => true, 'tl_class' => 'w50 wizard'],
            'sql'       => ['type' => 'string', 'length' => 10, 'default' => ''],
        ],
        'sorting' => [
            'inputType' => 'text',
            'eval'      => ['rgxp' => 'natural', 'tl_class' => 'w50'],
            'sql'       => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
    ],
];
