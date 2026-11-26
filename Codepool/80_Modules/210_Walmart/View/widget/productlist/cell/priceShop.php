<?php
/* @var $this  ML_Productlist_Controller_Widget_ProductList_Abstract */
/* @var $oList ML_Productlist_Model_ProductList_Abstract */
/* @var $oProduct ML_Shop_Model_Product_Abstract */
if (!class_exists('ML', false))
    throw new Exception();
// Walmart prices are net (US sales tax is added at checkout), so the shop
// price is shown net too, next to the net Walmart price of the same row.
?>
<?php if ($this instanceof ML_Productlist_Controller_Widget_ProductList_Abstract) { ?>
    <?php echo $oProduct->getShopPrice(false, true) ?>
<?php } ?>
