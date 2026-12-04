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

/* @var $this  ML_Productlist_Controller_Widget_ProductList_Abstract */
/* @var $oList ML_Productlist_Model_ProductList_Abstract */
/* @var $aStatistic array */
 if (!class_exists('ML', false))
     throw new Exception();
?>
<?php if ($this instanceof ML_Productlist_Controller_Widget_ProductList_Abstract) { ?>
    <div class="ml-container-action-head">
        <h4>
            <?php echo $this->__('ML_LABEL_ACTIONS') ?>
        </h4>
    </div>
    <div class="ml-container-action">
        <div class="ml-container-inner ml-container-md"></div>
        <?php /* Both buttons in one row, the main action on the right. */ ?>
        <div class="ml-container-inner ml-temu-checkin-buttons">
            <?php /* The form title is the title of the progress popup, so it stays short. */ ?>
            <form class="ml-container-md" action="<?php echo $this->getCurrentUrl() ?>" method="post"
                  title="<?php echo $this->__('temu_button_upload_compliance_only') ?>">
                <?php foreach (MLHttp::gi()->getNeededFormFields() as $sName => $sValue) { ?>
                    <input type="hidden" name="<?php echo $sName ?>" value="<?php echo $sValue ?>"/>
                <?php } ?>
                <input type="hidden" name="<?php echo MLHttp::gi()->parseFormFieldName('method') ?>" value="checkinComplianceAdd"/>
                <input type="submit" value="<?php echo $this->__('temu_button_upload_compliance_only') ?>" class="ml-js-noBlockUi js-temu-compliance-upload mlbtn-gray action text"/>
            </form>
            <form class="ml-container-md" action="<?php echo $this->getCurrentUrl() ?>" method="post"
                  title="<?php echo MLI18n::gi()->ML_STATUS_FILTER_SYNC_ITEM ?>">
                <?php foreach (MLHttp::gi()->getNeededFormFields() as $sName => $sValue) { ?>
                    <input type="hidden" name="<?php echo $sName ?>" value="<?php echo $sValue ?>"/>
                <?php } ?>
                <input type="hidden" name="<?php echo MLHttp::gi()->parseFormFieldName('method') ?>" value="checkinAdd"/>
                <input type="submit" value="<?php echo $this->__('ML_BUTTON_LABEL_CHECKIN_ADD') ?>" class="ml-js-noBlockUi js-marketplace-upload mlbtn-red action text"/>
            </form>
        </div>
    </div>
    <div class="ml-temu-checkin-note">
        <p><strong><?php echo $this->__('ML_BUTTON_LABEL_CHECKIN_ADD') ?>:</strong> <?php echo $this->__('temu_checkin_note_add') ?></p>
        <p><strong><?php echo $this->__('temu_button_upload_compliance_only') ?>:</strong> <?php echo $this->__('temu_upload_compliance_only_info') ?></p>
    </div>
    <style>
        .ml-container-action .ml-temu-checkin-buttons {
            display: flex;
            flex-direction: row;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 10px;
        }
        .ml-temu-checkin-note {
            border: 1px solid #dadada;
            border-top: unset;
            padding: 12px 16px;
            font-size: 12px;
            line-height: 18px;
            color: #555555;
        }
        .ml-temu-checkin-note p {
            margin: 0 0 6px 0;
        }
        .ml-temu-checkin-note p:last-child {
            margin-bottom: 0;
        }
    </style>
    <div class="spacer"></div>
    <?php $this->includeView('widget_upload_ajax', array(
            'sProcess' => $this->__('ML_STATUS_FILTER_SYNC_CONTENT'),
            'sError' => $this->__('ML_ERROR_SUBMIT_PRODUCTS'),
            'sSuccess' => $this->__('ML_STATUS_FILTER_SYNC_SUCCESS'),
            'sInfo' => $this->__('temu_upload_explanation')
        )
    ); ?>
<?php $this->includeView('widget_temu_compliance_upload_ajax', array(
            'sProcess' => $this->__('temu_compliance_upload_process'),
            'sError' => $this->__('ML_ERROR_SUBMIT_PRODUCTS'),
            'sSuccess' => $this->__('temu_compliance_upload_success'),
            'sInfo' => $this->__('temu_upload_compliance_only_info')
        )
    ); ?>
<?php }
