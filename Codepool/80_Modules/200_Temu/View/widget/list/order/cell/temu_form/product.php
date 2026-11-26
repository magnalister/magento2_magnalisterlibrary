<?php
/* @var $this  ML_Temu_Controller_Temu_ShippingLabel_Upload_Form */
 if (!class_exists('ML', false))
     throw new Exception();
?>
<?php echo isset($aProduct['ItemTitle']) ? $aProduct['ItemTitle'] : (isset($aProduct['Name']) ? $aProduct['Name'] : '');
