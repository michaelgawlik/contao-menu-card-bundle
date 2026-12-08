<?php

declare(strict_types=1);

use DiamondsNetwork\MenuCardBundle\Dca\CardOptions;

// Frontend module "menu_card_list": list of published cards of one card type
$GLOBALS['TL_DCA']['tl_module']['palettes']['menu_card_list'] =
    '{title_legend},name,headline,type;'
    .'{menu_card_legend},menuCardType,imgSize;'
    .'{template_legend:hide},customTpl;'
    .'{protected_legend:hide},protected;'
    .'{expert_legend:hide},guests,cssID';

// Frontend module "menu_card_content": categories, items and prices of one selected card
$GLOBALS['TL_DCA']['tl_module']['palettes']['menu_card_content'] =
    '{title_legend},name,headline,type;'
    .'{menu_card_legend},menuCardSource,imgSize;'
    .'{template_legend:hide},customTpl;'
    .'{protected_legend:hide},protected;'
    .'{expert_legend:hide},guests,cssID';

$GLOBALS['TL_DCA']['tl_module']['palettes']['__selector__'][] = 'menuCardSource';
$GLOBALS['TL_DCA']['tl_module']['subpalettes']['menuCardSource_type'] = 'menuCardType';
$GLOBALS['TL_DCA']['tl_module']['subpalettes']['menuCardSource_card'] = 'menuCard';

$GLOBALS['TL_DCA']['tl_module']['fields']['menuCardSource'] = [
    'inputType' => 'select',
    'options'   => ['type', 'card'],
    'reference' => &$GLOBALS['TL_LANG']['tl_module']['menuCardSource_options'],
    'eval'      => ['submitOnChange' => true, 'tl_class' => 'w50'],
    'sql'       => ['type' => 'string', 'length' => 8, 'default' => 'type'],
];

$GLOBALS['TL_DCA']['tl_module']['fields']['menuCardType'] = [
    'inputType'  => 'select',
    'foreignKey' => 'tl_menu_card_type.title',
    'eval'       => ['mandatory' => true, 'includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
    'sql'        => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
];

$GLOBALS['TL_DCA']['tl_module']['fields']['menuCard'] = [
    'inputType'        => 'select',
    'options_callback' => [CardOptions::class, 'get'],
    'eval'             => ['mandatory' => true, 'includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
    'sql'              => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
];
