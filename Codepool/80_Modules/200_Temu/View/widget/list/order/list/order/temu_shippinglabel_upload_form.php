<?php
/* @var $this  ML_Temu_Controller_Temu_ShippingLabel_Upload_Form */
/* @var $oList ML_Temu_Model_List_Temu_Order_Form */
 if (!class_exists('ML', false))
     throw new Exception();

if (!isset($aOrder['Products']) || !is_array($aOrder['Products'])) {
    return;
}

$iRow = 0;
foreach ($aOrder['Products'] as $aProduct) {
    ?>
    <tbody class=" <?php echo $iRow % 2 == 0 ? 'even' : 'odd' ?>">
        <tr class="main">
            <?php foreach ($oList->getHead() as $sHead => $aHead) { ?>
                <th class="cell-<?php echo $aHead['type']; ?>">
                    <?php $this->includeView('widget_list_order_cell_temu_form_' . $aHead['type'], array('aOrder' => $aOrder, 'aProduct' => $aProduct)); ?>
                </th>
                <?php
            }
            $iRow++;
            ?>
        </tr>
    </tbody> <?php
}
