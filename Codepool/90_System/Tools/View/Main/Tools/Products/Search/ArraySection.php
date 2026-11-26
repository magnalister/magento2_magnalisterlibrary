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
 * Sub-view: Renders an array as a styled collapsible section.
 * Replaces Kint::dump() / dBug() with consistent magnalister styling.
 *
 * Features:
 * - Flat arrays: rendered as table with Field | Value columns
 * - Nested arrays: rendered with sub-section labels + tables
 * - Deep nesting (depth > 2): tabs [JSON | Array] with recursive structured view
 * - JSON string values: tabs [JSON | Array] with decoded table view
 * - Unix timestamps: shows formatted date alongside raw value
 *
 * Defines $renderArrayAsSection closure in caller's scope.
 */

/**
 * Formats a scalar value for HTML display.
 * Handles null, booleans, empty strings, JSON strings, and unix timestamps.
 *
 * @param mixed $mValue The value to format
 * @return string HTML-safe display string
 */
$formatValue = function($mValue) {
    if ($mValue === null) {
        return '<span class="ml-diff-null">NULL</span>';
    }
    if ($mValue === true) {
        return 'true';
    }
    if ($mValue === false) {
        return 'false';
    }
    if (is_string($mValue) && $mValue === '') {
        return '<span class="ml-diff-null">(empty)</span>';
    }

    $sDisplay = htmlspecialchars((string)$mValue);

    // Detect unix timestamps (numeric, reasonable range: 2000-01-01 to 2040-01-01)
    if (is_numeric($mValue) && $mValue > 946684800 && $mValue < 2208988800) {
        $sDisplay .= ' <span class="ml-diff-null">(' . date('Y-m-d H:i:s', (int)$mValue) . ')</span>';
    }

    // Detect JSON strings: show tabs [JSON | Array] for decoded view
    if (is_string($mValue) && strlen($mValue) > 1 && ($mValue[0] === '{' || $mValue[0] === '[')) {
        $decoded = json_decode($mValue, true);
        if ($decoded !== null && is_array($decoded)) {
            // Build inline table for the decoded array
            $sArrayView = '<table class="ml-diff-table"><thead><tr><th>Key</th><th>Value</th></tr></thead><tbody>';
            foreach ($decoded as $dk => $dv) {
                $sArrayView .= '<tr><td class="ml-diff-label">' . htmlspecialchars((string)$dk) . '</td><td>';
                if (is_array($dv)) {
                    $sArrayView .= '<div class="ml-diff-json-block">'
                        . htmlspecialchars(json_encode($dv, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))
                        . '</div>';
                } elseif ($dv === null) {
                    $sArrayView .= '<span class="ml-diff-null">NULL</span>';
                } elseif ($dv === true) {
                    $sArrayView .= 'true';
                } elseif ($dv === false) {
                    $sArrayView .= 'false';
                } else {
                    $sArrayView .= htmlspecialchars((string)$dv);
                }
                $sArrayView .= '</td></tr>';
            }
            $sArrayView .= '</tbody></table>';

            $sDisplay = '<div class="ml-diff-tabs ml-diff-tabs--inline">';
            $sDisplay .= '<div class="ml-diff-tab-bar">';
            $sDisplay .= '<span class="ml-diff-tab ml-diff-tab--active" onclick="mlSwitchTab(this,\'json\')">JSON</span>';
            $sDisplay .= '<span class="ml-diff-tab" onclick="mlSwitchTab(this,\'array\')">Array</span>';
            $sDisplay .= '</div>';
            $sDisplay .= '<div class="ml-diff-tab-panel ml-diff-tab-panel--active" data-tab="json">';
            $sDisplay .= '<div class="ml-diff-json-block">'
                . htmlspecialchars(json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))
                . '</div>';
            $sDisplay .= '</div>';
            $sDisplay .= '<div class="ml-diff-tab-panel" data-tab="array">' . $sArrayView . '</div>';
            $sDisplay .= '</div>';
            return $sDisplay;
        }
    }

    return $sDisplay;
};

/**
 * Renders an array as a collapsible section with table/JSON display.
 *
 * @param string $sTitle Section title
 * @param array|mixed $aData Data to render
 * @param bool $bExpanded Whether to start expanded (default: false)
 */
