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

MLFilesystem::gi()->loadClass('Listings_Controller_Widget_Listings_InventoryAbstract');

class ML_Temu_Controller_Temu_Listings_Inventory extends ML_Listings_Controller_Widget_Listings_InventoryAbstract {

    protected $aParameters = array('controller');
    protected $blLoadShopDataByAjax = true;
    protected $blTrimShopDataSku = true;

    /** @var bool True when the API signalled that an ImportInventory run was queued for this merchant. */
    protected $bImportPending = false;

    public function __construct() {
        parent::__construct();
        $this->saveDeletedLocally = false;
    }

    public function getEmptyDataLabel() {
        if ($this->bImportPending && empty($this->search)) {
            return 'ML_TEMU_INVENTORY_IMPORT_PENDING';
        }
        return parent::getEmptyDataLabel();
    }

    public static function getTabTitle() {
        return MLI18n::gi()->get('ML_GENERIC_INVENTORY');
    }

    protected function getFields() {
        $oI18n = MLI18n::gi();
        return array(
            'SKU' => array(
                'Label' => $oI18n->ML_LABEL_SKU,
                'Sorter' => 'sku',
                'Getter' => 'getSKU',
                'Field' => null,
                'ShopData' => true,
            ),
            'Title' => array(
                'Label' => $oI18n->ML_LABEL_SHOP_TITLE,
                'Sorter' => null,
                'Getter' => 'getItemShopTitle',
                'Field' => null,
                'ShopData' => true,
            ),
            'Price' => array(
                'Label' => $oI18n->ML_LABEL_SHOP_PRICE.' / '.MLModule::gi()->getMarketPlaceName(false).' '.$oI18n->ML_GENERIC_PRICE.
                    '<br>'.$oI18n->ML_LABEL_SHOP_PRICE_NETTO.' / '.MLModule::gi()->getMarketPlaceName(false).' '.$oI18n->ML_LABEL_NETTO.'-'.$oI18n->ML_GENERIC_PRICE,
                'Sorter' => 'price',
                'Getter' => 'getItemPrice',
                'Field' => null,
                'ShopData' => true,
            ),
            'Quantity' => array(
                'Label' => $this->__('ML_STOCK_SHOP_STOCK_TEMU'),
                'Sorter' => null,
                'Getter' => 'getQuantities',
                'Field' => null,
                'ShopData' => true,
            ),
            'LastSync' => array(
                'Label' => $this->__('ML_LAST_SYNC'),
                'Sorter' => 'lastsync',
                'Getter' => 'getLastSync',
                'Field' => null,
            ),
            'DateAdded' => array(
                'Label' => $oI18n->ML_GENERIC_CHECKINDATE,
                'Sorter' => 'dateadded',
                'Getter' => 'getItemDateAdded',
                'Field' => null,
            ),
            'Status' => array(
                'Label' => $oI18n->ML_GENERIC_STATUS,
                'Sorter' => null,
                'Getter' => 'getStatus',
                'Field' => null,
            ),
            'Note' => array(
                'Label' => $oI18n->ML_TEMU_NOTE_LABEL,
                'Sorter' => null,
                'Getter' => 'getNote',
                'Field' => null,
            ),
        );
    }

    protected function getSKU($item) {
        $html = '<td>' . $item['SKU'] . '</td>';
        if (!empty($item['editUrl'])) {
            $addStyle = (empty($item['ShopTitle']) || $item['ShopTitle'] === '&mdash;') ? 'style="color:#e31e1c;"' : '';
            $html = '<td><div class="product-link" ><a '. $addStyle .' class="ml-js-noBlockUi" href="' . $item['editUrl'] . '" target="_blank" title="' . MLI18n::gi()->ML_LABEL_EDIT . '">' . $item['SKU'] . '</a></div></td>';
        }

        return $html;
    }

    /**
     * Localize an API-provided label of the form "Human Text\n\n[i18n_key]".
     * Resolves ML_TEMU_<UPPER(key)> against the plugin MLI18n catalog and falls
     * back to the human text (bracket stripped) when no key exists. Labels with
     * no bracket are returned trimmed and unchanged. Result is HTML (i18n values
     * may contain entities) — do NOT html-escape the return value.
     *
     * @param string $label
     * @return string
     */
    protected function localizeApiLabel($label) {
        if (!is_string($label) || $label === '') {
            return '';
        }
        if (preg_match('/^(.*?)\s*\[([a-z0-9_]+)\]\s*$/s', $label, $aMatch)) {
            $sText = trim($aMatch[1]);
            $sKey  = 'ML_TEMU_' . strtoupper($aMatch[2]);
            // MLI18n has blDefaultValue=true: a missing key returns the key string itself.
            $sTranslated = MLI18n::gi()->get($sKey);
            if ($sTranslated !== $sKey && $sTranslated !== '') {
                return $sTranslated;
            }
            return $sText;
        }
        return trim($label);
    }

