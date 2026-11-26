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

MLI18n::gi()->sModuleNameWalmart = 'Walmart';
MLI18n::gi()->walmart_prepare_apply = 'Create new products';

// Authentication / token widget
MLI18n::gi()->{'formfields_walmart__oauth.token'} = 'Walmart connection';
MLI18n::gi()->ML_WALMART_BUTTON_TOKEN_NEW = 'Connect to Walmart';
MLI18n::gi()->ML_WALMART_BUTTON_TOKEN_CONNECTED = 'Connected to Walmart';
MLI18n::gi()->ML_WALMART_BUTTON_TOKEN_RECONNECT = 'Reconnect to Walmart';
MLI18n::gi()->ML_WALMART_BUTTON_TOKEN_DISCONNECT = 'Disconnect from Walmart';
MLI18n::gi()->ML_WALMART_DISCONNECT_CONFIRM_TITLE = 'Disconnect from Walmart';
MLI18n::gi()->ML_WALMART_DISCONNECT_CONFIRM_TEXT = '<p>magnalister removes the connection to this Walmart seller account. Uploads, price and stock updates and the order import stop until you connect again.</p><p><strong>Your items stay live on Walmart, but their stock and price are no longer updated.</strong></p><p>Walmart keeps magnalister\'s app access until you remove the app in Walmart Seller Center (Apps). Your prepared products and settings in magnalister are kept.</p>';
MLI18n::gi()->ML_WALMART_DISCONNECT_ERROR = 'The connection to Walmart could not be removed. Please try again.';
MLI18n::gi()->ML_WALMART_AUTH_EXPIRED = 'Your Walmart authorization has expired. Please reconnect.';
MLI18n::gi()->ML_WALMART_ORDERS_SANDBOX_ACTIVE = 'This shop uses the Walmart order sandbox: orders are imported from and sent to the test environment. Real Walmart orders are not imported. Items, prices and inventory are not affected.';
MLI18n::gi()->ML_WALMART_AUTH_WARNING_EXPIRING_SOON = 'Your Walmart authorization expires soon. Please reconnect in time.';
MLI18n::gi()->ML_WALMART_AUTH_DAYS_REMAINING = '%d days remaining';
MLI18n::gi()->ML_WALMART_AUTH_HOURS_REMAINING = '%d hours remaining';
MLI18n::gi()->ML_WALMART_STATUS_CONNECTED = 'Connected';
MLI18n::gi()->ML_WALMART_MODE_SANDBOX = 'Sandbox';
MLI18n::gi()->ML_WALMART_MODE_PRODUCTION = 'Production';
MLI18n::gi()->ML_WALMART_AUTH_SELLER_ID = 'Seller ID';
MLI18n::gi()->ML_WALMART_AUTH_EXPIRES_AT = 'Authorization valid until';
MLI18n::gi()->ML_WALMART_ERROR_CODE = 'Error code';
MLI18n::gi()->ML_WALMART_IMPORT_CATEGORIES = 'Walmart Product Type Import';
MLI18n::gi()->ML_WALMART_IMPORT_CATEGORIES_SUCCESS = 'Product type import finished';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_LABEL = 'Walmart product type';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_PLACEHOLDER = 'Search, e.g. bed sheets';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_HINT = 'Type at least 2 letters.';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_COUNT = '{#count#} results';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_MORE = 'Showing the first {#count#} results - type more to narrow the list.';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_NONE = 'No product type found. Try another word or browse all categories.';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_BROWSE = 'Browse all categories';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_BROWSE_HIDE = 'Hide all categories';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_CHOOSE_OTHER = 'Choose another product type …';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_USE = 'Use {#name#}';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_RECENT = 'Recently used';

