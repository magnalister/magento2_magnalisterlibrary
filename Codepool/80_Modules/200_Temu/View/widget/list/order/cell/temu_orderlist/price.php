<?php
/* @var $this  ML_Temu_Controller_Temu_ShippingLabel_Upload_Orderlist */
/* @var $oList ML_Temu_Model_List_Temu_Order */
 if (!class_exists('ML', false))
     throw new Exception();
?>
<?php
$this->includeView('widget_list_order_cell_price' , array('fAmount' => $aOrder['Value'],'sCurrencyCode' => $aOrder['Currency'])); ?>
