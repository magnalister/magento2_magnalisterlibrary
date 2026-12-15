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
 * (c) 2010 - 2024 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

MLFilesystem::gi()->loadClass('Modul_Helper_Model_Service_OrderData_Normalize');

class ML_Amazon_Helper_Model_Service_OrderData_Normalize extends ML_Modul_Helper_Model_Service_OrderData_Normalize {
    
    protected $oModul = null;
    protected $setTaxToZero = false;

    /**
     * What the tax deduction did, one entry per changed value, for the order-import log.
     * @var array
     */
    protected $aTaxDeductionLog = array();

    /**
     * Shop tax rate per marketplace SKU of the current order; null marks an article the shop
     * does not know. The lookup is needed for the article lines and again for the order rate.
     * @var array
     */
    protected $aShopTaxRates = array();

    protected function getModul(){
        if($this->oModul === null ){
            $this->oModul = MLModule::gi();
        }
        return $this->oModul;
    }

    public function normalizeServiceOrderData($aOrder) {
        // The helper is a per-request singleton (ML::instance()), so one order's state would
        // otherwise decide the next one's: setTaxToZero is only ever switched on, never off.
        $this->setTaxToZero = false;
        $this->aTaxDeductionLog = array();
        $this->aShopTaxRates = array();
        $aOrder = parent::normalizeServiceOrderData($aOrder);
        $this->logTaxDeduction();
        return $aOrder;
    }

    /**
     * Whether the tax of a reverse-charge order has to be deducted from the values.
     *
     * Opt-in, and limited to self-shipped orders: for a fulfilled-by-Amazon order the final
     * tax is only published after the shipment is confirmed, so a value computed at import
     * time would be a guess.
     *
     * Kept to Amazon, reverse-charge orders, an opt-in flag and the shop systems whose order
     * writer has been checked on purpose, because every shop system books the result
     * differently. Once it has proven itself on real orders over the coming months, the
     * deduction can move into the shared normalizer for other marketplaces and shop systems.
     *
     * @return bool
     */
    protected function isTaxDeductionActive() {
        return $this->setTaxToZero
            && $this->isTaxDeductionCheckedForShop()
            && $this->getModul()->getConfig('mwstbusiness.deducttax')
            && (
                !isset($this->aOrder['MPSpecific']['FulfillmentChannel'])
                || $this->aOrder['MPSpecific']['FulfillmentChannel'] !== 'AFN'
            )
        ;
    }

    /**
     * Resolves the tax rate to deduct from the gross price of one article line.
     *
     * Follows the path the shop itself uses for an imported order: the rate the marketplace
     * reported, else the shop product's own tax class together with the delivery address,
     * else - only for an article the shop does not know - the configured fallback rate.
     * Returns null when none of them yields a rate above 0, so the caller leaves the value
     * untouched instead of inventing one.
     *
     * @param mixed $mReportedTax tax rate the marketplace delivered for this line, if any
     * @param string|null $sSku
     * @return array|null array($fRate, $sSource), or null when nothing is to be deducted
     */
    protected function getDeductibleTaxRate($mReportedTax, $sSku = null) {
        if (is_numeric($mReportedTax)) {
            // A delivered rate of 0 is an answer, not a gap: the marketplace states this line
            // carries no tax, so its value is already net and must not be reduced again.
            return (float)$mReportedTax > 0
                ? array((float)$mReportedTax, 'marketplace')
                : null
            ;
        }
        $mShopTax = empty($sSku) ? null : $this->getShopProductTaxRate($sSku);
        if ($mShopTax !== null) {
            // The shop knows the article, so its answer stands, 0 included.
            return (float)$mShopTax > 0
                ? array((float)$mShopTax, 'product')
                : null
            ;
        }
        $mFallback = $this->getModul()->getConfig('mwst.fallback');
        $mFallback = $mFallback === null ? $this->getModul()->getConfig('mwstfallback') : $mFallback;
        if (is_numeric($mFallback) && (float)$mFallback > 0) {
            return array((float)$mFallback, 'fallback');
        }
        return null;
    }

