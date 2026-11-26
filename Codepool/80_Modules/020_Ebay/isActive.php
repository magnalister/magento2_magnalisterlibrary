<?php
global $magnaConfig;
return (
        isset($magnaConfig['maranon']['Marketplaces'][(string)MLRequest::gi()->data('mp')])
        && $magnaConfig['maranon']['Marketplaces'][(string)MLRequest::gi()->data('mp')]=='ebay'
)?true:false;