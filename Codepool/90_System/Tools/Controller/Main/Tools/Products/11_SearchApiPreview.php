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
 * (c) 2010 - 2025 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

MLFilesystem::gi()->loadClass('Tools_Controller_Main_Tools_Products_Search');

/**
 * Abstract base for shop-specific Product Search tools with API fetch + diff preview.
 *
 * Provides the shared flow:
 *   [Fetch Button] -> show full diff preview -> [Confirm Import] -> import -> search
 *
 * Shared functionality:
 *   - processApiActions() dispatching
 *   - getProduct() override to ensure API actions run first
 *   - compareFields() / normalizeForComparison() diff utilities
 *   - Common property storage and getters for preview data
 *   - importFromConfirmedData() template (decode base64 -> validate -> import)
 *
 * Shop-specific subclasses must implement:
 *   - fetchApiDataForPreview()  - fetch from shop API, populate preview properties
 *   - validateImportData()      - check decoded JSON has expected keys
 *   - performImport()           - execute the actual product import
 *   - doDirectFetchAndImport()  - live fetch + import fallback
 *
 * @see ML_ShopwareCloud_Controller_Main_Tools_Products_Search
 * @see ML_Shopify_Controller_Main_Tools_Products_Search
 */
abstract class ML_Tools_Controller_Main_Tools_Products_SearchApiPreview extends ML_Tools_Controller_Main_Tools_Products_Search {

    /** @var bool Prevents multiple API fetches when getProduct() is called multiple times in the view. */
    private $bAlreadyProcessed = false;

    // =========================================================================
    // Common preview properties (populated by shop-specific fetchApiDataForPreview)
    // =========================================================================

    /** @var array|null Key fields extracted from API response for diff preview. */
    protected $aApiPreviewData = null;

    /** @var array|null Key fields from existing local DB data for diff preview. */
    protected $aLocalPreviewData = null;

    /** @var array|null Raw API response data (to pass via hidden field for confirm step). */
    protected $aApiRawData = null;

    /** @var bool True when the product does not exist in the local DB. */
    protected $bIsNewProduct = false;

    /** @var int Number of child variants from the API response. */
    protected $iVariantCount = 0;

    /** @var array|null API image data */
    protected $aApiImages = null;

    /** @var array|null Local image data */
    protected $aLocalImages = null;

    /** @var array|null API variant summary */
    protected $aApiVariants = null;

    /** @var array|null Local variant data from DB */
    protected $aLocalVariants = null;

    // =========================================================================
    // Abstract methods - must be implemented by shop-specific subclasses
    // =========================================================================

    /**
     * Fetches product data from the shop's API and populates all preview properties.
     * Called when user clicks "Fetch from API" button. Does NOT import.
     */
    abstract protected function fetchApiDataForPreview();

    /**
     * Validates decoded API data from the hidden form field before import.
     *
     * @param array|null $productData Decoded JSON data
     * @return bool True if data is valid for import
     */
    abstract protected function validateImportData($productData);

    /**
     * Performs the actual product import from confirmed API data.
     *
     * @param array $productData Validated API data
     */
    abstract protected function performImport(array $productData);

    /**
     * Direct fetch + import fallback when hidden field data is unavailable.
     */
    abstract protected function doDirectFetchAndImport();

    // =========================================================================
    // Shared flow logic
    // =========================================================================

    /**
     * Processes API-related actions (fetch preview or confirm import).
     * Must be called early in the view, BEFORE hasPreviewData() check.
     * Safe to call multiple times -- uses $bAlreadyProcessed flag.
     */
    public function processApiActions() {
        if (!$this->bAlreadyProcessed) {
            $this->bAlreadyProcessed = true;

            if ($this->getRequest('confirmImport') !== null) {
                $this->importFromConfirmedData();
            } elseif ($this->getRequest('fetchFromApi') !== null) {
                $this->fetchApiDataForPreview();
            }
        }
    }

