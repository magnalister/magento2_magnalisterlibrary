<?php
// only the do-URLs the API calls; the module has no page
return count(array_intersect(array('SyncPurchasePrices', 'SendProductData'), explode(',', (string)MLRequest::gi()->data('do')))) > 0;
