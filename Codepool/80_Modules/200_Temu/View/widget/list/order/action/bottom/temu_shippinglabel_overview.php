<?php
 if (!class_exists('ML', false))
     throw new Exception();
?>
<?php
/* @var $this  ML_Temu_Controller_Temu_ShippingLabel_Overview */
/* @var $oList ML_Temu_Model_List_Temu_Overview */
/* @var $aStatistic array */

$sMpId = MLModule::gi()->getMarketPlaceId();
$sMpName = MLModule::gi()->getMarketPlaceName();

$sUrlPrefix = "{$sMpName}:{$sMpId}_";
$sI18nPrefix = 'ML_' . ucfirst($sMpName) . '_';
?>

<form action="<?php echo $this->getUrl(array('controller' => "{$sUrlPrefix}shippinglabel_overview")); ?>" method="POST">
    <div class="ml-container-action-head">
        <h4>
            <?php echo $this->__('ML_LABEL_ACTIONS') ?>
        </h4>
    </div>
    <div class="ml-container-action">
        <div class="ml-container-inner ml-container-sm">
            <?php foreach (MLHttp::gi()->getNeededFormFields() as $sName => $sValue) { ?>
                <input type="hidden" name="<?php echo $sName ?>" value="<?php echo $sValue ?>"/>
            <?php } ?>
            <button type="submit" name="<?php echo MLHttp::gi()->parseFormFieldName('method') ?>" value="delete" class="mlbtn-gray ml-js-config-reset left">
                <?php echo $this->__("{$sI18nPrefix}Shippinglabel_Delete") ?>
            </button>
        </div>
        <div class="ml-container-inner ml-container-md">
            <button type="submit" name="<?php echo MLHttp::gi()->parseFormFieldName('method') ?>" value="download" class="mlbtn-gray ml-js-config-reset">
                <?php echo $this->__("{$sI18nPrefix}Shippinglabel_Download") ?>
            </button>
            <button type="submit" name="<?php echo MLHttp::gi()->parseFormFieldName('method') ?>" value="cancel" class="mlbtn-red">
                <?php echo $this->__("{$sI18nPrefix}Shippinglabel_Cancel") ?>
            </button>
        </div>
    </div>
    <div class="spacer"></div>
</form>
<?php if ($this->getDownloadLink() !== null) { ?>
<script type="text/javascript">/*<![CDATA[*/
    (function ($) {
        jqml(document).ready(function () {
            var eModal = jqml('<div title="<?php echo MLI18n::gi()->get("{$sI18nPrefix}Shippinglabel_Download_Title") ?>"><?php echo MLI18n::gi()->get("{$sI18nPrefix}Shippinglabel_Overview_Popup_Afterconfirm_Infocontent") ?><a class="ml-downloadshippinglabel" target="_blank" href="<?php echo $this->getDownloadLink() ?>"></a></div>');
            eModal.dialog({
                modal: true,
                width: '600px',
                buttons: [
                    {
                        text: "DOWNLOAD",
                        click: function () {
                            if (jqml('.ml-downloadshippinglabel').length > 0) {
                                jqml('.ml-downloadshippinglabel')[0].click();
                            }
                            return false;
                        }
                    },
                    {
                        text: "OK",
                        click: function () {
                            jqml(this).dialog("close");
                            return false;
                        }
                    }
                ]
            });
        });
    })(jqml);
    /*]]>*/</script>
<?php }