    /**
     * Reads the tax rate the shop itself would apply to an article, taking the delivery
     * address into account. Returns null when the article is unknown to the shop.
     *
     * @param string $sSku
     * @return float|null
     */
    protected function getShopProductTaxRate($sSku) {
        if (!array_key_exists($sSku, $this->aShopTaxRates)) {
            $this->aShopTaxRates[$sSku] = null;
            try {
                $oProduct = $this->findShopProduct($sSku);
                if ($oProduct->exists()) {
                    // A rate the shop cannot answer is no answer, not a 0 %: the fallback applies.
                    $mTax = $this->getTaxOfShopProduct($oProduct);
                    $this->aShopTaxRates[$sSku] = is_numeric($mTax) ? (float)$mTax : null;
                }
            } catch (Exception $oExc) {
                MLMessage::gi()->addDebug($oExc);
            }
        }
        return $this->aShopTaxRates[$sSku];
    }

    /**
     * @param string $sSku
     * @return ML_Shop_Model_Product_Abstract
     */
    protected function findShopProduct($sSku) {
        return MLProduct::factory()->getByMarketplaceSKU($sSku);
    }

    /**
     * The tax rate of a known shop article for this order's delivery address. A shop module
     * overrides it where its order writer resolves the rate differently.
     *
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @return float|string
     */
    protected function getTaxOfShopProduct($oProduct) {
        return $oProduct->getTax($this->aOrder['AddressSets']);
    }

    /**
     * @param array $aProduct one entry of the order's Products, as the marketplace delivered it
     * @return array|null see getDeductibleTaxRate()
     */
    protected function getProductTaxRate($aProduct) {
        return $this->getDeductibleTaxRate(
            isset($aProduct['Tax']) ? $aProduct['Tax'] : null,
            isset($aProduct['SKU']) ? $aProduct['SKU'] : null
        );
    }

    /**
     * The rate for the values that belong to the order rather than to one article - shipping,
     * discounts, gift wrap: the highest rate among the order's articles. The shop writers pick
     * the tax of the shipping line the same way.
     *
     * ponytail: one rate per order, so a discount on a reduced-rate article in a mixed-rate order
     * is netted at the highest rate; map each discount to its article if such orders matter.
     *
     * @return array|null array($fRate, 'order'), or null when no article yields a rate
     */
    protected function getOrderTaxRate() {
        $fMax = 0.0;
        $aProducts = isset($this->aOrder['Products']) ? $this->aOrder['Products'] : array();
        foreach ($aProducts as $aProduct) {
            $aRate = $this->getProductTaxRate($aProduct);
            if ($aRate !== null && $aRate[0] > $fMax) {
                $fMax = $aRate[0];
            }
        }
        return $fMax > 0 ? array($fMax, 'order') : null;
    }

    /**
     * Deducts the tax from one gross value and records where the rate came from.
     *
     * @param float $fGross
     * @param array|null $aRate result of getDeductibleTaxRate()
     * @param string $sLine label identifying the line in the log
     * @return float the net value, or the unchanged gross value when no rate was available
     */
    protected function deductTax($fGross, $aRate, $sLine) {
        if ($aRate === null) {
            $this->aTaxDeductionLog[] = $sLine.': unchanged - no tax rate to deduct';
            return $fGross;
        }
        $fRate = $aRate[0];
        // Two decimals, not more: the shop writers pass the value straight into the order without
        // re-rounding it, so a 4-decimal net lands verbatim in the order total and no longer
        // matches the amount the marketplace settles.
        $fNet = round($fGross / (1 + $fRate / 100), 2);
        $this->aTaxDeductionLog[] = $sLine.': '.$aRate[1].' '.$fRate.'%: '.$fGross.' -> '.$fNet;
        return $fNet;
    }

