<?php

declare(strict_types=1);

// Content element "menu_card_list": list of published cards of one card type
$GLOBALS['TL_DCA']['tl_content']['palettes']['menu_card_list'] =
    '{type_legend},type,headline;'
    .'{menu_card_legend},menuCardType,size;'
    .'{template_legend:hide},customTpl;'
    .'{protected_legend:hide},protected;'
    .'{expert_legend:hide},guests,cssID;'
    .'{invisible_legend:hide},invisible,start,stop';

// Content element "menu_card_content": categories, items and prices of the published cards of one card type
$GLOBALS['TL_DCA']['tl_content']['palettes']['menu_card_content'] = $GLOBALS['TL_DCA']['tl_content']['palettes']['menu_card_list'];

$GLOBALS['TL_DCA']['tl_content']['fields']['menuCardType'] = [
    'inputType'  => 'select',
    'foreignKey' => 'tl_menu_card_type.title',
    'eval'       => ['mandatory' => true, 'includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
    'sql'        => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
];