    protected function getStatus($item) {
        $oI18n = MLI18n::gi();

        $displayLabel = isset($item['DisplayLabel']) ? $item['DisplayLabel'] : '';

        if ($displayLabel !== '') {
            return '<td>' . $this->localizeApiLabel($displayLabel) . '</td>';
        }

        $status = isset($item['Status']) ? $item['Status'] : '';

        $statusMap = array(
            'Active'     => $oI18n->ML_TEMU_STATUS_ACTIVE,
            'InActive'   => $oI18n->ML_TEMU_STATUS_INACTIVE,
            'Incomplete' => $oI18n->ML_TEMU_STATUS_INCOMPLETE,
            'Draft'      => $oI18n->ML_TEMU_STATUS_DRAFT,
            'Deleted'    => $oI18n->ML_TEMU_STATUS_DELETED,
        );

        if (isset($statusMap[$status])) {
            return '<td>' . $statusMap[$status] . '</td>';
        }

        return '<td>' . htmlspecialchars($status) . '</td>';
    }

    protected function getNote($item) {
        $oI18n = MLI18n::gi();
        $subStatus = isset($item['SubStatus']) ? $item['SubStatus'] : '';

        $noteMap = array(
            'ACTIVE_AT_RISK'           => $oI18n->ML_TEMU_NOTE_ACTIVE_AT_RISK,
            'CLOSE'                    => $oI18n->ML_TEMU_NOTE_CLOSE,
            'BLOCK'                    => $oI18n->ML_TEMU_NOTE_BLOCK,
            'OUT_OF_STOCK'             => $oI18n->ML_TEMU_NOTE_OUT_OF_STOCK,
            'PRICING_UNDER_ASSESSMENT' => $oI18n->ML_TEMU_NOTE_PRICING_UNDER_ASSESSMENT,
            'AUDIT_IN_PROCESS'         => $oI18n->ML_TEMU_NOTE_AUDIT_IN_PROCESS,
            'PRICING_FAILURE'          => $oI18n->ML_TEMU_NOTE_PRICING_FAILURE,
            'PRODUCT_TO_BE_COMPLETE'   => $oI18n->ML_TEMU_NOTE_PRODUCT_TO_BE_COMPLETE,
            'DELETE_PRICE_TERMINATION' => $oI18n->ML_TEMU_NOTE_DELETE_PRICE_TERMINATION,
        );

        $aNotes = array();
        if (isset($noteMap[$subStatus])) {
            $aNotes[] = $noteMap[$subStatus];
        }

        // Message stored by the API for this product (upload warnings, Seller Center guidance,
        // failed price/stock updates). Untrusted text, so it is escaped.
        $lastError = isset($item['LastError']) && is_string($item['LastError']) ? trim($item['LastError']) : '';
        if ($lastError !== '') {
            $aNotes[] = '<div class="ml-temu-last-error" style="font-size:11px;color:#e67e00;">'
                . nl2br(htmlspecialchars($lastError, ENT_QUOTES, 'UTF-8'))
                . '</div>';
        }

        return '<td>' . implode('', $aNotes) . '</td>';
    }

    protected function getTemuLink($item) {
        return '<td>' . $item['TemuId'] . '</td>';
    }

    protected function manipulateSortParameter($aSort) {
        $aSort['lastsync'] = 'DateUpdated';
        return $aSort;
    }

    protected function getItemDateAdded($item) {
        return '<td>' . date("d.m.Y", $item['DateAdded']) . ' &nbsp;&nbsp;<span class="small">' . date("H:i", $item['DateAdded']) . '</span></td>';
    }

    public function prepareData() {
        $result = $this->getInventory();
        if ($result !== false && !empty($result['IMPORT_PENDING'])) {
            $this->bImportPending = true;
        }
        if (($result !== false) && !empty($result['DATA'])) {
            $this->aData = $result['DATA'];
            foreach ($this->aData as &$item) {

                $item['SKU'] = html_entity_decode(fixHTMLUTF8Entities($item['SKU']));
//                $item['aProductData'] = json_decode($item['ProductData']);
                $item['ItemTitle'] = isset($item['aProductData']->productName) ?fixHTMLUTF8Entities($item['aProductData']->productName) : '---';
                $item['Currency'] = 'EUR'; //always EUR for now
                $item['DateAdded'] = strtotime($item['DateAdded']);
                $item['LastSync'] = strtotime($item['DateUpdated']);

                $item['ShippingCost'] = 0.00;

                // determine shipping cost
                // try {
                //     /** @var ML_Temu_Helper_Model_Table_Temu_PrepareData $oPrepareHelper */
                //     $oPrepareHelper = MLHelper::gi('Model_Table_Temu_PrepareData');

                //     $oPrepareHelper
                //         ->setPrepareList(null)
                //         ->setProduct($oProduct)
                //         ->setMasterProduct($oProduct);

                //     $aPrepareData = $oPrepareHelper->getPrepareData(array(
                //         'ShippingCost' => array('optional' => array('active' => true))
                //     ), 'value');
                //         $item['ShippingCost'] = $aPrepareData['ShippingCost'];
                // } catch (Exception $oExcc) {
                //     $item['ShippingCost'] = 0.00;
                // }
            }
            unset($result);
        }
    }

