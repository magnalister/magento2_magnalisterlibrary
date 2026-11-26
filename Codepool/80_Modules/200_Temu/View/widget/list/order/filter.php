<?php
/* @var $this  ML_Temu_Controller_Temu_ShippingLabel_Upload_Orderlist */
/* @var $oList ML_Temu_Model_List_Temu_Order */
/* @var $aStatistic array */
 if (!class_exists('ML', false))
     throw new Exception();
?>
<form action="<?php echo $this->getCurrentUrl() ?>" method="post" class="js-mlFilter">
    <div>
        <?php
        foreach (MLHttp::gi()->getNeededFormFields() as $sName => $sValue) {
            ?><input type="hidden" name="<?php echo $sName ?>" value="<?php echo $sValue ?>" /><?php
        }
        ?><input type="hidden" name="<?php echo MLHttp::gi()->parseFormFieldName('filter[current]') ?>" value="<?php echo $aStatistic['iCurrentPage'] ?>" /><?php

        foreach ($oList->getFilters() as $sFilterName => $mFilter) {
            if (is_object($mFilter)) {
                /** @var $mFilter ML_Productlist_Model_ProductListDependency_Abstract */
                echo $mFilter->renderFilter($this, $sFilterName);
            } else {
                try {
                    $this->includeView('widget_list_order_filter_' . $mFilter['type'] . '_snippet', array('aFilter' => $mFilter));
                } catch (ML_Filesystem_Exception $oEx) {
                    print_r($mFilter);
                }
            }
        }
        ?>
    </div>
</form>
