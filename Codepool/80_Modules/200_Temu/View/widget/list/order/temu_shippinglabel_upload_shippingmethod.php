<?php
/* @var $this  ML_Temu_Controller_Temu_ShippingLabel_Upload_ShippingMethod */
 if (!class_exists('ML', false))
     throw new Exception();
?>
    <?php
    $sMpId = MLModule::gi()->getMarketPlaceId();
    $sMpName = MLModule::gi()->getMarketPlaceName();
    ?>
<form action="<?php echo $this->getUrl(array('controller' => "{$sMpName}:{$sMpId}_shippinglabel_upload_summary")); ?>" method="post">

    <?php foreach (MLHttp::gi()->getNeededFormFields() as $sName => $sValue) { ?>
        <input type="hidden" name="<?php echo $sName ?>" value="<?php echo $sValue ?>"/>
    <?php } ?>
    <div class="ml-plist <?php echo MLModule::gi()->getMarketPlaceName(); ?>">
    <?php
    $this->includeView('widget_list_order_list', get_defined_vars());
    $this
            ->includeView('widget_list_order_action_bottom', array('oList' => $oList, 'aStatistic' => $aStatistic))
    ;
    MLSettingRegistry::gi()->addJs('magnalister.productlist.js');
    MLSetting::gi()->add('aCss', array('magnalister.productlist.css?%s'), true);
    MLSetting::gi()->add('aCss', array('magnalister.temu.shippinglabel.css?%s'), true);
    ?>
</div>
</form>