    /**
     * Applies reverse charge to a discount or gift-wrap total the way it is applied to the
     * article lines: the rate becomes 0, so the shop writers no longer take its rate for the
     * shipping line, and the value is netted at the order rate when $blDeduct is set.
     *
     * @param array $aTotal
     * @param bool $blDeduct
     */
    protected function applyReverseChargeToTotal(&$aTotal, $blDeduct) {
        if ($blDeduct) {
            $this->deductTotalTax($aTotal);
        }
        $aTotal['Tax'] = 0;
        $aTotal['ForceMPTax'] = true;
    }

    /**
     * Nets the value of a total at the order rate. The rate a total carries is not used: for a
     * self-shipped order it is either missing or derived from Amazon's order report, which is
     * not reliable enough, and the articles of the same order are netted by the shop's rate.
     *
     * @param array $aTotal
     */
    protected function deductTotalTax(&$aTotal) {
        if (!isset($aTotal['Value']) || (float)$aTotal['Value'] == 0) {
            return;
        }
        $aTotal['Value'] = $this->deductTax((float)$aTotal['Value'], $this->getOrderTaxRate(), $aTotal['Type']);
    }

    /**
     * Writes one line into the order-import log naming the rate source of every changed value.
     */
    protected function logTaxDeduction() {
        if (empty($this->aTaxDeductionLog)) {
            return;
        }
        MLLog::gi()->add(MLSetting::gi()->get('sCurrentOrderImportLogFileName'), array(
            'Info' => 'Reverse charge: tax deducted from the order values',
            'MOrderID' => isset($this->aOrder['MPSpecific']['MOrderID']) ? $this->aOrder['MPSpecific']['MOrderID'] : '',
            'Lines' => $this->aTaxDeductionLog,
        ));
    }

    protected function normalizeTotalTypeShipping(&$aTotal) {
        parent::normalizeTotalTypeShipping($aTotal);
        if ($this->isTaxDeductionActive() && $this->getModul()->getConfig('mwstbusiness.deducttax.shipping')) {
            $this->deductTotalTax($aTotal);
        }
        if ($this->aOrder['MPSpecific']['FulfillmentChannel'] == 'AFN') { //amazon payed and shipped
            if (isset($this->aOrder['MPSpecific']['Carrier'])) {
                $aTotal['Data']['Carrier'] = $this->aOrder['MPSpecific']['Carrier'];
            }
            if (isset($this->aOrder['MPSpecific']['Trackingcode'])) {
                $aTotal['Data']['Trackingcode'] = $this->aOrder['MPSpecific']['Trackingcode'];
            }
        }
        return $this;
    }

    /**
     * Whether this shop's order writer books the deducted values as they are: articles and
     * totals at the 0 % forced on them, and the shipping at the highest rate of the booked
     * lines. A writer that resolves a rate of its own for any of them takes the tax out of the
     * netted value a second time, so the deduction stays off there.
     *
     * Off here and switched on by the shop modules whose writer has been checked. Further shop
     * systems can follow once their writer has been checked or adapted.
     *
     * @return bool
     */
    protected function isTaxDeductionCheckedForShop() {
        return false;
    }

    /**
     * A discount, shipping discount or gift wrap belongs to the articles of its order. On a
     * reverse-charge order those articles are booked at 0 % whatever the deduction switch says
     * (normalizeProduct()), so the total is booked at 0 % as well; its value is netted only while
     * the opt-in deduction is active. Without the 0 % the shop writers resolve a rate of their own
     * for it, and Shopware 6, WooCommerce, Shopify and Magento end up at the fallback rate.
     *
     * @param array $aTotal
     * @param bool $blDeduct whether the value is netted while the deduction is active
     */
    protected function applyTaxFreeOrderToTotal(&$aTotal, $blDeduct) {
        if (!$this->setTaxToZero) {
            return;
        }
        $this->applyReverseChargeToTotal($aTotal, $blDeduct && $this->isTaxDeductionActive());
    }

