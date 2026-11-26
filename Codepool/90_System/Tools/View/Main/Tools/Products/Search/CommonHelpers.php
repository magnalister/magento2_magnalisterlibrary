<?php
/**
 * CommonHelpers.php - Shared helper closures for API diff preview.
 * Used by both ShopwareCloud and Shopify Product Search views.
 *
 * Exported variables:
 *   $renderDiffTable    - Closure: renders a diff comparison table
 *   $countChanges       - Closure: counts changes in a comparison result
 *   $renderCountBadge   - Closure: renders a section count badge
 *
 * Expected from parent scope:
 *   $this               - ML_Tools_Controller_Main_Tools_Products_SearchApiPreview (or subclass)
 *
 * NOTE: Label arrays ($aFieldLabels, etc.) are NOT defined here.
 *       Each shop defines its own labels in its DiffHelpers.php before including this file.
 */

// =========================================================================
// Helper closures
// =========================================================================

/**
 * Renders a diff comparison table for a given set of fields.
 *
 * @param ML_Tools_Controller_Main_Tools_Products_SearchApiPreview $controller
 * @param array $aCompared Output from compareFields(): [index => [field, local, api, status]]
 * @param array $aLabels Optional field-label mapping
 * @param bool $bShowHeader Whether to show the table header row
 */
$renderDiffTable = function($controller, $aCompared, $aLabels = array(), $bShowHeader = true) {
    echo '<table class="ml-diff-table">';
    if ($bShowHeader) {
        echo '<thead><tr>';
        echo '<th style="width:200px;">Field</th>';
        echo '<th>Local DB (current)</th>';
        echo '<th>Shop API (new)</th>';
        echo '<th style="width:80px;">Status</th>';
        echo '</tr></thead>';
    }
    echo '<tbody>';
    foreach ($aCompared as $row) {
        $sLabel = isset($aLabels[$row['field']]) ? $aLabels[$row['field']] : $row['field'];
        $sRowClass = 'ml-diff-' . $row['status'];

        // Format values for display
        $sLocalDisplay = $row['local'];
        $sApiDisplay = $row['api'];
        if (is_array($sLocalDisplay)) {
            $sLocalDisplay = json_encode($sLocalDisplay, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }
        if (is_array($sApiDisplay)) {
            $sApiDisplay = json_encode($sApiDisplay, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }

        $sStatusBadge = '';
        switch ($row['status']) {
            case 'same':
                $sStatusBadge = '<span class="ml-diff-status-badge ml-diff-status-same">=</span>';
                break;
            case 'changed':
                $sStatusBadge = '<span class="ml-diff-status-badge ml-diff-status-changed">CHANGED</span>';
                break;
            case 'new':
                $sStatusBadge = '<span class="ml-diff-status-badge ml-diff-status-new">NEW</span>';
                break;
        }

        echo '<tr class="' . $sRowClass . '">';
        echo '<td class="ml-diff-label">' . htmlspecialchars($sLabel) . '</td>';
        echo '<td>';
        if ($row['status'] === 'new' && $row['local'] === null) {
            echo '<span class="ml-diff-null">&mdash;</span>';
        } elseif ($sLocalDisplay === null || $sLocalDisplay === '') {
            echo '<span class="ml-diff-null">NULL</span>';
        } else {
            echo htmlspecialchars($sLocalDisplay);
        }
        echo '</td>';
        echo '<td class="ml-diff-value-new">';
        if ($sApiDisplay === null || $sApiDisplay === '') {
            echo '<span class="ml-diff-null">NULL</span>';
        } else {
            echo htmlspecialchars($sApiDisplay);
        }
        echo '</td>';
        echo '<td class="ml-diff-status">' . $sStatusBadge . '</td>';
        echo '</tr>';
    }
    echo '</tbody></table>';
};

/**
 * Counts changes in a compareFields result.
 * @return array [changes => int, total => int]
 */
$countChanges = function($aCompared) {
    $iChanges = 0;
    foreach ($aCompared as $row) {
        if ($row['status'] !== 'same') {
            $iChanges++;
        }
    }
    return array('changes' => $iChanges, 'total' => count($aCompared));
};

/**
 * Renders the section count badge.
 */
$renderCountBadge = function($iChanges, $iTotal, $bIsNew = false) {
    if ($bIsNew) {
        echo '<span class="ml-diff-section-count ml-diff-count-new">' . $iTotal . ' new</span>';
    } elseif ($iChanges > 0) {
        echo '<span class="ml-diff-section-count ml-diff-count-changes">' . $iChanges . ' change' . ($iChanges > 1 ? 's' : '') . '</span>';
    } else {
        echo '<span class="ml-diff-section-count ml-diff-count-same">no changes</span>';
    }
};
