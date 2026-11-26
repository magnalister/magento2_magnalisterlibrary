<?php
    /* @var $this  ML_Temu_Controller_Temu_ShippingLabel_Upload_Orderlist */
    /* @var $aFilter array */
     if (!class_exists('ML', false))
         throw new Exception();
?>
<select name="<?php echo MLHttp::gi()->parseFormFieldName('filter['.$aFilter['name'].']')?>">
    <?php
    foreach($aFilter['values'] as $aValue){?>
        <option value="<?php echo $aValue['value']?>"<?php echo $aFilter['value']==$aValue['value']?' selected="selected"':'' ?>><?php echo $aValue['label']?></option>
    <?php } ?>
</select>