    protected function normalizeTotalTypeAmazonDiscount(&$aTotal) {
        $this->applyTaxFreeOrderToTotal($aTotal, true);
        return $this;
    }

    protected function normalizeTotalTypeGiftWrap(&$aTotal) {
        // the shops name the line after Code, like osCommerce and Veyton: "Gift wrap for SKU: paper"
        if (empty($aTotal['Code']) && isset($aTotal['Data']['SKU']) && (string)$aTotal['Data']['SKU'] !== '') {
            $sPaper = isset($aTotal['Data']['Paper']) ? trim($aTotal['Data']['Paper']) : '';
            if ($sPaper !== '') {
                $sKey = 'ML_AMAZON_LABEL_GIFTWRAP_TITLE_WITH_PAPER';
            } elseif ((float)$aTotal['Value'] == 0) {
                // no paper and no price: the buyer only sent a gift message, nothing is wrapped
                $sKey = 'ML_AMAZON_LABEL_GIFTMESSAGE_TITLE';
            } else {
                $sKey = 'ML_AMAZON_LABEL_GIFTWRAP_TITLE';
            }
            $aTotal['Code'] = MLI18n::gi()->get($sKey, array('SKU' => $aTotal['Data']['SKU'], 'Paper' => $sPaper));
        }
        if ((float)$aTotal['Value'] == 0) {
            // a free wrap books at 0 %, so its line cannot raise the shipping tax, which the shops take from the highest line rate
            $aTotal['Tax'] = 0;
            $aTotal['ForceMPTax'] = true;
        }
        $this->applyTaxFreeOrderToTotal($aTotal, true);
        return $this;
    }

    /**
     * A shipping discount offsets the shipping costs, so it is netted only together with them.
     */
    protected function normalizeTotalTypeAmazonShippingDiscount(&$aTotal) {
        $this->applyTaxFreeOrderToTotal($aTotal, (bool)$this->getModul()->getConfig('mwstbusiness.deducttax.shipping'));
        return $this;
    }

    protected function getPaymentCode($aTotal, $sPaymentMethodConfigKey = 'orderimport.paymentmethod') {//till this version amazon doesn't send any paymentmethod information
        $sPaymentMethodConfigKey = 
            ($this->aOrder['MPSpecific']['FulfillmentChannel'] == 'AFN' && $this->getModul()->getConfig('orderimport.fbapaymentmethod') !== null) 
            ? 'orderimport.fbapaymentmethod'
            : 'orderimport.paymentmethod'
        ;
        return parent::getPaymentCode($aTotal, $sPaymentMethodConfigKey);
    }
    
    protected function getShippingCode($aTotal) {//till this version amazon doesn't send any paymentmethod information
        if ($this->aOrder['MPSpecific']['FulfillmentChannel'] == 'AFN' && $this->getModul()->getConfig('orderimport.fbashippingmethod') !== null) { //amazon payed and shipped
            $sStatusKey = 'orderimport.fbashippingmethod';
        }else{
            $sStatusKey = 'orderimport.shippingmethod';
        }
        if ('textfield' === $this->getModul()->getConfig($sStatusKey)) {
            $sPayment = $this->getModul()->getConfig($sStatusKey.'.name');
            return $sPayment == '' ? MLModule::gi()->getMarketPlaceName() : $sPayment;
        } elseif($this->getModul()->getConfig($sStatusKey) === null){//'matching'
            return MLModule::gi()->getMarketPlaceName();
        }else{
            return $this->getModul()->getConfig($sStatusKey);
        }
    }
    
