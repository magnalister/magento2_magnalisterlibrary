<?php
/*
 * 888888ba                 dP  .88888.                    dP
 * 88    `8b                88 d8'   `88                   88
 * 88aaaa8P' .d8888b. .d888b88 88        .d8888b. .d8888b. 88  .dP  .d8888b.
 * 88   `8b. 88ooood8 88'  `88 88   YP88 88ooood8 88'  `"" 88888"   88'  `88
 * 88     88 88.  ... 88.  .88 Y8.   .88 88.  ... 88.  ... 88  `8b. 88.  .88
 * dP     dP `88888P' `88888P8  `88888'  `88888P' `88888P' dP   `YP `88888P'
 *
 *                          m a g n a l i s t e r
 *                                      boost your Online-Shop
 *
 * -----------------------------------------------------------------------------
 * (c) 2010 - 2026 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

/* @var $this  ML_Temu_Controller_Temu_ShippingLabel_Upload_Form */
/* @var $oList ML_Temu_Model_List_Temu_Order_Form */
/* @var $aOrder array */
 if (!class_exists('ML', false))
     throw new Exception();

$sMOrderID = ML_Temu_Model_List_Temu_Order_Form::getMOrderID($aOrder);
$sIdent = MLHttp::gi()->parseFormFieldName($sMOrderID);
$sHtmlId = str_replace(array('[', ']'), '_', $sIdent);

$fLength = isset($aOrder['Length']) ? $aOrder['Length'] : 30;
$fWidth = isset($aOrder['Width']) ? $aOrder['Width'] : 20;
$fHeight = isset($aOrder['Height']) ? $aOrder['Height'] : 15;
$fTotalWeight = isset($aOrder['TotalWeight']) ? $aOrder['TotalWeight'] : 0.5;
$sDimensionUnit = 'cm';
$sWeightUnit = 'kg';
?>
<tbody class="even ml-shippinglabel-form ml-shippinglabel-form-upload" id="orderlist-<?php echo $sMOrderID ?>">
    <tr>
        <td colspan="6">
            <table class="fullWidth">
                <tr>
                    <td>
                        <table>
                            <tbody>
                                <tr>
                                    <td colspan="2"><?php echo $this->__('ML_Temu_Shippinglabel_Form_Shipping_Information_Label') ?>:</td>
                                </tr>
                                <tr>
                                    <td><?php echo $this->__('ML_Temu_Shippinglabel_Form_Package_Dimension_Label') ?>:</td>
                                    <td>
                                        <div class="ml-amazon-shipping-size">
                                            <div class="normal size">
                                                <label for="<?php echo $sHtmlId . 'length' ?>"><?php echo $this->__('ML_Temu_Shippinglabel_Package_Length') ?>:</label>
                                                <input class="ml-shippinglabel-size" id="<?php echo $sHtmlId . 'length' ?>" type="text" name="<?php echo MLHttp::gi()->parseFormFieldName('length[' . $sMOrderID . ']') ?>" value="<?php echo $fLength ?>"/>
                                                <?php echo $sDimensionUnit ?>&nbsp;&nbsp;
                                            </div>
                                            <div class="normal size">
                                                <label for="<?php echo $sHtmlId . 'width' ?>"><?php echo $this->__('ML_Temu_Shippinglabel_Package_Width') ?>:</label>
                                                <input class="ml-shippinglabel-size" type="text" id="<?php echo $sHtmlId . 'width' ?>" name="<?php echo MLHttp::gi()->parseFormFieldName('width[' . $sMOrderID . ']') ?>" value="<?php echo $fWidth ?>"/>
                                                <?php echo $sDimensionUnit ?>&nbsp;
                                            </div>
                                            <div class="normal size">
                                                <label for="<?php echo $sHtmlId . 'height' ?>"><?php echo $this->__('ML_Temu_Shippinglabel_Package_Height') ?>:</label>
                                                <input class="ml-shippinglabel-size" type="text" id="<?php echo $sHtmlId . 'height' ?>" name="<?php echo MLHttp::gi()->parseFormFieldName('height[' . $sMOrderID . ']') ?>" value="<?php echo $fHeight ?>"/>
                                                <?php echo $sDimensionUnit ?>&nbsp;&nbsp;
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td><?php echo $this->__('ML_Temu_Shippinglabel_Weight') ?>:</td>
                                    <td>
                                        <input type="text"
                                               class="ml-shippinglabel-size ml-shippinglabel-weight-<?php echo $sMOrderID ?>"
                                               name="<?php echo MLHttp::gi()->parseFormFieldName('weight[' . $sMOrderID . ']') ?>"
                                               value="<?php echo $fTotalWeight ?>"/>
                                        <span class="normal"><?php echo $sWeightUnit ?></span>
                                        <span class="infoTextGray"><?php echo $this->__('ML_Temu_Shippinglabel_Form_Weight_Notice') ?></span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><?php echo $this->__('ML_LABEL_SHIPPING_DATE') ?>:</td>
                                    <td>
                                        <select name="<?php echo MLHttp::gi()->parseFormFieldName('date[' . $sMOrderID . ']'); ?>">
                                            <?php
                                            foreach (array(
                                                date('d.m.Y', time()),
                                                date('d.m.Y', time() + 24 * 60 * 60),
                                                date('d.m.Y', time() + 2 * 24 * 60 * 60),
                                             ) as $sDate) {
                                                ?>
                                                <option value="<?php echo $sDate ?>"><?php echo $sDate ?></option>
                                            <?php } ?>
                                        </select>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</tbody>
