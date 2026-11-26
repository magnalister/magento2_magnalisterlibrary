<?php
/* @var $this ML_Temu_Controller_Temu_ShippingLabel_Upload_Form */
 if (!class_exists('ML', false))
     throw new Exception();
?>
<div class="ml-plist <?php echo MLModule::gi()->getMarketPlaceName(); ?>">
    <?php
    $sMpId = MLModule::gi()->getMarketPlaceId();
    $sMpName = MLModule::gi()->getMarketPlaceName();
    $aStatistic = isset($aStatistic) ? $aStatistic : array();
    ?>
    <form action="<?php echo $this->getUrl(array('controller' => "{$sMpName}:{$sMpId}_shippinglabel_upload_shippingmethod")); ?>" method="post">

        <?php foreach (MLHttp::gi()->getNeededFormFields() as $sName => $sValue) { ?>
            <input type="hidden" name="<?php echo $sName ?>" value="<?php echo $sValue ?>"/>
        <?php } ?>
        <?php
        $this->includeView('widget_list_order_list', get_defined_vars());
        $this
                ->includeView('widget_list_order_action_bottom', array('oList' => $oList, 'aStatistic' => $aStatistic))
        ;
        MLSettingRegistry::gi()->addJs('magnalister.productlist.js');
        MLSetting::gi()->add('aCss', array('magnalister.productlist.css?%s'), true);
        MLSetting::gi()->add('aCss', array('magnalister.temu.shippinglabel.css?%s'), true);
        ?>
        <script type="text/javascript">/*<![CDATA[*/
            (function ($) {
                jqml(document).ready(function () {
                    jqml('.ml-shippinglabel-quantity').change(function (e) {
                        var totalweight = 0;
                        jqml('.ml-shippinglabel-quantity.ml-shippinglabel-orderid-'+jqml(this).attr('data')).each(function(index){
                            var element = jqml(this)[0];
                            var index = element.selectedIndex;
                            var quantity = element.options[index].value;
                            var weight = jqml(this).parent().find('.ml-shippinglable-product-weight').val();
                            totalweight += quantity * weight;
                        });
                        jqml('.ml-shippinglabel-weight-'+jqml(this).attr('data')).val(totalweight);
                    });
                });
            })(jqml);
            /*]]>*/</script>

    </form>
</div>
