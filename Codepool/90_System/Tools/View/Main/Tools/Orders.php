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
 * (c) 2010 - 2025 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */
/**
 * @var $this ML_Tools_Controller_Main_Tools_Orders
 */
?>
<table class="attributesTable">
<tr>
    <td>
    <form method="post" action="<?php echo $this->getCurrentUrl(); ?>">
        <div style="display:none">
            <?php foreach (MLHttp::gi()->getNeededFormFields() as $sKey => $sValue) { ?>
                <input type="hidden" name="<?php echo $sKey ?>" value="<?php echo $sValue ?>"/>
            <?php } ?>
        </div>
        <table class="attributesTable">
            <tr>
                <td>
                    <label for="ml-sku">Marketplace Order Id :</label>
                </td>
                <td>
                    <input type="text" name="<?php echo MLHttp::gi()->parseFormFieldName('orderspecial') ?>" value="<?php echo $this->getRequestedOrderSpecial() ?>">
                </td>
                <td>
                    <button type="sumit" class="mlbtn">Search Order</button>
                </td>
            </tr>
            <tr>
                <td>
                    <label style="display:inline-flex; align-items:center; gap:5px;">
                        <input type="hidden" name="<?php echo MLHttp::gi()->parseFormFieldName('searchlogs') ?>" value="off"/>
                        <input type="checkbox" name="<?php echo MLHttp::gi()->parseFormFieldName('searchlogs') ?>" value="on"
                            <?php echo $this->getRequest('searchlogs') !== 'off' ? 'checked' : '' ?>/>
                        Search in order logs
                    </label>
                </td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td>
                    <label style="display:inline-flex; align-items:center; gap:5px;">
                        <input type="hidden" name="<?php echo MLHttp::gi()->parseFormFieldName('showalllogs') ?>" value="off"/>
                        <input type="checkbox" name="<?php echo MLHttp::gi()->parseFormFieldName('showalllogs') ?>" value="on"
                            <?php echo $this->getRequest('showalllogs') === 'on' ? 'checked' : '' ?>/>
                        Show all log entries (default: last 20)
                    </label>
                </td>
                <td></td>
                <td></td>
            </tr>
            <?php if ($this->isExpert()) { ?>
                <tr>
                    <td>
                        <label for="ml-sku"><?php echo MLShop::gi()->getShopSystemName() ?> order id :</label>
                    </td>
                    <td>
                        <input type="text" name="<?php echo MLHttp::gi()->parseFormFieldName('shoporderid') ?>"
                               value="<?php echo $this->getRequestedShopOrderId() ?>">
                    </td>
                    <td></td>
                </tr>
            <?php } ?>

        <?php if (!$this->isExpert()) { ?>
            <tr>
                <td></td>
                <td></td>
                <td>
                        <button type="submit" class="mlbtn" name="<?php echo MLHttp::gi()->parseFormFieldName('mode') ?>" value="expert">
                            Show expert tool
                        </button>

                </td>
            </tr>
        <?php } else { ?>
                <tr>
                    <td>
                        <h3 style="color: red">Expert tools, be careful to use them</h3>
                    </td>
                    <td></td>
                    <td></td>
                </tr>
                <tr>
                    <td>
                        <input type="hidden" name="<?php echo MLHttp::gi()->parseFormFieldName('mode') ?>" value="expert"/>
                        <button type="submit" class="mlbtn" name="<?php echo MLHttp::gi()->parseFormFieldName('action') ?>" value="resetOrderStatus">
                            Reset Order Status
                        </button>
                    </td>
                    <td style="width: min-content">
                        Use this action to set order status to open status, to sent order status to marketplace again
                    </td>
                    <td></td>
                </tr>
                <?php if (MLSetting::gi()->blDev) { ?>
                    <tr>
                        <td>
                            <select name="<?php echo MLHttp::gi()->parseFormFieldName('apirequest') ?>">
                                <option value="yes">send request on API</option>
                                <option value="no">don't send request on API</option>
                            </select>
                        </td>
                        <td>
                            <button type="submit" class="mlbtn"
                                    name="<?php echo MLHttp::gi()->parseFormFieldName('action') ?>"
                                    value="unacknowledge">
                                UnAcknowledge Imported Order
                            </button>
                        </td>
                        <td></td>
                    </tr>
                    <!--                <tr>-->
                    <!--                    <td></td>-->
                    <!--                    <td>-->
                    <!--                        <button type="sumit" class="mlbtn" name="--><?php //echo MLHttp::gi()->parseFormFieldName('action') ?><!--" value="recreateProducts">-->
                    <!--                            Delete and recreate order products-->
                    <!--                        </button>-->
                    <!--                    </td>-->
                    <!--                </tr>-->
                <?php } ?>
        <?php } ?>
        </table>

    </form>
