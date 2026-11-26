<?php
/* @var $oErrorlog ML_ErrorLog_Model_Table_ErrorLog */
/* @var $oProduct ML_Shop_Model_Product_Abstract */
if (!class_exists('ML', false))
    throw new Exception();

$aData = $oErrorlog->get('data');
if (is_array($aData) && (array_key_exists('ERRORLEVEL', $aData) || array_key_exists('SUBSYSTEM', $aData))) {
    $aData = isset($aData['ERRORDATA']) ? $aData['ERRORDATA'] : array();
}
$sErrorMessage = (string)$oErrorlog->get('errormessage');
$aOrderIdKeys = array('AmazonOrderID', 'MOrderID');
$aSkipKeys = array();
if (method_exists($this, 'getFields')) {
    $aFields = $this->getFields();
    if (isset($aFields['Origin'])) {
        $aSkipKeys[] = 'origin';
    }
}
?>
<table>
    <?php if (isset($oProduct)) { ?>
        <tr>
            <td>SKU</td>
            <td><?php echo fixHTMLUTF8Entities($oProduct->getSku()) ?></td>
        </tr>
        <tr>
            <td><?php echo MLI18n::gi()->ML_LABEL_SHOP_TITLE; ?></td>
            <td class="product-link">
                <a title="<?php echo MLI18n::gi()->ML_LABEL_EDIT ?>" target="_blank" href="<?php echo $oProduct->getEditLink() ?>"><?php echo fixHTMLUTF8Entities($oProduct->getName()) ?></a>
            </td>
        </tr>
    <?php } ?>
    <?php
    if (is_array($aData)) {
        foreach ($aData as $sKey => $mValue) {
            if (in_array($sKey, $aSkipKeys, true)) {
                continue;
            }
            if (isset($oProduct) && $sKey === 'SKU') {
                continue;
            }
            if ($sKey !== 'SKU' && is_string($mValue) && strlen($mValue) >= 10 && $sErrorMessage !== '' && stripos($sErrorMessage, $mValue) !== false) {
                continue;
            }
            if (in_array($sKey, $aOrderIdKeys, true) && !empty($mValue) && is_scalar($mValue)) {
                $oOrder = MLOrder::factory()->getByMagnaOrderId($mValue);
                if ($oOrder->get('orders_id') !== null) {
                    ?>
                    <tr>
                        <td><?php echo fixHTMLUTF8Entities((string)$sKey) ?></td>
                        <td class="order-link">
                            <a title="<?php echo $this->__('ML_LABEL_EDIT') ?>" target="_blank" class="ml-js-noBlockUi" href="<?php echo $oOrder->getEditLink() ?>"><?php echo fixHTMLUTF8Entities((string)$mValue) ?></a>
                        </td>
                    </tr>
                    <?php
                    continue;
                }
            }
            $sDisplayValue = is_scalar($mValue) ? (string)$mValue : json_encode($mValue);
            $bIsUrl = is_string($mValue) && preg_match('#^https?://#i', $mValue) && filter_var($mValue, FILTER_VALIDATE_URL) !== false;
            ?>
            <tr>
                <td><?php echo fixHTMLUTF8Entities((string)$sKey) ?></td>
                <td><?php if ($bIsUrl) { ?><a href="<?php echo htmlspecialchars($mValue, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="ml-js-noBlockUi"><?php echo fixHTMLUTF8Entities($mValue) ?></a><?php } else { echo fixHTMLUTF8Entities($sDisplayValue); } ?></td>
            </tr>
            <?php
        }
    } elseif ($aData !== null && $aData !== '') {
        ?>
        <tr>
            <td></td>
            <td><?php echo fixHTMLUTF8Entities((string)$aData) ?></td>
        </tr>
        <?php
    }
    ?>
</table>
