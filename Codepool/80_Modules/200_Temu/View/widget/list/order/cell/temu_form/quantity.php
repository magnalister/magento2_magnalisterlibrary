<?php
/* @var $this  ML_Temu_Controller_Temu_ShippingLabel_Upload_Form */
 if (!class_exists('ML', false))
     throw new Exception();

$sMOrderID = ML_Temu_Model_List_Temu_Order_Form::getMOrderID($aOrder);
$iQuantity = isset($aProduct['Quantity']) ? (int)$aProduct['Quantity'] : 1;
$sItemId = isset($aProduct['OrderItemId']) ? $aProduct['OrderItemId'] : (isset($aProduct['SKU']) ? $aProduct['SKU'] : '0');
?>
<select data="<?php echo $sMOrderID ?>" class="ml-shippinglabel-quantity ml-shippinglabel-orderid-<?php echo $sMOrderID ?>" name="<?php echo MLHttp::gi()->parseFormFieldName('ItemList['.$sMOrderID.']['.$sItemId.']') ?>">
    <?php for ($i = 0; $i <= $iQuantity; $i++) { ?>
        <option <?php echo $iQuantity == $i ? 'selected=selected' : '' ?> value="<?php echo $i; ?>"><?php echo $i; ?></option>
    <?php } ?>
</select>
<input class="ml-shippinglable-product-weight" name="<?php echo MLHttp::gi()->parseFormFieldName('productweight') ?>" type="hidden" value="<?php echo isset($aProduct['Weight']) ? $aProduct['Weight'] : 0.5 ?>">
