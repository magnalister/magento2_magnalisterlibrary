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
/**
 * AttributeSelect.php - Searchable multi-select for shop attributes (Tools > Products > Search).
 *
 * Renders one <tr> for the search form. Posts ml[attributeCode][] so several attributes can be
 * inspected in one request; the resolved values are rendered by Search/AttributeValues.php.
 *
 * Shared by the generic search view and the shop-specific overrides (Shopify, ShopwareCloud),
 * so all of them stay in sync.
 *
 * Expected from parent scope:
 *   $this - ML_Tools_Controller_Main_Tools_Products_Search (or subclass)
 */
if (!class_exists('ML', false)) {
    throw new Exception();
}

$sAttributeSelectId = 'ml-attribute';
$aSelectedAttributeCodes = $this->getRequestedAttributeCodes();
?>
            <tr>
                <td><label for="<?php echo $sAttributeSelectId ?>">Attributes :</label></td>
                <td>
                    <div class="ml-searchable-select" style="min-width: 420px;"
                         lang="<?php echo strtolower(MLLanguage::gi()->getCurrentIsoCode()); ?>">
                        <select id="<?php echo $sAttributeSelectId ?>" multiple="multiple"
                                name="<?php echo MLHttp::gi()->parseFormFieldName('attributeCode[]') ?>">
                            <?php
                            foreach (MLFormHelper::getShopInstance()->getGroupedAttributesForMatching() as $sGroup => $mGroup) {
                                if (!is_array($mGroup)) {
                                    continue; // leading "please select" placeholder
                                }
                                // Collect first so empty groups (only the 'optGroupClass' marker) are skipped.
                                $aOptions = array();
                                foreach ($mGroup as $sCode => $mAttribute) {
                                    if (is_array($mAttribute) && (string)$sCode !== '') {
                                        $aOptions[$sCode] = isset($mAttribute['name']) ? $mAttribute['name'] : $sCode;
                                    }
                                }
                                if (empty($aOptions)) {
                                    continue;
                                }
                                ?>
                                <optgroup label="<?php echo htmlspecialchars((string)$sGroup) ?>">
                                    <?php foreach ($aOptions as $sCode => $sName) { ?>
                                        <option value="<?php echo htmlspecialchars((string)$sCode) ?>"<?php
                                            echo in_array((string)$sCode, $aSelectedAttributeCodes, true) ? ' selected="selected"' : '' ?>><?php
                                            echo htmlspecialchars((string)$sName).' ('.htmlspecialchars((string)$sCode).')' ?></option>
                                    <?php } ?>
                                </optgroup>
                                <?php
                            }
                            ?>
                        </select>
                    </div>
                </td>
                <td>
                    Pick one or more shop attributes. Their values are resolved via
                    <code><?php echo get_class(MLProduct::factory()) ?>::getAttributeValue()</code> and shown in the
                    "Selected attribute values" box below the form - separately from the product data, so they
                    cannot be confused with the shop/marketplace fields.
                    <?php
                    MLSettingRegistry::gi()->addJs('select2/select2.min.js');
                    MLSettingRegistry::gi()->addJs('select2/i18n/'.strtolower(MLLanguage::gi()->getCurrentIsoCode()).'.js');
                    MLSetting::gi()->add('aCss', array('select2/select2.min.css'), true);
                    MLSetting::gi()->add('aCss', array('fix-select2.css?%s'), true);
                    ?>
                    <script type="text/javascript">
                    /*<![CDATA[*/
                        // document.ready guard: minifier plugins (e.g. FroshPlatformHtmlMinify on SW6)
                        // hoist inline scripts above the registered select2 bundle, so the init must
                        // not run at parse time.
                        (function($) {
                            $(document).ready(function() {
                                var $select = $('#<?php echo $sAttributeSelectId ?>');
                                if (!$select.length || typeof $select.select2 !== 'function') {
                                    return;
                                }
                                $select.select2({
                                    width: '100%',
                                    multiple: true,
                                    closeOnSelect: false,
                                    placeholder: 'Search and select attributes ...'
                                });
                            });
                        })(jqml);
                    /*]]>*/
                    </script>
                </td>
            </tr>
