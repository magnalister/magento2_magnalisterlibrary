<?php
if (!class_exists('ML', false))
    throw new Exception();
if (!empty($aContent)) {
    $aMasked = MLHelper::getSecretInstance()->maskArray($aContent);
    echo print_m($aMasked);
    // same data for the JSON viewer / copy button of magnalister.debugbar.js
    ?><textarea class="ml-devbar-json-source" hidden><?php echo htmlspecialchars(MLHelper::getSecretInstance()->encodeJson($aMasked)); ?></textarea><?php
}
?>