    /**
     * Overrides parent getProduct to ensure API actions are processed first.
     *
     * @param bool $blMaster Whether to search for master product
     * @return ML_Shop_Model_Product_Abstract|null
     */
    protected function getProduct($blMaster) {
        $this->processApiActions();
        return parent::getProduct($blMaster);
    }

    /**
     * Takes the API data from the hidden form field (base64-encoded JSON),
     * decodes it and performs the full import via shop-specific performImport().
     */
    protected function importFromConfirmedData() {
        $sApiDataBase64 = $this->getRequest('apiData');
        if (empty($sApiDataBase64)) {
            $this->doDirectFetchAndImport();
            return;
        }

        try {
            $productData = json_decode(base64_decode($sApiDataBase64), true);
            if (!$this->validateImportData($productData)) {
                $this->aMessages[] = new Exception('Invalid API data in confirm request. Attempting live fetch...');
                $this->doDirectFetchAndImport();
                return;
            }
            $this->performImport($productData);
        } catch (\Exception $ex) {
            $this->aMessages[] = $ex;
        }
    }

    // =========================================================================
    // Compare helpers
    // =========================================================================

    /**
     * Compares two associative arrays field-by-field and returns comparison result.
     *
     * @param array $aApiData API data fields
     * @param array|null $aLocalData Local DB data fields (null if product is new)
     * @return array [index => [field, local, api, status]] where status = same|changed|new
     */
    public function compareFields($aApiData, $aLocalData = null) {
        $aResult = array();
        foreach ($aApiData as $sField => $mApiValue) {
            $mLocalValue = ($aLocalData !== null && isset($aLocalData[$sField])) ? $aLocalData[$sField] : null;

            $sApiStr = $this->normalizeForComparison($mApiValue);
            $sLocalStr = $this->normalizeForComparison($mLocalValue);

            if ($aLocalData === null) {
                $sStatus = 'new';
            } elseif ($sApiStr === $sLocalStr) {
                $sStatus = 'same';
            } else {
                $sStatus = 'changed';
            }

            $aResult[] = array(
                'field'  => $sField,
                'local'  => $mLocalValue,
                'api'    => $mApiValue,
                'status' => $sStatus,
            );
        }
        return $aResult;
    }

    /**
     * Normalizes a value for comparison: arrays to JSON, booleans to int, null/empty to empty string.
     *
     * @param mixed $mValue
     * @return string
     */
    protected function normalizeForComparison($mValue) {
        if ($mValue === null || $mValue === '') {
            return '';
        }
        if (is_array($mValue)) {
            return json_encode($mValue);
        }
        if ($mValue === true) {
            return '1';
        }
        if ($mValue === false) {
            return '0';
        }
        return (string)$mValue;
    }

    // =========================================================================
    // Common getters for the View
    // =========================================================================

    /** @return bool True when diff preview data is available. */
    public function hasPreviewData() {
        return $this->aApiPreviewData !== null;
    }

    /** @return array|null API data extracted fields for diff. */
    public function getApiPreviewData() {
        return $this->aApiPreviewData;
    }

    /** @return array|null Local DB data for diff, or null if product is new. */
    public function getLocalPreviewData() {
        return $this->aLocalPreviewData;
    }

    /** @return array|null Raw API response for hidden form field. */
    public function getApiRawData() {
        return $this->aApiRawData;
    }

    /** @return bool True when the product does not exist in the local DB. */
    public function isNewProduct() {
        return $this->bIsNewProduct;
    }

    /** @return int Number of child variants from API. */
    public function getPreviewVariantCount() {
        return $this->iVariantCount;
    }

    /** @return array|null API images */
    public function getApiImages() {
        return $this->aApiImages;
    }

    /** @return array|null Local images */
    public function getLocalImages() {
        return $this->aLocalImages;
    }

    /** @return array|null API variants */
    public function getApiVariants() {
        return $this->aApiVariants;
    }

    /** @return array|null Local variants */
    public function getLocalVariants() {
        return $this->aLocalVariants;
    }

    // getCommonSearchViewDir() lives on ML_Tools_Controller_Main_Tools_Products_Search,
    // so the plain (non-API) search view can include the same shared sub-views.
}