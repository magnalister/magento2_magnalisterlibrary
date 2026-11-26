<?php
/* @var $this  ML_Temu_Controller_Temu_ShippingLabel_Upload_ShippingMethod */
 if (!class_exists('ML', false))
     throw new Exception();
?>
<?php
if (isset($aShippingMethod['EarliestEstimatedDeliveryDate']) && isset($aShippingMethod['LatestEstimatedDeliveryDate'])) {
    echo date(MLI18n::gi()->get('sDateTimeFormat'), strtotime($aShippingMethod['EarliestEstimatedDeliveryDate']))
        . ' - ' . date(MLI18n::gi()->get('sDateTimeFormat'), strtotime($aShippingMethod['LatestEstimatedDeliveryDate']));
} elseif (isset($aShippingMethod['estimatedDeliveryDate'])) {
    echo $aShippingMethod['estimatedDeliveryDate'];
} else {
    echo '---';
}
