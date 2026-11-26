<?php
if (!class_exists('ML', false))
    throw new Exception();
if (!empty($aContent)) {
    // masked at render: the request object is live and shared
    $aMasked = MLHelper::getSecretInstance()->maskArray($aContent);
    new dBug($aMasked, '', true);
    // same data for the JSON viewer / copy button of magnalister.debugbar.js
    ?><textarea class="ml-devbar-json-source" hidden><?php echo htmlspecialchars(MLHelper::getSecretInstance()->encodeJson($aMasked)); ?></textarea><?php
}
?>


