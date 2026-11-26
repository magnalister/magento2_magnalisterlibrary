<?php
if (!class_exists('ML', false))
    throw new Exception();
?>
<?php

/* @var $this  ML_Temu_Controller_Temu_ShippingLabel_Upload_Orderlist */
/* @var $oList ML_Temu_Model_List_Temu_Order */
/* @var $aStatistic array */

$sMpId = MLModule::gi()->getMarketPlaceId();
$sMpName = MLModule::gi()->getMarketPlaceName();

$sUrlPrefix = "{$sMpName}:{$sMpId}_";
$sI18nPrefix = 'ML_' . ucfirst($sMpName) . '_';
?>
<script type="text/javascript">
    window.mlTemuShippingLabelTooltip = <?php echo json_encode(html_entity_decode($this->__('ML_Temu_Shippinglabel_Tab_Inactive_Tooltip'), ENT_QUOTES, 'UTF-8')); ?>;
</script>
    <div class="ml-container-action-head">
        <h4>
            <?php echo $this->__('ML_LABEL_ACTIONS') ?>
        </h4>
    </div>
    <div class="ml-container-action">
        <div class="ml-container-inner ml-container-sm"></div>
        <div class="ml-container-inner ml-container-wd">
            <a class="mlbtn-red action right inactive"
               href="<?php echo $this->getUrl(array('controller' => "{$sUrlPrefix}shippinglabel_upload_form")); ?>"
               title="<?php echo $this->__('ML_Temu_Shippinglabel_Upload_Form_Tooltip') ?>">
                <?php echo sprintf($this->__('form_action_wizard_save'), $this->__("{$sI18nPrefix}Shippinglabel_Upload_Form")) ?>
            </a>
        </div>
    </div>
    <div class="spacer"></div>