    protected function normalizeOrder () {
        parent::normalizeOrder();
        $this->aOrder['Order']['Payed'] = true;
        $this->aOrder['Order']['PaymentStatus'] = MLModule::gi()->getConfig('orderimport.paymentstatus');
        if ($this->aOrder['MPSpecific']['FulfillmentChannel'] === 'AFN') { //amazon payed and shipped
            $this->aOrder['Order']['Shipped'] = true;
            $this->aOrder['Order']['Status'] = MLModule::gi()->getConfig('orderstatus.fba');
        }
        return $this;
    }
    
    protected function normalizeProduct (&$aProduct, $fDefaultTax) {
        if ($this->setTaxToZero) {
            // The rate has to be read before it is zeroed: once ForceMPTax carries a 0, the
            // shop adapter takes that rate verbatim and never consults the product any more.
            if ($this->isTaxDeductionActive() && isset($aProduct['Price'])) {
                $aProduct['Price'] = $this->deductTax(
                    (float)$aProduct['Price'],
                    $this->getProductTaxRate($aProduct),
                    'product '.(empty($aProduct['SKU']) ? '(no sku)' : $aProduct['SKU'])
                );
            }
            $aProduct['Tax'] = 0;
            $aProduct['ForceMPTax'] = true;
        }

        // discount for product or shipping: Tax follows the highest product tax
        if ($aProduct['SKU'] == MLModule::gi()->getConfig('orderimport.amazonpromotionsdiscount.products_sku')
            || $aProduct['SKU'] == MLModule::gi()->getConfig('orderimport.amazonpromotionsdiscount.shipping_sku')
        ) {
            $fTaxMax = 0.00;
            foreach ($this->aOrder['Products'] as $aPr) {
                if (    isset($aPr['Tax'])
                     && is_numeric($aPr['Tax'])
                     && $aPr['Tax'] > $fTaxMax
                ) {
                    $fTaxMax = $aPr['Tax'];
                }
            }
            $aProduct['Tax'] = $fTaxMax;
        }
        parent::normalizeProduct($aProduct, $fDefaultTax);
        $aProduct['StockSync'] =
            (MLModule::gi()->getConfig('stocksync.frommarketplace') == 'rel' && $this->aOrder['MPSpecific']['FulfillmentChannel'] != 'AFN')
            || MLModule::gi()->getConfig('stocksync.frommarketplace') == 'fba'
        ;

        return $this;
    }
    
    protected function normalizeMpSpecific () {
        parent::normalizeMpSpecific();
        if (array_key_exists('FulfillmentChannel', $this->aOrder['MPSpecific'])) {
            switch ($this->aOrder['MPSpecific']['FulfillmentChannel']){
                case 'MFN-Prime':
                    $sTitle = MLModule::gi()->getMarketPlaceName(false) . ' Prime';
                    break;
                case 'AFN':
                    $sTitle = MLModule::gi()->getMarketPlaceName(false) . 'FBA';
                    break;
                default :
                    $sTitle = MLModule::gi()->getMarketPlaceName(false);
                    break;
            }
            $this->aOrder['MPSpecific']['InternalComment'] =
                sprintf(MLI18n::gi()->get('ML_GENERIC_AUTOMATIC_ORDER_MP_SHORT'), $sTitle)."\n".
                MLI18n::gi()->get('ML_LABEL_MARKETPLACE_ORDER_ID').': '.$this->aOrder['MPSpecific']['MOrderID']."\n\n"
                .$this->aOrder['Order']['Comments'];
        }
        // Same row type as eBay's Seller Hub link: the key is the row title in the magnalister order details
        if (!empty($this->aOrder['MPSpecific']['SellerCentralUrl'])) {
            $this->aOrder['MPSpecific']['Amazon Seller Central'] = sprintf(MLI18n::gi()->{'amazon_order_detail_information_to_seller_central'}, $this->aOrder['MPSpecific']['SellerCentralUrl']);
            unset($this->aOrder['MPSpecific']['SellerCentralUrl']);
        }
        return $this;
    }

