<?php
if (!class_exists('ML', false))
     throw new Exception();
?>
<?php
/* @var $this ML_Temu_Controller_Temu_ShippingLabel_Upload_Form */
/* @var $oList ML_Temu_Model_List_Temu_Order_Form */
/* @var $aStatistic array */

$sMpId = MLModule::gi()->getMarketPlaceId();
$sMpName = MLModule::gi()->getMarketPlaceName();

$sUrlPrefix = "{$sMpName}:{$sMpId}_";
$sI18nPrefix = 'ML_'.ucfirst($sMpName).'_';
?>
<div class="ml-container-action-head">
    <h4>
        <?php echo $this->__('ML_LABEL_ACTIONS') ?>
    </h4>
</div>
<div class="ml-container-action">
    <div class="ml-container-inner ml-container-sm">
        <a class="mlbtn-gray backbtn right" href="<?php echo $this->getUrl(array('controller' => "{$sUrlPrefix}shippinglabel_upload_orderlist")); ?>"><?php echo $this->__('ML_BUTTON_LABEL_BACK') ?></a>
    </div>
    <div class="ml-container-inner ml-container-wd">
        <button class="mlbtn-red action right" type="submit"><?php echo sprintf($this->__('form_action_wizard_save'), $this->__("{$sI18nPrefix}Shippinglabel_Upload_Shippingmethod")); ?></button>
    </div>
</div>
<div class="spacer"></div>
