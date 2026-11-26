<?php
/* @var $this  ML_Temu_Controller_Temu_ShippingLabel_Upload_Orderlist */
/* @var $aFilter array */
 if (!class_exists('ML', false))
     throw new Exception();
?>
<div class="newSearch">
    <input type="text" name="<?php echo MLHttp::gi()->parseFormFieldName('filter[' . $aFilter['name'] . ']') ?>" value="<?php echo $aFilter['value'] ?>" placeholder="<?php echo $this->__($aFilter['placeholder']); ?>" />
    <button class="mlbtn mlbtn-search action" type="submit">
        <span></span>
    </button>
</div>