<style>
.ml-order-results h3 { margin:20px 0 8px 0; padding:6px 10px; background:#eee; color:#333; font-size:14px; }
.ml-order-results h4 { margin:15px 0 5px 0; padding:4px 10px; background:#f5f5f5; color:#555; font-size:13px; }
</style>
<?php
$aData = $this->getOrderData();
$fnRenderLogResults = function($oController) {
    $aLogResults = $oController->getLogSearchResults();
    if ($aLogResults === null) {
        return;
    } ?>
    <div style="margin-top:15px;">
        <h3>Log Search Results</h3>
        <?php if (empty($aLogResults)) { ?>
            <p>No log entries found for this order.</p>
        <?php } else {
            foreach ($aLogResults as $sFileName => $aFileData) {
                $aEntries = $aFileData['entries'];
                $iTotal = $aFileData['total'];
                $bTruncated = $aFileData['truncated'];
                ?>
                <h4><?php echo htmlspecialchars($sFileName) ?> (<?php
                    if ($bTruncated) {
                        echo 'Showing last ' . count($aEntries) . ' of ' . $iTotal;
                    } else {
                        echo $iTotal . ' match' . ($iTotal !== 1 ? 'es' : '');
                    }
                ?>)</h4>
                <table border="1" style="width:100%;border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th>Position</th>
                            <th>Date</th>
                            <th>Build</th>
                            <th style="width:80%;">Data</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($aEntries as $iLine => $aEntry) { ?>
                        <tr>
                            <td><?php echo $iLine; ?></td>
                            <td><?php if (!empty($aEntry['isodate'])) { ?><time datetime="<?php echo htmlspecialchars($aEntry['isodate']); ?>" data-ml-local-time title="<?php echo htmlspecialchars('In the log file: ' . $aEntry['date'] . ' (' . MLHelper::gi('LogTimestamp')->getLogTimeZoneName() . ')'); ?>"><?php echo htmlspecialchars($aEntry['date']); ?></time><?php } else { echo htmlspecialchars($aEntry['date']); } ?></td>
                            <td><?php echo htmlspecialchars($aEntry['build']); ?></td>
                            <td>
                                <?php
                                $aJson = json_decode($aEntry['data'], true);
                                if ($aJson === null) {
                                    echo htmlspecialchars($aEntry['data']);
                                } else { ?>
                                    <table border="1" style="width:100%;border-collapse: collapse;">
                                        <?php foreach ($aJson as $sKey => $mValue) { ?>
                                            <tr>
                                                <th><?php echo htmlspecialchars($sKey); ?></th>
                                                <td style="width:80%;">
                                                <?php if (is_array($mValue)) {
                                                    new dBug($mValue, '', true);
                                                } elseif (strpos($mValue, '<pre>') !== false) {
                                                    echo $mValue;
                                                } elseif (strpos($mValue, "\n") !== false) {
                                                    echo '<pre style="margin:0;white-space:pre-wrap;word-break:break-all;">' . htmlspecialchars($mValue) . '</pre>';
                                                } else {
                                                    echo htmlspecialchars($mValue);
                                                } ?>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    </table>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            <?php }
        } ?>
    </div>
<?php };
$sOrderSearchUrl = $this->getCurrentUrl();
$fnRenderDataTable = function($aTableData) use ($sOrderSearchUrl) {
    $aOrderKeys = array('special', 'orders_id', 'current_orders_id', 'MOrderId', 'orderno_marketplace', 'ShopOrderID', 'MOrderID');
    ?>
    <table border="1" style="width:100%;border-collapse: collapse;">
        <?php foreach ($aTableData as $sKey => $mValue) { ?>
            <tr>
                <th style="text-align:left;padding:3px 6px;white-space:nowrap;"><?php echo htmlspecialchars($sKey); ?></th>
                <td style="padding:3px 6px;width:80%;">
                <?php if (is_array($mValue) || is_object($mValue)) {
                    Kint::dump($mValue);
                } elseif ($mValue === null) { ?>
                    <span style="color:#999;">null</span>
                <?php } else {
                    if (in_array($sKey, $aOrderKeys) && !empty($mValue)) {
                        $sSearchUrl = $sOrderSearchUrl
                            . (strpos($sOrderSearchUrl, '?') !== false ? '&' : '?')
                            . MLHttp::gi()->parseFormFieldName('orderspecial') . '=' . urlencode($mValue);
                        ?>
                        <a class="ml-js-noBlockUi" href="<?php echo htmlspecialchars($sSearchUrl); ?>" title="Search this order" style="color:#3a87ad;"><?php echo htmlspecialchars((string)$mValue); ?></a>
                    <?php } else {
                        $sVal = (string)$mValue;
                        if (strpos($sVal, "\n") !== false) {
                            echo '<pre style="margin:0;white-space:pre-wrap;word-break:break-all;">' . htmlspecialchars($sVal) . '</pre>';
                        } else {
                            echo htmlspecialchars($sVal);
                        }
                    }
                } ?>
                </td>
            </tr>
        <?php } ?>
    </table>
<?php };
if (is_array($aData) && !empty($aData) && isset($aData['$oOrder->data()']) && isset($aData['Shop'])) { ?>
<div class="ml-order-results">
    <table style="width:100%">
        <tr>
            <td style="vertical-align:top">
                <h3>magnalister Order Table Data</h3>
                <?php $fnRenderDataTable($aData['$oOrder->data()']); ?>
            </td>
            <td style="vertical-align:top">
                <h3>Shop Order Data</h3>
                <?php $fnRenderDataTable($aData['Shop']); ?>
            </td>
        </tr>
        <?php if (isset($aData['Attributes'])) { ?>
            <tr>
            <td></td>
            <td style="vertical-align:top">
                <h3>Shop Order Freetext Attributes</h3>
                <?php $fnRenderDataTable($aData['Attributes']); ?>
            </td>
            </tr>
        <?php } ?>
        <?php if (isset($aData['AllMetafields'])) { ?>
            <tr>
            <td></td>
            <td style="vertical-align:top">
                <h3>All Order Metafields</h3>
                <p style="margin:0 0 6px;color:#666;">
                    Read from the order itself, not from the synchronized definition list.
                    Entries marked <em>[no definition]</em> are unstructured &ndash; they are
                    hidden in the Shopify admin and cannot appear in the regular metafield
                    selects, but their data is there.
                </p>
                <?php $fnRenderDataTable($aData['AllMetafields']); ?>
            </td>
            </tr>
        <?php } ?>
    </table>
    <?php $fnRenderLogResults($this); ?>
</div>
<?php } else if ($this->getRequestedOrderSpecial() !== null) { ?>
<div class="ml-order-results">
    <table style="clear:left;">

        <tr>
            <td>
                <h3>Result of search</h3>
            </td>
            <td>

            </td>
        </tr>
        <tr>
            <td>
                Order not found.
            </td>
            <td>

            </td>
        </tr>
    </table>
    <?php $fnRenderLogResults($this); ?>
</div>
<?php
}
?>
    </td>
</tr>
</table>
<div id="ml-order-nav" style="display:none;position:fixed;top:80px;right:20px;background:#fff;border:1px solid #bbb;border-radius:6px;padding:0;box-shadow:0 4px 16px rgba(0,0,0,0.2),0 1px 4px rgba(0,0,0,0.1);z-index:9999;max-width:250px;font-size:12px;">
    <div id="ml-order-nav-toggle" style="padding:8px 12px;cursor:pointer;text-align:right;border-bottom:1px solid #ddd;user-select:none;background:#f8f8f8;border-radius:6px 6px 0 0;font-weight:bold;color:#555;">
        <span style="float:left;">Sections</span>
        <span id="ml-order-nav-icon">&#x25B2;</span>
    </div>
    <div id="ml-order-nav-links" style="padding:5px 0;max-height:300px;overflow-y:auto;"></div>
</div>
<script>
jqml(document).ready(function () {
    var container = document.getElementById('ml-order-nav');
    var linksDiv = document.getElementById('ml-order-nav-links');
    var toggle = document.getElementById('ml-order-nav-toggle');
    var icon = document.getElementById('ml-order-nav-icon');
    if (!container || !linksDiv) return;

    var allHeadings = document.querySelectorAll('h3, h4');
    var count = 0;
    for (var i = 0; i < allHeadings.length; i++) {
        var h = allHeadings[i];
        var text = h.textContent.replace(/^\s+|\s+$/g, '');
        if (!text || text.length < 2) continue;
        var id = 'ml-nav-section-' + count;
        h.setAttribute('id', id);
        var a = document.createElement('a');
        a.href = '#' + id;
        a.textContent = text.length > 30 ? text.substring(0, 28) + '...' : text;
        a.className = 'ml-js-noBlockUi';
        a.style.cssText = 'display:block;padding:4px 12px;color:#333;text-decoration:none;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;';
        if (h.tagName === 'H4') {
            a.style.paddingLeft = '24px';
            a.style.fontSize = '11px';
        }
        a.onmouseover = function() { this.style.background = '#f0f0f0'; };
        a.onmouseout = function() { this.style.background = 'transparent'; };
        a.onclick = function(targetId) {
            return function(e) {
                e.preventDefault();
                var el = document.getElementById(targetId);
                if (el) {
                    el.scrollIntoView({behavior: 'smooth', block: 'start'});
                    setTimeout(function() { window.scrollTo({left: 0, behavior: 'smooth'}); }, 100);
                }
            };
        }(id);
        linksDiv.appendChild(a);
        count++;
    }
    if (count > 1) {
        container.style.display = 'block';
    }
    var collapsed = false;
    toggle.onclick = function() {
        collapsed = !collapsed;
        linksDiv.style.display = collapsed ? 'none' : 'block';
        icon.textContent = collapsed ? '\u25BC' : '\u25B2';
    };
});
</script>
<?php
//foreach (MLShop::gi()->getMarketplaces() as $iMarketPlace => $sMarketplace) {
//    try {
//        ML::gi()->init(array('mp' => $iMarketPlace));
//        $aMarketplacesName = $sMarketplace.' '.(isset($aTabIdents[$iMarketPlace]) && $aTabIdents[$iMarketPlace] != '' ? ': '.$aTabIdents[$iMarketPlace].' ' : '').'('.$iMarketPlace.')';
//        $aToBeSynchronized =  MLOrder::factory()->getOutOfSyncOrdersArray();
//        Kint::dump(array("To be synchronized [$aMarketplacesName]"=>$aToBeSynchronized));
//        ML::gi()->init(array());
//        if(!empty($aToBeSynchronized)){
//            break;
//        }
//
//    } catch (Exception $oEx) {//modul dont exists or not configured - do nothing
//    }
//}