    /**
     * FEAT-052: render the price-review badge for a row (parallel to the product
     * status). Returns '' for price_none / missing. The localized label is HTML
     * (may contain entities) and is NOT escaped; the reject reason is untrusted
     * and IS escaped into the title attribute.
     *
     * @param array $item
     * @return string
     */
    protected function getPriceBadge($item) {
        $status = isset($item['PriceDisplayStatus']) ? $item['PriceDisplayStatus'] : '';
        if ($status === '' || $status === 'price_none') {
            return '';
        }

        $label = $this->localizeApiLabel(isset($item['PriceDisplayLabel']) ? $item['PriceDisplayLabel'] : '');

        if ($status === 'price_pending') {
            $suffix = '';
            if (isset($item['PendingBasePrice']) && $item['PendingBasePrice'] !== null && $item['PendingBasePrice'] !== ''
                && isset($item['PendingCurrency']) && $item['PendingCurrency'] !== null && $item['PendingCurrency'] !== '') {
                $suffix = ' &mdash; ' . MLPrice::factory()->format($item['PendingBasePrice'], $item['PendingCurrency']);
            }
            return '<div class="ml-temu-price-badge" style="margin-top:3px;font-size:11px;color:#e67e00;">&#9203; ' . $label . $suffix . '</div>';
        }

        if ($status === 'price_rejected') {
            $reason = (isset($item['PriceRejectReason']) && $item['PriceRejectReason'] !== null && $item['PriceRejectReason'] !== '')
                ? $item['PriceRejectReason'] : '';
            $title = ($reason !== '') ? ' title="' . htmlspecialchars($reason, ENT_QUOTES) . '"' : '';
            return '<div class="ml-temu-price-badge" style="margin-top:3px;font-size:11px;color:#e31e1c;"' . $title . '>&#9940; ' . $label . '</div>';
        }

        return '';
    }

    /**
     * Shop data (cached for all marketplaces) plus net price and tax (the Temu gross price is computed with it).
     *
     * @param array $item
     * @return array
     */
    protected function addShopProductData($item) {
        $item = parent::addShopProductData($item);
        $item['ShopNetPrice'] = $this->isShopDataPlaceholder($item['ShopPrice']) ? self::SHOPDATA_LOADING : '&mdash;';
        $item['Tax'] = 0;
        $oProduct = $this->getShopProductOfItem($item);
        if ($oProduct !== null) {
            try {
                $item['ShopNetPrice'] = $oProduct->getShopPrice(false);
                $item['Tax'] = $oProduct->getTax();
            } catch (Exception $oExc) {
                MLMessage::gi()->addDebug($oExc);
            }
        }
        return $item;
    }

    /**
     * @return ML_Temu_Helper_VariantPriceAlignment
     */
    protected function getPriceAlignment() {
        return MLHelper::gi('VariantPriceAlignment');
    }

    /**
     * Badge for a row whose base price is overridden by the colour price alignment.
     * Returns '' while the shop data is loaded by ajax, for a product that is not in the shop,
     * when the row is not overridden, and on any error (the grid must never break because of it).
     *
     * @param array $item
     * @return string
     */
    protected function getAlignmentBadge($item) {
        try {
            if (!isset($item['SKU']) || (isset($item['ShopPrice']) && $this->isShopDataPlaceholder($item['ShopPrice']))) {
                return '';
            }
            $oAlignment = $this->getPriceAlignment();
            if ($oAlignment->getMode() === ML_Temu_Helper_PriceAlignment::MODE_DISABLED) {
                return '';
            }
            $oProduct = $this->getShopProductOfItem($item);
            if ($oProduct === null) {
                return '';
            }
            $aGroups = $oAlignment->getAlignedPricesOfVariant($oProduct);
            if (!is_array($aGroups)) {
                return '';
            }
            // the Temu row can spell the SKU differently from the shop
            $sSku = ML_Temu_Helper_VariantPriceAlignment::findSku($aGroups, $item['SKU']);
            if ($sSku === null || empty($aGroups[$sSku]['overridden'])) {
                return '';
            }
            $aOwn = $aGroups[$sSku];
            $aSkus = array();
            foreach ($aGroups as $sGroupSku => $aEntry) {
                if (!empty($aEntry['onTemu']) && isset($aEntry['colourKey']) && $aEntry['colourKey'] === $aOwn['colourKey']) {
                    $aSkus[] = (string)$sGroupSku;
                }
            }
            $sMode = $oAlignment->getMode() === ML_Temu_Helper_PriceAlignment::MODE_LOWEST
                ? 'temu_pricealign_mode_lowest'
                : 'temu_pricealign_mode_highest';
            $sText = MLI18n::gi()->get('temu_pricealign_badge', array(
                'price' => MLPrice::factory()->format($aOwn['aligned'], isset($item['Currency']) ? $item['Currency'] : null),
                'mode' => MLI18n::gi()->get($sMode),
            ));
            return '<div class="ml-temu-price-badge ml-temu-pricealign-badge" style="margin-top:3px;font-size:11px;color:#2c6fbb;" title="'
                . htmlspecialchars(implode(', ', $aSkus), ENT_QUOTES, 'UTF-8') . '">' . $sText . '</div>';
        } catch (Throwable $oExc) {
            MLMessage::gi()->addDebug($oExc->getMessage());
            return '';
        }
    }

