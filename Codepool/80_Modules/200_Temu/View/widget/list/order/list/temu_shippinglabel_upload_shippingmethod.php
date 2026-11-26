<?php
/* @var $this  ML_Temu_Controller_Temu_ShippingLabel_Upload_ShippingMethod */
/* @var $oList ML_Temu_Model_List_Temu_Order_ShippingMethod */
/* @var $aStatistic array */
 if (!class_exists('ML', false))
     throw new Exception();
?><?php
$aOrders = $oList->getList();

foreach ($aOrders as $aOrder) {
    $sMOrderID = isset($aOrder['MOrderID']) ? $aOrder['MOrderID'] : '';
    ?>
    <table class="ml-plist-table">
        <thead>
            <tr>
                <th colspan="6">
                    <div style="float:left"><?php echo 'Temu-' . $this->__('ML_LABEL_ORDER_ID') . ' : ' . $sMOrderID; ?></div>
                </th>
            </tr>
        </thead>
        <?php
        if (!empty($aOrder['shippingservice'])) {
            $this->includeView('widget_list_order_list_head', array('oList' => $oList));
            $this->includeView('widget_list_order_list_order', array('aOrder' => $aOrder, 'oList' => $oList));
        } else { ?>
            <tbody class="even ml-shippinglabel-form" id="orderlist-<?php echo $sMOrderID ?>">
                <tr>
                    <td colspan="6" class="error">
                            <?php echo $this->__('ML_Temu_Shippinglabel_ShippingMethod_Warning_ShippingServiceNotAvailable') ?>
                    </td>
                </tr>
            </tbody>
        <?php }
        ?>
    </table>
    <?php
}
