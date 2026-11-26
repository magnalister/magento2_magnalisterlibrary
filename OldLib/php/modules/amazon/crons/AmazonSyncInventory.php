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
 * (c) 2010 - 2022 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

if (!defined('_ML_INSTALLED'))
    throw new Exception('Direct Access to this location is not allowed.');

require_once(DIR_MAGNALISTER_MODULES.'magnacompatible/crons/MagnaCompatibleSyncInventory.php');
require_once(DIR_MAGNALISTER_MODULES.'amazon/amazonFunctions.php');

class AmazonSyncInventory extends MagnaCompatibleSyncInventory {

    protected function getPriceObject(){
        //$oProduct=$this->oProduct;// amazon don't need it
        return MLModule::gi()->getPriceObject();
    }

    /**
     * Overwrite the generic updatePrice function so it returns always false
     *      But the parent function is used in updateCustomFields()
     *
     * @return bool|float
     */
    protected function updatePrice() {
        return false;
    }

    /**
     * Updates the custom fields for the provided data array by modifying or adding BusinessPrice, Price, and ShippingTime as required.
     *
     * Known limitation: the handling time only leaves the shop together with a quantity or price
     * change. An item whose quantity and price are unchanged produces an empty $data and is skipped
     * below, so editing only the delivery time of an item in the shop reaches the marketplace with
     * the next change to that item, or with the next upload. Submitting it on its own would mean an
     * UpdateItems request per item on every run; doing it properly needs the marketplace to report
     * its current handling time per item so it can be compared, which GetInventory does not.
     *
     * @param array $data The reference to the data array to be updated with custom fields such as BusinessPrice, Price, and ShippingTime.
     * @return void
     */
    protected function updateCustomFields(&$data) {
        $businessPrice = $this->updateBusinessPrice();

        if ($businessPrice) {
            $data['BusinessPrice'] = $businessPrice;

            // the price needs to be submitted if it's not only B2B otherwise it will be after only B2B on Amazon
            if (!array_key_exists('Price', $data) && ((float)$this->cItem['Price'] !== 0.0 && $this->cItem['Price'] !== null)) {
                $data['Price'] = parent::updatePrice();

                // if updatePrice() === false - so price is not changed, use price from inventory response
                // needed to submit, so magnalister API knows to update B2C and B2B price
                if ($data['Price'] === false) {
                    $data['Price'] = (float)$this->cItem['Price'];
                }
            }
        } elseif ($this->cItem['Price'] !== null && (float)$this->cItem['Price'] !== 0.0) {
            // if b2b price is not changed, we need to check also for default price
            $price = parent::updatePrice();

            // if updatePrice() !== false - so price is changed
            if ($price !== false) {
                $data['Price'] = $price;

                // so b2b price was not changed so use data from inventory response
                if (array_key_exists('BusinessPrice', $this->cItem)) {
                    $data['BusinessPrice'] = (float)$this->cItem['BusinessPrice'];
                }
            }
        } elseif ($this->syncPrice && !isset($this->cItem['BusinessPrice'])) {
            // Price sync is enabled, but Amazon returned no usable price for this item:
            // neither a B2C price (Price is null or 0) nor a B2B price (no BusinessPrice).
            // A genuine B2B-only item would have a BusinessPrice and never reach here, so
            // this is the "no price at all" case. Instead of silently omitting the price,
            // log the reason for debugging and add a translated entry to the persistent
            // error log so the merchant sees it in the Amazon error log.
            $this->log("\n\t" .
                'Price NOT synced: Amazon returned no price for SKU ' . $this->cItem['SKU'] .
                ' (Price is ' . ($this->cItem['Price'] === null ? 'null' : (float)$this->cItem['Price']) . '). ' .
                'This item has no B2C and no B2B price, so price sync is skipped.'
            );
            // addError() dedups by message+data (md5), so repeated sync runs only refresh
            // the timestamp instead of creating duplicate rows.
            MLErrorLog::gi()->addError(
                isset($this->cItem['pID']) ? (int)$this->cItem['pID'] : 0,
                $this->cItem['SKU'],
                MLI18n::gi()->get('ML_AMAZON_ERROR_SYNC_PRICE_MISSING', array('SKU' => $this->cItem['SKU'])),
                array('SKU' => $this->cItem['SKU'])
            );
        }

        // If we don't get Price from API, the item is B2B only!
        if ($this->cItem['Price'] === null) {
            unset($data['Price']);
        }

		if (empty($data)) {
			return;
		}

        // Set shipping time.
        // Only submit a real, numeric value. An empty or '-' value makes the marketplace fall back
        // to the account default handling time and overwrites what the merchant maintains in
        // Seller Central, so in that case the field is left out of the request entirely.
        $sShippingTime = amazonGetLeadtimeToShip($this->mpID, $this->cItem['pID'], $this->oProduct);
        if ($sShippingTime !== '' && is_numeric($sShippingTime)) {
            $data['ShippingTime'] = $sShippingTime;
        }
	}

