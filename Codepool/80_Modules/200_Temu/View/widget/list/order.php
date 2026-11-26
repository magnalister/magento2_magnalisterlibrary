<?php
/* @var $this  ML_Temu_Controller_Temu_ShippingLabel_Upload_Orderlist */
 if (!class_exists('ML', false))
     throw new Exception();
$aStatistic = isset($aStatistic) ? $aStatistic : array();
?>
<div class="ml-plist <?php echo MLModule::gi()->getMarketPlaceName(); ?>">
    <table class="fullWidth nospacing nopadding valigntop topControls"><tbody><tr>
                <td class="actionLeft">
                    <?php
                    if ($this->isSelectable()) {
                        $this->includeView('widget_list_order_action_selection', array('oList' => $oList, 'aStatistic' => $aStatistic));
                    }
                    ?>
                </td>
                <td>
                    <table class="nospacing nopadding right"><tbody><tr>
                                <td class="filterRight">
                                    <div class="filterWrapper">
                                        <?php
                                        if($oList->getFilters() != array()){
                                            $this->includeView('widget_list_order_filter', get_defined_vars());
                                        }
                                        ?>
                                    </div>
                                </td>
                            </tr></tbody></table>
                </td>
            </tr></tbody></table>
    <div class="clear"></div>
    <div class="pagination_bar" style="align-items: center;justify-content: space-between;">
        <?php
        if ($this->showPagination()) {
            $this->includeView('widget_list_order_pagination', get_defined_vars());
        }
        ?>
    </div>
    <?php
    $this->includeView('widget_list_order_list', get_defined_vars());
    ?>
    <div class="pagination_bar" style="align-items: center;justify-content: space-between;">
        <?php
        if ($this->showPagination()) {
            $this->includeView('widget_list_order_pagination', get_defined_vars());
        }
        ?>
    </div>
    <?php
    $this
            ->includeView('widget_list_order_action_bottom', array('oList' => $oList, 'aStatistic' => $aStatistic))
    ;
    MLSettingRegistry::gi()->addJs('magnalister.productlist.js');
    MLSetting::gi()->add('aCss', array('magnalister.productlist.css?%s'), true);
    MLSetting::gi()->add('aCss', array('magnalister.temu.shippinglabel.css?%s'), true);
    ?>
</div>