    /**
     * Whether the marketplace already decided this order's tax and sent it as binding.
     *
     * An article line arrives with ForceMPTax set when its rate must be taken as delivered
     * instead of recalculated. For a fulfilled-by-Amazon order that is the rate from the VAT
     * Invoice Data Report, which is Amazon's final decision and the rate on the invoice the
     * buyer received - so deriving a different one here would put the shop order and that
     * invoice in conflict.
     *
     * The rate has to be greater than zero: outside the report case the flag is only set when
     * the rate is already zero, where this changes nothing.
     *
     * @return bool
     */
    protected function hasMarketplaceTax() {
        if (empty($this->aOrder['Products']) || !is_array($this->aOrder['Products'])) {
            return false;
        }
        foreach ($this->aOrder['Products'] as $aProduct) {
            if (is_array($aProduct)
                && !empty($aProduct['ForceMPTax'])
                && isset($aProduct['Tax'])
                && is_numeric($aProduct['Tax'])
                && (float)$aProduct['Tax'] > 0
            ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Filling $aOrder['AddressSets']['Shipping']['UstId'] with $aOrder['AddressSets']['Main']['UstId']
     */
    protected function normalizeAddressSets() {
        parent::normalizeAddressSets();
        if (!isset($this->aOrder['AddressSets']['Shipping']['UstId']) && isset($this->aOrder['AddressSets']['Main']['UstId'])) {
            $this->aOrder['AddressSets']['Shipping']['UstId'] = $this->aOrder['AddressSets']['Main']['UstId'];
        }
        // set the property flag for intra-community reverse-charge
        // Reverse-charge only applies to intra-community deliveries (different EU countries)
        // NOT for domestic sales (e.g., DE → DE)
        if(MLModule::gi()->getConfig('mwstbusiness') &&
            !empty($this->aOrder['AddressSets']['Main']['UstId']) &&
            !empty($this->aOrder['AddressSets']['Main']['Company'])) {

            // Get seller/warehouse country from configured sender address
            // Fallback chain: ShipFromCountry (API) → configured warehouse → Amazon site
            $sSellerCountry = '';

            // Priority 1: ShipFromCountry from API (if available in future)
            if (!empty($this->aOrder['MPSpecific']['ShipFromCountry'])) {
                $sSellerCountry = strtoupper($this->aOrder['MPSpecific']['ShipFromCountry']);
            }

            // Priority 2: Configured warehouse country from "Absenderadresse" setting
            if (empty($sSellerCountry)) {
                $aWarehouseCountry = MLModule::gi()->getConfig('orderstatus.shippedaddress.countrycode');
                if (is_array($aWarehouseCountry)) {
                    // Get first non-empty country code from warehouse config
                    foreach ($aWarehouseCountry as $sCountry) {
                        if (!empty($sCountry)) {
                            $sSellerCountry = strtoupper($sCountry);
                            break;
                        }
                    }
                }
            }

            // Priority 3: Amazon site as last fallback
            if (empty($sSellerCountry)) {
                $sSellerCountry = strtoupper(MLModule::gi()->getConfig('site'));
            }

            // Get buyer/delivery country from shipping address, fallback to main address
            $sBuyerCountry = '';
            if (!empty($this->aOrder['AddressSets']['Shipping']['CountryCode'])) {
                $sBuyerCountry = strtoupper($this->aOrder['AddressSets']['Shipping']['CountryCode']);
            } elseif (!empty($this->aOrder['AddressSets']['Main']['CountryCode'])) {
                $sBuyerCountry = strtoupper($this->aOrder['AddressSets']['Main']['CountryCode']);
            }

            // Only apply tax exemption for intra-community deliveries (different countries)
            if (!empty($sSellerCountry) && !empty($sBuyerCountry) && $sSellerCountry !== $sBuyerCountry
                && !$this->hasMarketplaceTax()
            ) {
                $this->setTaxToZero = true;
            }
        }
        return $this;
    }
}
