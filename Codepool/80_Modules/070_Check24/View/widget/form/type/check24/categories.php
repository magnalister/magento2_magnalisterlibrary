<?php
 if (!class_exists('ML', false))
     throw new Exception();
if (MLHttp::gi()->isAjax()) {
    MLSetting::gi()->add('aAjaxPlugin', array('content' => $aField['check24_categories']['oCategory']->renderAjax()));
} else {
    ?>
    <div class="check24CatVisual" id="<?php echo $aField['id'] ?>_visual">
        <?php $this->includeType($this->getSubField($aField)) ?>
    </div>
    <?php
    if (isset($aField['check24_categories']['oCategory'])) {
        echo $aField['check24_categories']['oCategory']->renderView();
    }
}
