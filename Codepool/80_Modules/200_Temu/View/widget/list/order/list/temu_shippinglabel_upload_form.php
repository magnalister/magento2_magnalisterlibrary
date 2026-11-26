<?php
/* @var $this  ML_Temu_Controller_Temu_ShippingLabel_Upload_Form */
/* @var $oList ML_Temu_Model_List_Temu_Order_Form */
/* @var $aStatistic array */
 if (!class_exists('ML', false))
     throw new Exception();
?>
<?php
$aOrders = $oList->getList();
if (empty($aOrders)) {
    ?>
    <div class="ml-message ml-warning">
        <?php echo $this->__('ML_Temu_Shippinglabel_Upload_Form_Tooltip') ?>
    </div>
    <?php
    return;
}
foreach ($aOrders as $aOrder) {
    $sMOrderID = ML_Temu_Model_List_Temu_Order_Form::getMOrderID($aOrder);
    ?>
    <table class="ml-plist-table">
        <thead>
            <tr>
                <th colspan="6" class="dark">
                    <div style="float:left"><?php echo 'Temu-' . $this->__('ML_LABEL_ORDER_ID') . ' ' . $sMOrderID; ?></div>
                </th>
            </tr>
        </thead>
        <?php
        $this->includeView('widget_list_order_cell_temu_form_shippinginformation', array('aOrder' => $aOrder, 'oList' => $oList));
        ?>
    </table>
    <?php
}
