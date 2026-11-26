<?php
/* @var $this  ML_Temu_Controller_Temu_ShippingLabel_Upload_ShippingMethod */
 if (!class_exists('ML', false))
     throw new Exception();
?>
<?php
if (isset($aShippingMethod['Rate']['Amount'])) {
//    $sCurrency = isset($aShippingMethod['Rate']['CurrencyCode']) ? $aShippingMethod['Rate']['CurrencyCode'] : 'EUR';
    echo $aShippingMethod['Rate']['Amount'] ;
//    $this->includeView('widget_list_order_cell_price', array('fAmount' => $aShippingMethod['Rate']['Amount'], 'sCurrencyCode' => $sCurrency));
} elseif (isset($aShippingMethod['estimatedCost'])) {
    echo $aShippingMethod['estimatedCost'];
} else {
    echo '---';
}

