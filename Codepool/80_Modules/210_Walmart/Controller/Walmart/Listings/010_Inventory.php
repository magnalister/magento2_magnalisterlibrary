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

class ML_Walmart_Controller_Walmart_Listings_Inventory extends ML_Listings_Controller_Widget_Listings_InventoryAbstract {

    protected $aParameters = array('controller');

    public function __construct() {
        parent::__construct();
        // Deleted listings are served by the API (the Deleted tab requests ONLY_DELETED),
        // so a successful delete must NOT also write a shop-side magnalister_listings_deleted
        // row — that would show the same item twice.
        $this->saveDeletedLocally = false;
        // The status reasons sit behind an info icon (tooltip + dialog).
        MLSettingRegistry::gi()->addCss('magnalister.walmart.inventory.css');
        MLSettingRegistry::gi()->addJs('magnalister.walmart.inventory.js');
    }

    public static function getTabTitle() {
        return MLI18n::gi()->get('ML_GENERIC_INVENTORY');
    }

    public static function getTabActive() {
        return MLModule::gi()->isConfigured();
    }

    /**
     * The GTIN exemption box above the table, after the base's
     * synchronisation messages: open requests and decisions of the last 30 days.
     *
     * @return string
     */
    protected function getSynchMessage() {
        /* @var $oBox ML_Walmart_Helper_Model_Listings_GtinExemptionBox */
        $oBox = MLHelper::gi('Model_Listings_GtinExemptionBox');
        return parent::getSynchMessage().$oBox->render($oBox->visible($oBox->records(), time()), $oBox->texts());
    }

    protected function getFields() {
        $oI18n = MLI18n::gi();

        return array(
            'SKU' => array(
                'Label' => $oI18n->ML_LABEL_SKU,
                'Sorter' => 'sku',
                'Getter' => 'getSKU',
                'Field' => null,
            ),
            'ItemID' => array(
                'Label' => $oI18n->ML_LABEL_WALMART_ITEM_ID,
                'Sorter' => null,
                'Getter' => 'getWalmartItemId',
                'Field' => null,
            ),
            'ShopTitle' => array(
                'Label' => $oI18n->ML_LABEL_SHOP_TITLE,
                'Sorter' => null,
                'Getter' => 'getItemTitle',
                'Field' => null,
            ),
            'Price' => array(
                // same wording as the prepare and upload lists (Walmart productlist i18n)
                'Label' => $oI18n->ML_LABEL_SHOP_PRICE_NETTO.' / '.sprintf($oI18n->get('Productlist_Header_sPriceMarketplace'), MLModule::gi()->getMarketPlaceName(false)),
                'Sorter' => 'price',
                'Getter' => 'getItemPrice',
                'Field' => null,
            ),
            'Quantity' => array(
                'Label' => $this->__('ML_STOCK_SHOP_STOCK_WALMART').'<br />'.$this->__('ML_LAST_SYNC'),
                'Sorter' => 'quantity',
                'Getter' => 'getQuantities',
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
        );
    }

    /**
     * The base fills ShopPrice with the gross shop price. Walmart US prices are
     * net (sales tax is added at checkout), so the shop price is replaced by
     * the net one - the only one comparable with the Walmart price. Both are in
     * the module currency.
     */
    public function prepareData() {
        parent::prepareData();
        foreach ($this->aData as &$item) {
            $oProduct = MLProduct::factory()->getByMarketplaceSKU($item['SKU']);
            try {
                if ($oProduct->exists()) {
                    $item['ShopPrice'] = $oProduct->getShopPrice(false);
                }
            } catch (Exception $e) {
                $item['ShopPrice'] = '&mdash;';
                MLMessage::gi()->addDebug($e);
            }
        }
        unset($item);
    }

    /**
     * Walmart item id (wpid) as plain text. It is not rendered as a link: wpid is not
     * the identifier the public item URL is built from, so a link would dead-end.
     *
     * @param array $item
     * @return string table cell
     */
    protected function getWalmartItemId($item) {
        // The service layer exposes the wpid under ItemId; Wpid is the raw mirror
        // column name and is accepted as a fallback.
        $sItemId = isset($item['ItemId']) ? trim((string)$item['ItemId']) : '';
        if ($sItemId === '' && isset($item['Wpid'])) {
            $sItemId = trim((string)$item['Wpid']);
        }

        return '<td>'.($sItemId === '' ? '&mdash;' : htmlspecialchars($sItemId)).'</td>';
    }

    /**
     * Shop title when the SKU maps to a shop product, otherwise the name the
     * marketplace holds for the listing — a foreign listing would otherwise show
     * an unidentifiable, nameless row.
     *
     * @param array $item
     * @return string table cell
     */
    protected function getItemTitle($item) {
        $sTitle = isset($item['ShopTitle']) ? trim((string)$item['ShopTitle']) : '';
        if ($sTitle !== '') {
            return '<td title="'.fixHTMLUTF8Entities($sTitle, ENT_COMPAT).'">'.$sTitle.'</td>';
        }

        $sMarketplaceTitle = isset($item['ProductName']) ? trim((string)$item['ProductName']) : '';
        if ($sMarketplaceTitle === '') {
            return '<td>&mdash;</td>';
        }

        return '<td title="'.fixHTMLUTF8Entities($sMarketplaceTitle, ENT_COMPAT).'">'
            .'<span class="small">'.fixHTMLUTF8Entities($sMarketplaceTitle).'</span></td>';
    }

    /**
     * Renders the display status the service layer derives (DisplayLabel) with its reason below - our last feed error or Walmart's
     * unpublished reasons - and falls back to translating the raw
     * publishedStatus/lifecycleStatus pair. The status matrix itself is owned by
     * the service layer — never re-derived here.
     *
     * @param array $item
     * @return string table cell
     */
    protected function getStatus($item) {
        /* @var $oStatus ML_Walmart_Helper_Model_Listings_InventoryStatus */
        $oStatus = MLHelper::gi('Model_Listings_InventoryStatus');
        $sCell = $oStatus->cell((array)$item, MLHttp::gi()->getResourceUrl('images/info_tooltip.png'));
        if ($sCell !== null) {
            return $sCell;
        }

        $sStatus = isset($item['MarketplaceStatus']) ? strtoupper(trim((string)$item['MarketplaceStatus'])) : '';
        if ($sStatus === '') {
            return '<td>&mdash;</td>';
        }

        $sKey = 'ML_WALMART_ITEM_STATUS_'.$sStatus;
        // MLI18n runs with blDefaultValue=true: an unknown key returns the key itself.
        $sLabel = MLI18n::gi()->get($sKey);
        if ($sLabel === $sKey || $sLabel === '') {
            $sLabel = htmlspecialchars($sStatus);
        }

        $sSubStatus = isset($item['SubStatus']) ? strtoupper(trim((string)$item['SubStatus'])) : '';
        if ($sSubStatus !== '' && $sSubStatus !== $sStatus) {
            $sLabel .= '<br /><span class="small">'.htmlspecialchars($sSubStatus).'</span>';
        }

        return '<td>'.$sLabel.'</td>';
    }

    /**
     * The base renders DateAdded unguarded; an item without a check-in date would
     * hand date() an empty string. Render an em-dash instead.
     *
     * @param array $item
     * @return string table cell
     */
    protected function getItemDateAdded($item) {
        if (empty($item['DateAdded'])) {
            return '<td>&mdash;</td>';
        }

        return parent::getItemDateAdded($item);
    }
}
