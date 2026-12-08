<?php

declare(strict_types=1);

// Frontend module "menu_card_list": list of published cards of one card type
$GLOBALS['TL_DCA']['tl_module']['palettes']['menu_card_list'] =
    '{title_legend},name,headline,type;'
    .'{menu_card_legend},menuCardType,jumpTo,imgSize;'
    .'{template_legend:hide},customTpl;'
    .'{protected_legend:hide},protected;'
    .'{expert_legend:hide},guests,cssID';

$GLOBALS['TL_DCA']['tl_module']['fields']['menuCardType'] = [
    'inputType'  => 'select',
    'foreignKey' => 'tl_menu_card_type.title',
    'eval'       => ['mandatory' => true, 'includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
    'sql'        => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
];
