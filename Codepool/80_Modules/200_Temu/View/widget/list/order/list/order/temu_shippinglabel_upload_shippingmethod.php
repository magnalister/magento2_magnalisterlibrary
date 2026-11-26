<?php
/* @var $this  ML_Temu_Controller_Temu_ShippingLabel_Upload_ShippingMethod */
/* @var $oList ML_Temu_Model_List_Temu_Order_ShippingMethod */
 if (!class_exists('ML', false))
     throw new Exception();

$sMOrderID = isset($aOrder['MOrderID']) ? $aOrder['MOrderID'] : '';
$iRow = 0;
foreach ($aOrder['shippingservice'] as $aShippingMethod) {
    ?>
    <tbody class="<?php echo $iRow % 2 == 0 ? 'even' : 'odd' ?>">
        <tr class="main">
            <td>
                <input <?php echo $iRow == 0 ? ' checked="checked" ' : '' ?> name="<?php echo MLHttp::gi()->parseFormFieldName('shippingserviceid[' . $sMOrderID . ']') ?>" type="radio" value="<?php echo htmlentities(json_encode($aShippingMethod), ENT_COMPAT | ENT_HTML401 | ENT_QUOTES, 'UTF-8') ?>" />
            </td>
            <?php foreach ($oList->getHead() as $sHead => $aHead) { ?>
                <td class="cell-<?php echo $aHead['type']; ?>">
                    <?php $this->includeView('widget_list_order_cell_temu_shippingmethod_' . $aHead['type'], array('aOrder' => $aOrder, 'aShippingMethod' => $aShippingMethod)); ?>
                </td>
            <?php
            }
            $iRow++;
            ?>
        </tr>
    </tbody> <?php
}
