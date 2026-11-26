<?php
 if (!class_exists('ML', false))
     throw new Exception();
?>
<?php
/* @var $this  ML_Temu_Controller_Temu_ShippingLabel_Upload_Summary */
/* @var $oList ML_Temu_Model_List_Temu_Order_Summary */
/* @var $aStatistic array */

$sMpId = MLModule::gi()->getMarketPlaceId();
$sMpName = MLModule::gi()->getMarketPlaceName();

$sUrlPrefix = "{$sMpName}:{$sMpId}_";
$sI18nPrefix = 'ML_' . ucfirst($sMpName) . '_';
?>

<div class="ml-container-action-head">
    <h4><?php echo $this->__('ML_LABEL_ACTIONS') ?></h4>
</div>
<div class="ml-container-action">
    <div class="ml-container-inner ml-container-md">
        <a class="mlbtn-gray" href="<?php echo $this->getUrl(array('controller' => "{$sUrlPrefix}shippinglabel_upload_shippingmethod")); ?>"><?php echo $this->__('ML_BUTTON_LABEL_BACK') ?></a>
    </div>
    <div class="ml-container-inner ml-container-md">
        <a class="js-marketplace-upload mlbtn-red action"
           href="<?php echo $this->getUrl(array('controller' => "{$sUrlPrefix}shippinglabel_upload_summary", 'method' => 'confirmShipping')); ?>"
           title="<?php echo $this->__("{$sI18nPrefix}Shippinglabel_Confirm") ?>">
            <?php echo $this->__("{$sI18nPrefix}Shippinglabel_Confirm") ?>
        </a>
    </div>
</div>

<script type="text/javascript">/*<![CDATA[*/
    (function ($) {
        jqml(document).ready(function () {
            jqml('.js-marketplace-upload').click(function () {
                jqml(this).magnalisterRecursiveAjax({
                    sOffset: '<?php echo MLHttp::gi()->parseFormFieldName('offset') ?>',
                    sAddParam: '<?php echo MLHttp::gi()->parseFormFieldName('ajax') ?>=true',
                    oFinalButtons: {
                        oError: [
                            {
                                text: 'Ok', click: function () {
                                    var eDialog = jqml('#recursiveAjaxDialog');
                                    if (eDialog.find(".requestErrorBox").is(':hidden')) {
                                        window.location.href = '<?php
                                            echo $this->getUrl(array('controller' => "{$sUrlPrefix}errorlog"));
                                            ?>';
                                    } else {
                                        window.location.href = '<?php echo $this->getCurrentUrl() ?>';
                                    }
                                }
                            }
                        ],
                        oSuccess: [
                            {
                                text: <?php echo json_encode($this->__('ML_BUTTON_LABEL_CLOSE')); ?>,
                                click: function() {
                                    window.location.href = '<?php echo $this->getUrl(array('controller' => "{$sUrlPrefix}shippinglabel")); ?>';
                                }
                            }
                        ]
                    },
                    oI18n: {
                        sProcess: <?php echo json_encode($this->__('ML_STATUS_FILTER_SYNC_CONTENT')) ?>,
                        sError: <?php echo json_encode($this->__('ML_ERROR_GLOBAL')) ?>,
                        sErrorLabel: <?php echo json_encode($this->__('ML_ERROR_LABEL')) ?>,
                        sSuccess: <?php echo json_encode($this->__("{$sI18nPrefix}Shippinglabel_Summary_Statistic")) ?>,
                        sSuccessLabel: '',
                        sInfo: <?php echo json_encode($this->__("{$sI18nPrefix}Shippinglabel_Popup_Afterconfirm_Infocontent")) ?>
                    },
                    onProgessBarClick: function (data) {
                        console.dir({data: data});
                    },
                    onFinalize: function (blError) {

                    },
                    blDebug: <?php echo MLSetting::gi()->get('blDebug') ? 'true' : 'false' ?>,
                    sDebugLoopParam: "<?php echo MLHttp::gi()->parseFormFieldName('saveSelection') ?>=true"
                });
                return false;
            });
        });
    })(jqml);
    /*]]>*/</script>
