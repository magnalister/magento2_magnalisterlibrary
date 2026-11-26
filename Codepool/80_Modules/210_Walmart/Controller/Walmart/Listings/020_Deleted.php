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

class ML_Walmart_Controller_Walmart_Listings_Deleted extends ML_Listings_Controller_Widget_Listings_InventoryAbstract {

    protected $aParameters = array('controller');

    public function __construct() {
        parent::__construct();
        $this->additionalParameters['ONLY_DELETED'] = true;
    }

    public static function getTabTitle() {
        return MLI18n::gi()->get('ML_GENERIC_DELETED');
    }

    public static function getTabActive() {
        return MLModule::gi()->isConfigured();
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
            'ShopTitle' => array(
                'Label' => $oI18n->ML_LABEL_SHOP_TITLE,
                'Sorter' => null,
                'Getter' => 'getItemTitle',
                'Field' => null,
            ),
            'Price' => array(
                'Label' => $oI18n->ML_GENERIC_OLD_PRICE,
                'Sorter' => null,
                'Getter' => 'getItemPrice',
                'Field' => null,
            ),
            'DateDeleted' => array(
                'Label' => $oI18n->ML_GENERIC_DELETEDDATE,
                'Sorter' => 'dateadded',
                'Getter' => 'getItemDateDeleted',
                'Field' => null,
            ),
        );
    }

    /**
     * A deleted row carries the moment it was last written by the service layer,
     * which for these rows is the deletion itself. Unlike DateAdded this value is
     * not normalized by prepareData(), so it is parsed here.
     *
     * @param array $item
     * @return string table cell
     */
    protected function getItemDateDeleted($item) {
        // The service layer exposes UpdatedAt as DateUpdated; the raw mirror column
        // name is accepted as a fallback.
        $sDate = isset($item['DateUpdated']) ? trim((string)$item['DateUpdated']) : '';
        if ($sDate === '' && isset($item['UpdatedAt'])) {
            $sDate = trim((string)$item['UpdatedAt']);
        }
        $iTime = $sDate === '' ? 0 : strtotime($sDate);
        if (empty($iTime)) {
            return '<td>&mdash;</td>';
        }

        return '<td>'.date('d.m.Y', $iTime).' &nbsp;&nbsp;<span class="small">'.date('H:i', $iTime).'</span></td>';
    }

    /**
     * The column is "Old Price": only the price the listing had on the marketplace.
     * The inherited getter would render "shop price / marketplace price", which for a
     * deleted listing mostly shows an em-dash before the slash.
     *
     * @param array $item
     * @return string table cell
     */
    protected function getItemPrice($item) {
        $sCurrency = isset($item['Currency']) && $item['Currency'] != '' ? $item['Currency'] : $this->sCurrency;
        $sPrice = !empty($item['Price']) ? MLPrice::factory()->format($item['Price'], $sCurrency, false) : '&mdash;';

        return '<td>'.$sPrice.'</td>';
    }

    /**
     * Shop title when the SKU still maps to a shop product, otherwise the name the
     * marketplace held for the deleted listing.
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
}
