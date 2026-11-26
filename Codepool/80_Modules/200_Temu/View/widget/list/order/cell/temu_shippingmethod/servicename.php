<?php
/* @var $this  ML_Temu_Controller_Temu_ShippingLabel_Upload_ShippingMethod */
 if (!class_exists('ML', false))
     throw new Exception();
?>
<?php
echo isset($aShippingMethod['ServiceType']) ? $aShippingMethod['ServiceType'] : (isset($aShippingMethod['logisticsChannelName']) ? $aShippingMethod['logisticsChannelName'] : '');
