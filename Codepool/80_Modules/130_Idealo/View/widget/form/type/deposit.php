<?php
/*
 * 888888ba                 dP  .88888.                    dP
 * 88    `8b                88 d8'   `88                   88
 * 88aaaa8P' .d8888b. .d888b88 88        .d8888b. .d8888b. 88  .dP  .d8888b.
 * 88   `8b. 88ooood8 88'  `88 88   YP88 88ooood8 88'  `"" 88888"   88'  `88
 * 88     88 88.  ... 88.  .88 Y8.   .88 88.  ... 88.  ... 88  `8b. 88.  .88
 * dP     dP `88888P' `88888P8  `88888'  `88888P' `88888P' dP   `YP `88888P'
 *
 *                          m a g n a l i s t e r
 *                                      boost your Online-Shop
 *
 * -----------------------------------------------------------------------------
 * (c) 2010 - 2026 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */
if (!class_exists('ML', false))
    throw new Exception();

// Populate dropdown values for the select subfield
$aValues = array();
$aValues[''] = MLI18n::gi()->get('formfields_idealo__deposittype__firstoption');
// getShippingTime() returns all article fields (wrapper for getListOfArticleFields())
$aAttributes = MLFormHelper::getShopInstance()->getShippingTime();
unset($aAttributes['']);
if (!empty($aAttributes)) {
    $aAttributes['optGroupClass'] = 'freetextfield';
    $aValues[MLI18n::gi()->get('formfields_idealo__deposittype__group_attributes') . ':'] = $aAttributes;
}
$aAdditional = array();
$aAdditional['freetext'] = MLI18n::gi()->get('formfields_idealo__deposittype__option_freetext');
$aAdditional['optGroupClass'] = 'matching';
$aValues[MLI18n::gi()->get('formfields_idealo__deposittype__group_additional') . ':'] = $aAdditional;
$aField['subfields']['select']['values'] = $aValues;

// Convert to selectwithtmatchingoption and wrap subfield names for prepare context
$aField['type'] = 'selectwithtmatchingoption';
foreach ($aField['subfields'] as $key => &$aSubfield) {
    $sSubRealname = isset($aSubfield['realname']) ? $aSubfield['realname'] : (isset($aSubfield['name']) ? $aSubfield['name'] : '');
    $sSuffix = $sSubRealname !== '' && strpos($sSubRealname, $aField['realname']) === 0
        ? substr($sSubRealname, strlen($aField['realname']))
        : $key;
    $aSubfield['name'] = 'field['.$aField['realname'].']['.$sSuffix.']';
    if (is_array($aField['value']) && isset($aField['value'][$sSuffix])) {
        $aSubfield['value'] = $aField['value'][$sSuffix];
    }
}
unset($aSubfield);
$this->includeType($aField);