// Apply form - field errors and prepare-form texts
MLI18n::gi()->ML_WALMART_ERROR_WRONG_MSRP = 'The MSRP must be a number of at least 0, e.g. 19.99.';
MLI18n::gi()->ML_WALMART_ERROR_WRONG_SHIPPINGWEIGHT = 'The shipping weight must be a number greater than 0 (pounds), e.g. 1.5, or a number with its unit, e.g. 0.5 kg.';
MLI18n::gi()->ML_WALMART_ERROR_BARCODE_PER_VARIANT = 'Every variant needs its own barcode: match a shop field that holds each variant\'s barcode instead of a typed value.';
MLI18n::gi()->ML_WALMART_ERROR_COUNTRY_LIST_UNAVAILABLE = 'Walmart\'s list of countries could not be loaded. Please try again later.';
MLI18n::gi()->ML_WALMART_ERROR_NOT_CONNECTED = 'Please connect to Walmart first.';
MLI18n::gi()->walmart_prepareform_category = 'Please select a Walmart product type.';
MLI18n::gi()->walmart_prepare_please_select = '- please select -';
MLI18n::gi()->walmart_upload_explanation = 'Please note that the upload runs in the background: magnalister sends your items to Walmart in a feed, and it can take up to one hour until they are visible in the magnalister inventory.<br>If there is a problem with a product, you will find more information in the error log.<br><br>New items then go through Walmart\'s review, which can take up to 48 hours before they are published.';
MLI18n::gi()->walmart_gtinexemption_title = 'GTIN exemptions';
MLI18n::gi()->walmart_gtinexemption_producttype = 'Product type';
MLI18n::gi()->walmart_gtinexemption_brand = 'Brand';
MLI18n::gi()->walmart_gtinexemption_status = 'Status';
MLI18n::gi()->walmart_gtinexemption_reason = 'Reason';
MLI18n::gi()->walmart_gtinexemption_submitted = 'Submitted (UTC)';
MLI18n::gi()->walmart_gtinexemption_none = 'magnalister has not recorded a GTIN exemption decision for this product type and brand yet.';
MLI18n::gi()->walmart_gtinexemption_status_approved = 'Approved';
MLI18n::gi()->walmart_gtinexemption_status_denied = 'Denied';
MLI18n::gi()->walmart_gtinexemption_status_processing = 'In review';
MLI18n::gi()->walmart_gtinexemption_status_needs_info = 'Needs information';
MLI18n::gi()->walmart_gtinexemption_status_closed = 'Closed';

// Order details (walmart.php is loaded on every page, also the shop's order details)
MLI18n::gi()->ML_WALMART_TAX_BY_WALMART = 'Sales tax handled by Walmart';
MLI18n::gi()->ML_WALMART_ORDER_STATUS = 'Last known Walmart status';
MLI18n::gi()->ML_WALMART_ORDER_STATUS_CREATED = 'Created';
MLI18n::gi()->ML_WALMART_ORDER_STATUS_ACKNOWLEDGED = 'Acknowledged';
MLI18n::gi()->ML_WALMART_ORDER_STATUS_SHIPPED = 'Shipped';
MLI18n::gi()->ML_WALMART_ORDER_STATUS_DELIVERED = 'Delivered';
MLI18n::gi()->ML_WALMART_ORDER_STATUS_CANCELLED = 'Cancelled';

// Cancellation reasons (Config › Orders › Order status sync)
MLI18n::gi()->walmart_cancelreason_out_of_stock = 'Out of stock';
MLI18n::gi()->walmart_cancelreason_pricing_error = 'Pricing error';
MLI18n::gi()->walmart_cancelreason_address_not_serviceable = 'Address not serviceable';
MLI18n::gi()->walmart_cancelreason_fraud_stop_shipment = 'Fraud – stop shipment';
MLI18n::gi()->walmart_config_carrier_matching_incomplete = 'Carrier matching: every row needs a Walmart carrier and a shop shipping method.';
// Title of the prepare form's block for the fields every item needs whatever its product type.
MLI18n::gi()->walmart_prepare_category_independent_title = 'Attributes for every product type';
