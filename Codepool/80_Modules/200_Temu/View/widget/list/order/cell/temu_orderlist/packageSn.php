<?php
/* @var $oList ML_Temu_Model_List_Temu_Order */
/* @var $aOrder array */
 if (!class_exists('ML', false))
     throw new Exception();

$sPackageSn = isset($aOrder['PackageSn']) && $aOrder['PackageSn'] !== null ? $aOrder['PackageSn'] : '';
if ($sPackageSn !== '') {
    echo '<span class="statusGreen" title="' . htmlspecialchars($sPackageSn, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($sPackageSn, ENT_QUOTES, 'UTF-8') . '</span>';
} else {
    echo '<span class="statusGray">---</span>';
}