    protected function getStockConfig() {
        return MLModule::gi()->getStockConfig();
    }

	/**
	 * We need to return false if no business price is provided by API but we need to always return business price when provided
	 *
	 * @return bool|float
	 */
	protected function updateBusinessPrice() {
		if (!$this->oProduct->exists() || !$this->syncPrice || !isset($this->cItem['BusinessPrice'])) {
			return false;
		} else {
			$data = false;
			try{
				$price = $this->oProduct->getSuggestedMarketplacePrice($this->getBusinessPriceObject());
				if (($price > 0) && ((float) $this->cItem['BusinessPrice'] != $price)) {
					$this->log("\n\t" .
						'Business Price changed (old: ' . $this->cItem['BusinessPrice'] . '; new: ' . $price . ')'
					);
					$data = $price;
				} else {
					$this->log("\n\t" .
						'Business Price not changed (' . $price . ')'
					);
				}
			}  catch (Exception $oExc){
				$this->log("\n\t" .$oExc->getMessage());
			}

			return $data;
		}
	}

	/**
	 * Configures price-object
	 * @return ML_Shop_Model_Price_Interface
	 */
	private function getBusinessPriceObject() {
		$sKind = MLModule::gi()->getConfig('b2b.price.addkind');
		if (isset($sKind)) {
			$fFactor = (float)MLModule::gi()->getConfig('b2b.price.factor');
			$iSignal = MLModule::gi()->getConfig('b2b.price.signal');
			$iSignal = $iSignal === '' ? null : (int)$iSignal;
			// PHP 8.5: the (boolean) cast is deprecated, (bool) is the same cast and works in all PHP versions
			$blSpecial = (bool)MLModule::gi()->getConfig('b2b.price.usespecialoffer');
			$sGroup = MLModule::gi()->getConfig('b2b.price.group');
			$oPrice = MLPrice::factory()->setPriceConfig($sKind, $fFactor, $iSignal, $sGroup, $blSpecial);
		} else {
			$oPrice = $this->getPriceObject();
		}

		return $oPrice;
	}

	/**
	 * Development-only test hook.
	 *
	 * The parent getInventory() routes to testGetInventory() whenever the sync is
	 * triggered with ml[Testing]=1. This override feeds the sync from
	 * 00_Dev/AmazonSynchTest/Resource/json/amazon-sample.json instead of the
	 * magnalister API, so Amazon inventory sync (including the "no price" path)
	 * can be tested locally without a real Amazon account.
	 *
	 * Combine with the blCronDryRun setting (Tools -> Settings -> Cron & Sync) so
	 * the follow-up UpdateItems/UploadItems calls are not sent to the live API.
	 *
	 * Falls back to an empty result if the dev sample is unavailable (e.g. 00_Dev
	 * stripped from a production build), so this stays inert in production.
	 *
	 * @return array
	 */
	protected function testGetInventory() {
		try {
			$aResource = MLFilesystem::gi()->findResource('resource/json/amazon-sample.json');
			$aData = json_decode(file_get_contents($aResource['path']), true);
		} catch (Exception $oEx) {
			$aData = array();
		}
		if (!is_array($aData)) {
			$aData = array();
		}
		return array(
			'DATA'             => $aData,
			'NUMBEROFLISTINGS' => count($aData),
			'Client'           => array('Time' => 0),
		);
	}

}
