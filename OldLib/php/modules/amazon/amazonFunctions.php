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
 * (c) 2010 - 2023 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

if (!defined('_ML_INSTALLED'))
    throw new Exception('Direct Access to this location is not allowed.');

require_once(DIR_MAGNALISTER_MODULES.'generic/genericFunctions.php');

function magnaAmazonSKU2pID($sku, $asin = '') {
	$iPID = magnaSKU2pID($sku);
	if (($iPID <= 0) && !empty($asin)) {
        /* @var $oProperty ML_Database_Model_Table_Abstract*/
        $iPID = MLDatabase::factory('amazon_prepare')->getByIdentifier($asin,"asin");

	}
	return $iPID;
}


function amazonGetPossibleOptions($kind, $mpID = false) {
	if ($mpID === false) {
		global $_MagnaSession;
		$mpID = $_MagnaSession['mpID'];
	}
	
	initArrayIfNecessary($_MagnaSession, array($mpID, $kind));
	
	if (empty($_MagnaSession[$mpID][$kind])) {
		try {
			$result = MagnaConnector::gi()->submitRequest(array(
				'ACTION' => 'Get'.$kind,
				'SUBSYSTEM' => 'Amazon',
				'MARKETPLACEID' => $mpID,
			));
			$_MagnaSession[$mpID][$kind] = $result['DATA'];
		} catch (MagnaException $e) { }
	}
	return $_MagnaSession[$mpID][$kind];
}

function amazonGetMarketplaces() {
	global $_MagnaSession;
	
	initArrayIfNecessary($_MagnaSession, array($_MagnaSession['mpID'], 'Marketplaces', 'Sites'));
	initArrayIfNecessary($_MagnaSession, array($_MagnaSession['mpID'], 'Marketplaces', 'Currencies'));

	if (empty($_MagnaSession[$_MagnaSession['mpID']]['Marketplaces']['Sites']) || 
		empty($_MagnaSession[$_MagnaSession['mpID']]['Marketplaces']['Currencies'])
	) {
		try {
			$_MagnaSession[$_MagnaSession['mpID']]['Marketplaces'] = array();
			$result = MagnaConnector::gi()->submitRequestCached(array(
				'ACTION' => 'GetMarketplaces',
			), 24 * 60 * 60);
			foreach ($result['DATA'] as $item) {
				$_MagnaSession[$_MagnaSession['mpID']]['Marketplaces']['Sites'][$item['Key']] = fixHTMLUTF8Entities($item['Label']);
				$_MagnaSession[$_MagnaSession['mpID']]['Marketplaces']['Currencies'][$item['Key']] = $item['Currency'];
			}
		} catch (MagnaException $e) { }
	}

	return $_MagnaSession[$_MagnaSession['mpID']]['Marketplaces'];
}

/**
 * Resolves the handling time (lead time to ship) of a product for Amazon.
 *
 * Order of precedence:
 *  1. value stored in the product preparation
 *  2. marketplace configuration 'leadtimetoship'
 *
 * Both hold the same kinds of value - a fixed number of days or the shop product field the value
 * is read from per item - so both are resolved the same way, see
 * ML_Amazon_Model_Modul::resolveLeadtimeToShip().
 *
 * An empty return value means: magnalister does not know a handling time for this
 * product and the caller must not submit the field at all. Submitting an empty or
 * non-numeric value makes Amazon fall back to the account default handling time and
 * thereby overwrites the value the merchant maintains in Seller Central.
 *
 * @param int                                 $mpID
 * @param int                                 $pID
 * @param ML_Shop_Model_Product_Abstract|null $oProduct optional, saves reloading the product
 * @return string numeric string, or '' when no value is known
 */
function amazonGetLeadtimeToShip($mpID, $pID, $oProduct = null) {
    $mTime = MLDatabase::factory('amazon_prepare')->set('mpid', $mpID)->set('productsid', $pID)->get('shippingtime');

    $mResolved = MLModule::gi()->resolveLeadtimeToShip($mTime, $pID, $oProduct);
    if ($mResolved !== null) {
        return $mResolved;
    }

    return MLModule::gi()->getLeadtimeToShipFromConfig($pID, $oProduct);
}

/*
 * updateAmazonInventoryByEdit() and updateAmazonInventoryByOrder() used to live here. They had no
 * caller left anywhere and called genericInventoryUpdateByEdit()/genericInventoryUpdateByOrder(),
 * which were removed in d8c884a38 (2014) together with callback/inventoryUpdate.php, so any call
 * ended in 'Call to undefined function'. The inventory now goes out through
 * ML_Amazon_Model_Service_SyncInventory / AmazonSyncInventory.
 */

function loadCarrierCodes($mpID = false) {
    $aPost= MLRequest::gi()->data();
	if ($mpID === false) {
		global $_MagnaSession;
		$mpID = $_MagnaSession['mpID'];
	}
	$carrier = amazonGetPossibleOptions('CarrierCodes', $mpID);

	# Amazon Config Form
	if (array_key_exists('conf', $aPost) && array_key_exists('amazon.orderstatus.carrier.additional', $aPost['conf'])) {
		setDBConfigValue(
			'amazon.orderstatus.carrier.additional',
			$mpID,
			$aPost['conf']['amazon.orderstatus.carrier.additional']
		);
	}

	$addCarrier = explode(',', getDBConfigValue('amazon.orderstatus.carrier.additional', $mpID, ''));
	if (!empty($addCarrier)) {
		foreach ($addCarrier as $val) {
			$val = trim($val);
			if (empty($val)) continue;
			$carrier[$val] = $val;
		}
	}
	$carrierValues = array('null' => MLI18n::gi()->ML_LABEL_CARRIER_NONE);
	if (!empty($carrier)) {
		foreach ($carrier as $val) {
			if ($val == 'Other') continue;
			$carrierValues[$val] = $val;
		}
	}
	return $carrierValues;
}
