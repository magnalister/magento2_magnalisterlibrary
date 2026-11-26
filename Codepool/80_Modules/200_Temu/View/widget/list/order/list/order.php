<?php
/* @var $this  ML_Temu_Controller_Temu_ShippingLabel_Upload_Orderlist */
/* @var $oList ML_Temu_Model_List_Temu_Order */
 if (!class_exists('ML', false))
     throw new Exception();
?>
<tr class="main" data-actionTopForm="<?php echo $this->getRowAction($aOrder); ?>">
    <?php if ($this->isSelectable()) {
        $blDisableCheckbox = !empty($aOrder['PackageSn']) || !empty($aOrder['hasError']);
    ?>
    <th class="cell-magnalisterSelectionRow">
        <?php if (!$blDisableCheckbox) { ?>
            <?php foreach (MLHttp::gi()->getNeededFormFields() as $sName => $sValue) { ?>
                <input type="hidden" name="<?php echo $sName ?>" value="<?php echo $sValue ?>" />
            <?php } ?>
            <input type="hidden" name="<?php echo MLHttp::gi()->parseFormFieldName('method') ?>" value="deleteFromSelection" />
            <input <?php echo $aOrder['isselected'] ? 'checked="checked"' : '' ?> title="<?php echo $aOrder['MOrderID'] ?>" class="js-mlFilter-activeRowCheckBox" name="<?php echo MLHttp::gi()->parseFormFieldName('method') ?>" value="addToSelection" type="checkbox" />
        <?php } ?>
    </th>
     <?php } ?>
    <?php foreach ($oList->getHead() as $sHead => $aHead) { ?>
        <th class="cell<?php echo isset($aHead['type'])? '-'.$aHead['type']:'' ?>">
            <?php
            if (isset($aHead['type'])) {
                $this->includeView('widget_list_order_cell_temu_orderlist_' . $aHead['type'], array('aOrder' => $aOrder, 'sHead' => $sHead));
            } else {
                echo $aOrder[$sHead];
            }
            ?>
        </th>
    <?php } ?>
</tr>
