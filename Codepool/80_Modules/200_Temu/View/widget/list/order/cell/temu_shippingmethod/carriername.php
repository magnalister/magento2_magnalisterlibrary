<?php
/* @var $this  ML_Temu_Controller_Temu_ShippingLabel_Upload_ShippingMethod */
 if (!class_exists('ML', false))
     throw new Exception();
?>
<?php
echo isset($aShippingMethod['CarrierName']) ? $aShippingMethod['CarrierName'] : (isset($aShippingMethod['carrierName']) ? $aShippingMethod['carrierName'] : '');
