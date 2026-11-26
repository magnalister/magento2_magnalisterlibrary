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

// Description and images stay fixed inputs; the fields every item needs whatever
// its product type are matched in their own block (API
// GetCategoryIndependentAttributes), the product type's attributes in the
// 'category' group + variation matching (API GetCategoryDetails).
MLSetting::gi()->walmart_prepare_apply_form = array(
    'details' => '{#setting:formgroups_walmart__prepare_details#}',
    'categoryindependentattributes' => '{#setting:formgroups_walmart__prepare_category_independent_attributes#}',
    'category' => '{#setting:formgroups_walmart__prepare_category#}',
    'variationmatching' => '{#setting:formgroups_walmart__prepare_variationmatching#}',
);

MLSetting::gi()->walmart_prepare_variations = array(
    'categoryindependentattributes' => '{#setting:formgroups_walmart__prepare_category_independent_attributes#}',
    'variations' => '{#setting:formgroups_walmart__prepare_variations#}',
    'variationmatching' => '{#setting:formgroups_walmart__prepare_variationmatching#}',
    'action' => '{#setting:formgroups_walmart__prepare_action#}',
);
