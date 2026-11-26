<?php
/* @var $this  ML_Temu_Controller_Temu_ShippingLabel_Upload_Orderlist */
/* @var $oList ML_Temu_Model_List_Temu_Order */
/* @var $aStatistic array */
 if (!class_exists('ML', false))
     throw new Exception();
?><?php
$iRow = 0;
$aOrders = $oList->getList();
?><table class="ml-plist-table"><?php
$this->includeView('widget_list_order_list_head', array('oList' => $oList, 'aStatistic' => $aStatistic));
foreach ($aOrders as $aOrder) {
    ?><tbody class="<?php echo $iRow % 2 == 0 ? 'even' : 'odd' ?>" id="orderlist-<?php echo isset($aOrder['MOrderID'])?$aOrder['MOrderID']:''; ?>"><?php
            $this->includeView('widget_list_order_list_order', array('aOrder' => $aOrder, 'oList' => $oList));
            $iRow++;
            ?></tbody><?php
    }
    ?>
</table>