    protected function getItemPrice($item) {
        $fTax = isset($item['Tax']) ? (float)$item['Tax'] : 0;

        // Gross row: shop gross price / Temu gross price.
        // Temu's API delivers only a net base price (see SyncInventory::getPrice — the base
        // price is tax-exclusive), so the gross equivalent is derived from that net price and
        // the product's tax rate (net * (1 + tax/100)). Shop and Temu prices are independent
        // sources shown side by side; for a matched product listed at the shop price they agree
        // to within a rounding cent, and '&mdash;' shows when the SKU is not in the shop.
        $renderedShopPrice = $this->formatShopPrice($item, isset($item['Currency']) ? $item['Currency'] : null);
        $fMpGrossPrice = (isset($item['Price']) && 0 != $item['Price']) ? round((float)$item['Price'] * ((100 + $fTax) / 100), 2) : 0;
        // the gross price needs the tax of the shop product, so it is a placeholder while the shop data is loaded by ajax
        $blShopDataLoading = isset($item['ShopPrice']) && $this->isShopDataPlaceholder($item['ShopPrice']);
        $renderedMpPrice = ((isset($item['Currency']) && 0 != $fMpGrossPrice)
        ? ($blShopDataLoading ? self::SHOPDATA_LOADING : MLPrice::factory()->format($fMpGrossPrice, $item['Currency']))
          . '<span class="small">('.MLI18n::gi()->ML_LABEL_INCL.' '.MLPrice::factory()->format($item['ShippingCost'], $item['Currency']).' '.MLI18n::gi()->ML_GENERIC_SHIPPING.')</span>'
        : '&mdash;');

        // Net row: shop net price (getShopPrice(false)) / Temu net price (the API-delivered field).
        $renderedShopNetPrice = $this->formatShopPrice($item, isset($item['Currency']) ? $item['Currency'] : null, 'ShopNetPrice');
        $renderedMpNetPrice = ((isset($item['Currency']) && isset($item['Price']) && 0 != $item['Price'])
        ? MLPrice::factory()->format($item['Price'], $item['Currency'])
          . '<span class="small">('.MLI18n::gi()->ML_LABEL_INCL.' '.MLPrice::factory()->format($item['ShippingCost'], $item['Currency']).' '.MLI18n::gi()->ML_GENERIC_SHIPPING.')</span>'
        : '&mdash;');
        return '<td>' . $renderedShopPrice . ' / ' . $renderedMpPrice . '<br>' . $renderedShopNetPrice . ' / ' . $renderedMpNetPrice . $this->getPriceBadge($item) . $this->getAlignmentBadge($item) . '</td>';
    }

    protected function getItemShopTitle($item) {
        return '<td>' . $item['ShopTitle'] . '</td>';
    }

    /*
    protected function getItemTemuTitle($item) {
        return '<td title="' . fixHTMLUTF8Entities($item['ItemTitle'], ENT_COMPAT) . '">' . $item['ItemTitle'] . '</td>';
    }*/

    protected function getIcon($item) {
        return '';
        return ('ml' == $item['listedBy']) ? '&nbsp;<img src="' . MLHttp::gi()->getResourceUrl('images/magnalister_11px_icon_color.png') . '" width=11 height=11 />' : '';
    }

    protected function getProductUrl($item) {
        if (!empty($item['ProductUrl'])) {
            $addStyle = (empty($item['ShopTitle']) || $item['ShopTitle'] === '&mdash;') ? 'style="color:#e31e1c;"' : '';
            return '<td><a '. $addStyle .' class="ml-js-noBlockUi" href="'.$item['ProductUrl'].'" target="_blank">LINK</a></td>';
        }
        return '<td>&mdash;</td>';
    }

    public function render() {
        $this->includeView('widget_listings_inventory');
        return $this;
    }
}
