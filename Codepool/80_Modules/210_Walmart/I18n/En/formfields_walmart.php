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

MLI18n::gi()->formfields_walmart__lang = 'Language';
MLI18n::gi()->{'formfields_walmart__orderstatus.open'} = 'Order Status (Webshop)';
// Config › Orders › Order status sync
MLI18n::gi()->{'formfields_walmart__orderstatus.sync__label'} = 'Status Synchronization';
MLI18n::gi()->{'formfields_walmart__orderstatus.sync__help'} = 'Automatic: magnalister regularly checks your Walmart orders in the shop. An order that gets the status "Confirm Shipping With" is confirmed as shipped on Walmart, with the carrier and the tracking number of the order; an order that gets the status "Cancel Order With" is cancelled on Walmart. Confirm shipments promptly: Walmart cancels orders that are not shipped in time.';
MLI18n::gi()->{'formfields_walmart__orderstatus.shipped__label'} = 'Confirm Shipping With';
MLI18n::gi()->{'formfields_walmart__orderstatus.shipped__help'} = 'The shop status that confirms the shipment of the whole order on Walmart. Walmart needs a tracking number: enter it in the order before you set this status.';
MLI18n::gi()->{'formfields_walmart__orderstatus.carrier.default__label'} = 'Carrier';
MLI18n::gi()->{'formfields_walmart__orderstatus.carrier.default__help'} = 'Walmart accepts only the carriers on its list. Choose one Walmart carrier for all orders, match your shop\'s shipping methods to Walmart carriers, take the carrier from an order field, or enter a carrier name exactly as on Walmart\'s list.';
MLI18n::gi()->{'formfields_walmart__orderstatus.cancelled__label'} = 'Cancel Order With';
MLI18n::gi()->{'formfields_walmart__orderstatus.cancelled__help'} = 'The shop status that cancels all open items of the order on Walmart. Walmart then refunds the customer.';
MLI18n::gi()->{'formfields_walmart__orderstatus.cancelreason__label'} = 'Cancellation Reason';
MLI18n::gi()->{'formfields_walmart__orderstatus.cancelreason__hint'} = 'With "Out of stock", Walmart sets the item\'s stock to 0 until the next stock sync.';
MLI18n::gi()->{'formfields_walmart__orderstatus.cancelreason__help'} = 'Walmart needs a reason for every cancellation. Choose "Fraud – stop shipment" only after you have contacted Walmart about the order.';

MLI18n::gi()->{'formfields_walmart__prepare_variationgroups__label'} = 'Walmart Product Type';
MLI18n::gi()->{'formfields_walmart__prepare_variationgroups__help'} = 'Select the Walmart product type (leaf category) for this product. Its required attributes are then matched below.';

// Apply form - details (one product, or the variants of one master)
MLI18n::gi()->{'formfields_walmart__prepare_description__label'} = 'Description<span class="bull">•</span>';
MLI18n::gi()->{'formfields_walmart__prepare_description__hint'} = 'Walmart "Site Description". Basic HTML is allowed (paragraphs, lists, bold).';
MLI18n::gi()->{'formfields_walmart__prepare_description__optional__checkbox__labelNegativ'} = 'Always use the latest from the web shop';
MLI18n::gi()->{'formfields_walmart__prepare_mainimage__label'} = 'Main image<span class="bull">•</span>';
MLI18n::gi()->{'formfields_walmart__prepare_mainimage__hint'} = '';
MLI18n::gi()->{'formfields_walmart__prepare_mainimage__optional__checkbox__labelNegativ'} = 'Always use the latest from the web shop';
MLI18n::gi()->{'formfields_walmart__prepare_images__label'} = 'Images<span class="bull">•</span>';
MLI18n::gi()->{'formfields_walmart__prepare_images__hint'} = 'Some product types need a minimum number of additional images - with fewer, the preparation fails. Select enough images or the main image only.';
MLI18n::gi()->{'formfields_walmart__prepare_images__optional__checkbox__labelNegativ'} = 'Always use the latest from the web shop';
// Config › Prepare (country of origin, lag time, key-features separator)
MLI18n::gi()->{'formfields_walmart__countryoforigin__label'} = 'Country of origin';
MLI18n::gi()->{'formfields_walmart__countryoforigin__help'} = 'Preselected in the prepare form. Walmart\'s list of countries; the value cannot be changed once an item exists on Walmart.';
MLI18n::gi()->{'formfields_walmart__fulfillmentlagtime__label'} = 'Fulfillment lag time (days)';
MLI18n::gi()->{'formfields_walmart__fulfillmentlagtime__help'} = 'Preselected in the prepare form. 0–1 day; more needs Walmart\'s lag-time exemption.';
MLI18n::gi()->{'formfields_walmart__prepare.bulletpointseparator__label'} = 'Key features separator';
MLI18n::gi()->{'formfields_walmart__prepare.bulletpointseparator__help'} = 'Key features are taken from the meta description of the product and split at this separator. ", " (comma and space) keeps numbers like "1,000 mAh" or "10,5 cm" intact.';