$renderArrayAsSection = function($sTitle, $aData, $bExpanded = false) use (&$renderArrayAsSection, $formatValue) {
    $sExpandedClass = $bExpanded ? ' ml-expanded' : '';
    $sToggle = $bExpanded ? '[-]' : '[+]';

    // Count items for badge
    $iCount = 0;
    if (is_array($aData)) {
        $iCount = count($aData);
    }
    ?>
    <div class="ml-diff-section">
        <div class="ml-diff-section-header" onclick="mlToggleSection(this)">
            <span class="ml-diff-section-toggle"><?php echo $sToggle; ?></span>
            <span class="ml-diff-section-title"><?php echo htmlspecialchars($sTitle); ?></span>
            <span class="ml-diff-section-count ml-diff-count-same"><?php echo $iCount; ?> items</span>
        </div>
        <div class="ml-diff-section-body<?php echo $sExpandedClass; ?>">
            <?php
            if (!is_array($aData) || empty($aData)) {
                echo '<div class="ml-diff-nodata">' . ($aData === null ? 'NULL' : (empty($aData) ? 'Empty' : htmlspecialchars((string)$aData))) . '</div>';
            } else {
                // Check if this is a flat key-value array (no nested arrays/objects as values)
                $bHasNested = false;
                foreach ($aData as $mValue) {
                    if (is_array($mValue) || is_object($mValue)) {
                        $bHasNested = true;
                        break;
                    }
                }

                if (!$bHasNested) {
                    // Flat array: render as simple table
                    echo '<table class="ml-diff-table">';
                    echo '<thead><tr><th>Field</th><th>Value</th></tr></thead>';
                    echo '<tbody>';
                    foreach ($aData as $sKey => $mValue) {
                        echo '<tr>';
                        echo '<td class="ml-diff-label">' . htmlspecialchars((string)$sKey) . '</td>';
                        echo '<td>' . $formatValue($mValue) . '</td>';
                        echo '</tr>';
                    }
                    echo '</tbody></table>';
                } else {
                    // Mixed or nested: render each key
                    foreach ($aData as $sKey => $mValue) {
                        if (is_array($mValue) || is_object($mValue)) {
                            $aSubData = is_object($mValue) ? (array)$mValue : $mValue;
                            // Check nesting depth
                            $bDeepNested = false;
                            foreach ($aSubData as $sv) {
                                if (is_array($sv) || is_object($sv)) {
                                    $bDeepNested = true;
                                    break;
                                }
                            }
                            if ($bDeepNested) {
                                // Deep nesting: sub-section label + tabs [JSON | Array]
                                echo '<div class="ml-diff-subsection-label">' . htmlspecialchars((string)$sKey) . ' (' . count($aSubData) . ' items)</div>';
                                echo '<div class="ml-diff-tabs">';
                                echo '<div class="ml-diff-tab-bar">';
                                echo '<span class="ml-diff-tab ml-diff-tab--active" onclick="mlSwitchTab(this,\'json\')">JSON</span>';
                                echo '<span class="ml-diff-tab" onclick="mlSwitchTab(this,\'array\')">Array</span>';
                                echo '</div>';
                                // JSON tab (default)
                                echo '<div class="ml-diff-tab-panel ml-diff-tab-panel--active" data-tab="json">';
                                echo '<div class="ml-diff-json-block">';
                                echo htmlspecialchars(json_encode($aSubData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                                echo '</div></div>';
                                // Array tab - recursive structured rendering
                                echo '<div class="ml-diff-tab-panel" data-tab="array">';
                                foreach ($aSubData as $subKey => $subVal) {
                                    if (is_array($subVal) || is_object($subVal)) {
                                        $renderArrayAsSection((string)$subKey, is_object($subVal) ? (array)$subVal : $subVal, false);
                                    } else {
                                        echo '<div class="ml-diff-kv-row">';
                                        echo '<div class="ml-diff-subsection-label">' . htmlspecialchars((string)$subKey) . '</div>';
                                        echo '<div class="ml-diff-simple-value">' . $formatValue($subVal) . '</div>';
                                        echo '</div>';
                                    }
                                }
                                echo '</div></div>';
                            } else {
                                // Shallow nested: sub-section label + table
                                echo '<div class="ml-diff-subsection-label">' . htmlspecialchars((string)$sKey) . '</div>';
                                echo '<table class="ml-diff-table">';
                                echo '<thead><tr><th>Field</th><th>Value</th></tr></thead>';
                                echo '<tbody>';
                                foreach ($aSubData as $sk => $sv) {
                                    echo '<tr>';
                                    echo '<td class="ml-diff-label">' . htmlspecialchars((string)$sk) . '</td>';
                                    echo '<td>' . $formatValue($sv) . '</td>';
                                    echo '</tr>';
                                }
                                echo '</tbody></table>';
                            }
                        } else {
                            // Simple value within mixed array: inline display (side by side)
                            echo '<div class="ml-diff-kv-row">';
                            echo '<div class="ml-diff-subsection-label">' . htmlspecialchars((string)$sKey) . '</div>';
                            echo '<div class="ml-diff-simple-value">' . $formatValue($mValue) . '</div>';
                            echo '</div>';
                        }
                    }
                }
            }
            ?>
        </div>
    </div>
    <?php
};
