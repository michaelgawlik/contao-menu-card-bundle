<?php

declare(strict_types=1);

// Frontend module "menu_card_list": list of published cards of one card type
$GLOBALS['TL_DCA']['tl_module']['palettes']['menu_card_list'] =
    '{title_legend},name,headline,type;'
    .'{menu_card_legend},menuCardType,imgSize;'
    .'{template_legend:hide},customTpl;'
    .'{protected_legend:hide},protected;'
    .'{expert_legend:hide},guests,cssID';

// Frontend module "menu_card_content": categories, items and prices of the published cards of one card type
$GLOBALS['TL_DCA']['tl_module']['palettes']['menu_card_content'] = $GLOBALS['TL_DCA']['tl_module']['palettes']['menu_card_list'];

$GLOBALS['TL_DCA']['tl_module']['fields']['menuCardType'] = [
    'inputType'  => 'select',
    'foreignKey' => 'tl_menu_card_type.title',
    'eval'       => ['mandatory' => true, 'includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
    'sql'        => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
];
