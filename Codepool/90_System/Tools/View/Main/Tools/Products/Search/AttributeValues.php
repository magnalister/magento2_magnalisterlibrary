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
 * AttributeValues.php - Standalone output for the attributes picked in the search form.
 *
 * Rendered ABOVE the product data tables and completely separate from them: the values must not
 * be mixed into the shop/marketplace field dumps, where they used to be appended as
 * AttributeValue("<code>") and were easy to mistake for a real product field.
 *
 * Include AFTER ML::gi()->init(array('mp' => ...)) - resolving some attributes
 * (e.g. Shopify pd_unitPriceMeasurement_string) needs the marketplace module.
 *
 * Expected from parent scope:
 *   $this - ML_Tools_Controller_Main_Tools_Products_Search (or subclass)
 */
if (!class_exists('ML', false)) {
    throw new Exception();
}

$aRequestedAttributeCodes = $this->getRequestedAttributeCodes();
if (!empty($aRequestedAttributeCodes)) {

    /**
     * Renders one resolved attribute value. Arrays/objects (metafield lists, variation data)
     * are shown as pretty JSON instead of being flattened into "Array".
     *
     * @param array $aRow Row from getSelectedAttributeValues()
     * @return string HTML
     */
    $formatAttributeValue = function ($aRow) {
        if ($aRow === null) {
            return '<span style="color:#999;">(product not loaded)</span>';
        }
        if ($aRow['error'] !== null) {
            return '<span style="color:#c00;">EXCEPTION: '.htmlspecialchars($aRow['error']).'</span>';
        }
        $mValue = $aRow['value'];
        if ($mValue === null) {
            return '<span style="color:#999;">NULL</span>';
        }
        if ($mValue === true) {
            return 'true';
        }
        if ($mValue === false) {
            return 'false';
        }
        if (is_array($mValue) || is_object($mValue)) {
            return '<pre style="margin:0;white-space:pre-wrap;">'
                .htmlspecialchars(json_encode(
                    is_object($mValue) ? (array)$mValue : $mValue,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                ))
                .'</pre>';
        }
        if ((string)$mValue === '') {
            return '<span style="color:#999;">(empty)</span>';
        }
        return htmlspecialchars((string)$mValue);
    };

    // Index both sides by attribute code so the two products line up row by row even if one of
    // them resolves fewer attributes.
    $aVariantAttributeRows = array();
    $aMasterAttributeRows = array();
    try {
        $aVariantAttributeRows = $this->getSelectedAttributeValues($this->getProduct(false));
    } catch (Exception $oEx) {
        MLMessage::gi()->addDebug($oEx);
    }
    try {
        $aMasterAttributeRows = $this->getSelectedAttributeValues($this->getProduct(true));
    } catch (Exception $oEx) {
        MLMessage::gi()->addDebug($oEx);
    }

    $aVariantByCode = array();
    foreach ($aVariantAttributeRows as $aRow) {
        $aVariantByCode[$aRow['code']] = $aRow;
    }
    $aMasterByCode = array();
    foreach ($aMasterAttributeRows as $aRow) {
        $aMasterByCode[$aRow['code']] = $aRow;
    }
    $aLabelMap = $this->getAttributeLabelMap();
    ?>
    <style>
        table.ml-attributeValuesTable {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        table.ml-attributeValuesTable th,
        table.ml-attributeValuesTable td {
            border: 1px solid #ccc;
            padding: 6px 10px;
            text-align: left;
            vertical-align: top;
            word-break: break-word;
        }
        table.ml-attributeValuesTable thead th {
            background: #eee;
        }
        table.ml-attributeValuesTable td.ml-attributeValuesCode {
            font-family: monospace;
            white-space: nowrap;
        }
    </style>
    <h3 style="margin-bottom: 5px;">Selected attribute values</h3>
    <p style="margin: 0 0 10px 0; color: #666;">
        Resolved with <code><?php echo get_class(MLProduct::factory()) ?>::getAttributeValue()</code>
        for the searched variant and for its master product. Shown separately from the product data below.
    </p>
    <table class="ml-attributeValuesTable">
        <thead>
        <tr>
            <th style="width: 20%;">Attribute</th>
            <th style="width: 18%;">Code</th>
            <th style="width: 14%;">Group</th>
            <th style="width: 24%;">Value (searched variant)</th>
            <th style="width: 24%;">Value (master product)</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($aRequestedAttributeCodes as $sCode) {
            $aVariantRow = isset($aVariantByCode[$sCode]) ? $aVariantByCode[$sCode] : null;
            $aMasterRow = isset($aMasterByCode[$sCode]) ? $aMasterByCode[$sCode] : null;
            $sLabel = isset($aLabelMap[$sCode]) ? $aLabelMap[$sCode]['label'] : $sCode;
            $sGroup = isset($aLabelMap[$sCode]) ? $aLabelMap[$sCode]['group'] : '';
            ?>
            <tr>
                <td><?php echo htmlspecialchars((string)$sLabel) ?></td>
                <td class="ml-attributeValuesCode"><?php echo htmlspecialchars((string)$sCode) ?></td>
                <td><?php echo htmlspecialchars((string)$sGroup) ?></td>
                <td><?php echo $formatAttributeValue($aVariantRow) ?></td>
                <td><?php echo $formatAttributeValue($aMasterRow) ?></td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
    <?php
}
