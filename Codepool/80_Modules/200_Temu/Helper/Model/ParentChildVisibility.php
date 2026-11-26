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

/**
 * Temu parent-child attribute visibility (server-side).
 *
 * Temu category attributes can be hierarchical: a parent attribute declares
 * `childAttributes` (a map from the parent's selected value id (vid) to a list
 * of {childRefPid, groupId}), and a child attribute declares `parentRefPid`.
 * A child only "applies" when the parent's currently-selected value matches the
 * vid that triggers it.
 *
 * The React prepare form already hides children whose parent value does not
 * trigger them (see react/attribute-matching/src/utils/parentChildVisibility.ts).
 * This class ports the same logic so the VerifyAddItems/AddItems upload payload
 * only contains child attribute values that the parent's selected value(s)
 * actually trigger — a stale child value (left over from a previously-selected
 * parent value) must not be submitted.
 *
 * Two key encodings:
 *   - GetCategoryDetails `DATA.attributes` is keyed by the plain attribute name
 *     (e.g. "prop_121") and carries refPid/childAttributes/parentRefPid.
 *   - The stored prepare values (ShopVariation) are keyed by the HEX encoding of
 *     that name (e.g. bin2hex("prop_121")).
 *
 * All methods are pure (no framework/DB access) so they can be unit-tested
 * stand-alone.
 */
class ML_Temu_Helper_Model_ParentChildVisibility {

    /**
     * Extract ALL selected marketplace vids from a single stored attribute value.
     *
     * Mirrors the React getSelectedVids(): a matching parent may be mapped to
     * several marketplace values at once, each triggering its own children.
     *
     * @param mixed $storedValue A ShopVariation entry (assoc array with Code/Values).
     * @return string[] De-duplicated vids in first-seen order.
     */
    public static function getSelectedVids($storedValue) {
        if (!is_array($storedValue)) {
            return array();
        }
        $sCode   = isset($storedValue['Code']) ? $storedValue['Code'] : null;
        $mValues = isset($storedValue['Values']) ? $storedValue['Values'] : null;
        if (empty($sCode) || empty($mValues)) {
            return array();
        }

        $aCollected = array();
        $push = function ($v) use (&$aCollected) {
            if (is_string($v) && $v !== '') {
                $aCollected[] = $v;
            } elseif (is_int($v)) {
                $aCollected[] = (string)$v;
            }
        };

        if ($sCode === 'attribute_value') {
            // User picked one or more predefined marketplace values.
            if (is_string($mValues)) {
                $push($mValues);
            } elseif (is_array($mValues) && isset($mValues['AttributeValue'])) {
                $mAv = $mValues['AttributeValue'];
                if (is_array($mAv)) {
                    foreach ($mAv as $v) {
                        $push($v);
                    }
                } else {
                    $push($mAv);
                }
            } elseif (is_array($mValues)) {
                // Multiselect: Values is a plain array of vids (React) or an
                // integer-keyed object-map of vids on initial PHP load. Collect
                // every vid; each one can trigger its own children.
                foreach ($mValues as $v) {
                    $push($v);
                }
            }
        } elseif ($sCode !== 'freetext') {
            // Shop-attribute matching: Values is a list (React) or an integer-keyed
            // object-map (PHP initial load) of rows, each carrying Marketplace.Key.
            if (is_array($mValues)) {
                foreach ($mValues as $aRow) {
                    if (is_array($aRow) && isset($aRow['Marketplace']['Key'])) {
                        $mKey = $aRow['Marketplace']['Key'];
                        if (is_array($mKey)) {
                            foreach ($mKey as $v) {
                                $push($v);
                            }
                        } else {
                            $push($mKey);
                        }
                    }
                }
            }
        }

        return array_values(array_unique($aCollected));
    }

    /**
     * Compute the set of VISIBLE attribute names given the category-detail
     * attributes and the stored values. Mirrors React getVisibleAttributeKeys().
     *
     * @param array $aCategoryAttributes GetCategoryDetails DATA.attributes (keyed by plain name).
     * @param array $aStoredAttributes   Stored prepare values (keyed by hex name).
     * @return array Set of visible plain names as name => true.
     */
    public static function getVisibleAttributeNames($aCategoryAttributes, $aStoredAttributes) {
        // refPid -> plain name reverse lookup; detect whether any hierarchy exists.
        $aRefPidToName = array();
        $blHasHierarchy = false;
        foreach ($aCategoryAttributes as $sName => $aAttr) {
            if (isset($aAttr['refPid'])) {
                $aRefPidToName[(string)$aAttr['refPid']] = $sName;
            }
            if (isset($aAttr['parentRefPid'])) {
                $blHasHierarchy = true;
            }
        }

        // Fast path: no parent-child relationship at all → everything visible.
        if (!$blHasHierarchy) {
            $aAll = array();
            foreach ($aCategoryAttributes as $sName => $aAttr) {
                $aAll[$sName] = true;
            }
            return $aAll;
        }

        $aVisible = array();
        $aQueue = array();

        // Seed with root attributes (no parentRefPid).
        foreach ($aCategoryAttributes as $sName => $aAttr) {
            if (!isset($aAttr['parentRefPid'])) {
                $aVisible[$sName] = true;
                $aQueue[] = $sName;
            }
        }

        // BFS: for each visible parent, union the children triggered by the
        // parent's selected vid(s).
        while (!empty($aQueue)) {
            $sName = array_shift($aQueue);
            $aAttr = $aCategoryAttributes[$sName];

            $mChildAttributes = isset($aAttr['childAttributes']) ? $aAttr['childAttributes'] : null;
            // childAttributes is either a {vid: [...]} map or an empty array ([])
            // meaning "no children"; skip anything that is not a non-empty map.
            if (!is_array($mChildAttributes) || self::isSequentialArray($mChildAttributes)) {
                continue;
            }

            $sHexKey = bin2hex($sName);
            $aStored = isset($aStoredAttributes[$sHexKey]) ? $aStoredAttributes[$sHexKey] : null;
            $aSelectedVids = self::getSelectedVids($aStored);
            if (empty($aSelectedVids)) {
                continue; // No value selected → no children visible.
            }

            foreach ($aSelectedVids as $sVid) {
                if (!isset($mChildAttributes[$sVid]) || !is_array($mChildAttributes[$sVid])) {
                    continue;
                }
                foreach ($mChildAttributes[$sVid] as $aRef) {
                    if (!isset($aRef['childRefPid'])) {
                        continue;
                    }
                    $sChildName = isset($aRefPidToName[(string)$aRef['childRefPid']])
                        ? $aRefPidToName[(string)$aRef['childRefPid']]
                        : null;
                    if ($sChildName !== null && !isset($aVisible[$sChildName])) {
                        $aVisible[$sChildName] = true;
                        $aQueue[] = $sChildName; // A child may itself be a parent.
                    }
                }
            }
        }

        return $aVisible;
    }

    /**
     * Remove stale child attribute values from stored attributes.
     *
     * A stored entry is dropped only when its attribute is a CHILD (has
     * parentRefPid in the category details) AND it is not in the visible set for
     * the parent's current selection. Non-child entries, and entries not present
     * in the category details, are always kept. When the category has no
     * hierarchy (or details are unavailable) the stored attributes are returned
     * unchanged (fail-open).
     *
     * @param array $aStoredAttributes   Stored prepare values keyed by hex name.
     * @param array $aCategoryAttributes GetCategoryDetails DATA.attributes keyed by plain name.
     * @return array Filtered stored attributes.
     */
    public static function filterStaleChildren($aStoredAttributes, $aCategoryAttributes) {
        if (!is_array($aStoredAttributes) || empty($aStoredAttributes)
            || !is_array($aCategoryAttributes) || empty($aCategoryAttributes)) {
            return $aStoredAttributes;
        }

        // Only act when a hierarchy exists.
        $blHasHierarchy = false;
        foreach ($aCategoryAttributes as $aAttr) {
            if (isset($aAttr['parentRefPid'])) {
                $blHasHierarchy = true;
                break;
            }
        }
        if (!$blHasHierarchy) {
            return $aStoredAttributes;
        }

        $aVisible = self::getVisibleAttributeNames($aCategoryAttributes, $aStoredAttributes);

        foreach ($aStoredAttributes as $sHexKey => $mValue) {
            $sName = self::safeHex2Bin($sHexKey);
            if ($sName === null) {
                continue; // Not a hex-encoded name → keep untouched.
            }
            // Drop a stored entry only when it is a CHILD that is not visible for the
            // parent's current selection. Two kinds of children are recognised:
            //  - one still defined by the current category details (has parentRefPid), and
            //  - a synthetic free-text child key (`prop_-<synthetic refPid>`) that the
            //    current details no longer define at all — e.g. a leftover from a previous
            //    marketplace attribute-id format after the canonical format changed.
            // Both are only ever emitted as children, so removing an invisible one can
            // never touch a real root/parent attribute (those use `prop_<positive id>`).
            $blIsKnownChild = isset($aCategoryAttributes[$sName])
                && isset($aCategoryAttributes[$sName]['parentRefPid']);
            $blIsSyntheticChildKey = strpos($sName, 'prop_-') === 0;
            if (($blIsKnownChild || $blIsSyntheticChildKey) && !isset($aVisible[$sName])) {
                unset($aStoredAttributes[$sHexKey]);
            }
        }

        return $aStoredAttributes;
    }

    /**
     * Compute the set of VALID attribute names given the RESOLVED value of each
     * attribute for one product/variant.
     *
     * Unlike getVisibleAttributeNames (which works on the raw stored matching and
     * unions every matched value), this keys off the single value each attribute
     * actually resolves to in the upload payload. A child is valid only when its
     * parent resolved to a value AND that value triggers the child. Roots (no
     * parentRefPid) are always valid.
     *
     * @param array $aCategoryAttributes GetCategoryDetails DATA.attributes (plain name keyed).
     * @param array $aResolvedVids       plain name → resolved vid (string) or list of vids;
     *                                    absent/empty means the attribute has no value.
     * @return array Set of valid plain names as name => true.
     */
    public static function getValidResolvedNames($aCategoryAttributes, $aResolvedVids) {
        $aRefPidToName = array();
        foreach ($aCategoryAttributes as $sName => $aAttr) {
            if (isset($aAttr['refPid'])) {
                $aRefPidToName[(string)$aAttr['refPid']] = $sName;
            }
        }

        $aValid = array();
        $aQueue = array();

        // Root attributes are always valid.
        foreach ($aCategoryAttributes as $sName => $aAttr) {
            if (!isset($aAttr['parentRefPid'])) {
                $aValid[$sName] = true;
                $aQueue[] = $sName;
            }
        }

        while (!empty($aQueue)) {
            $sName = array_shift($aQueue);
            $aAttr = isset($aCategoryAttributes[$sName]) ? $aCategoryAttributes[$sName] : null;
            if ($aAttr === null) {
                continue;
            }

            $mChildAttributes = isset($aAttr['childAttributes']) ? $aAttr['childAttributes'] : null;
            if (!is_array($mChildAttributes) || self::isSequentialArray($mChildAttributes)) {
                continue;
            }

            // The parent's RESOLVED value(s) for this variant.
            $mResolved = isset($aResolvedVids[$sName]) ? $aResolvedVids[$sName] : null;
            if ($mResolved === null || $mResolved === '') {
                continue; // Parent has no value → its children stay invalid (orphans).
            }
            $aVids = is_array($mResolved) ? $mResolved : array($mResolved);

            // Fail-safe: if the parent resolved to a value that is not one of its
            // valid marketplace vids (e.g. a mis-resolved shop value submitted
            // instead of a vid), keep ALL of the parent's children rather than
            // dropping them — a resolution glitch must not silently remove
            // configured child attributes. A vid that IS valid but simply triggers
            // no children still (correctly) drops them. `values` lists the parent's
            // valid vids; when it is unavailable we fall back to trusting the vid.
            $aParentValues = (isset($aAttr['values']) && is_array($aAttr['values']))
                ? $aAttr['values'] : array();
            $blResolvedToValidVid = false;
            foreach ($aVids as $mVid) {
                if ((string)$mVid !== '' && isset($aParentValues[(string)$mVid])) {
                    $blResolvedToValidVid = true;
                    break;
                }
            }
            $blMisResolved = (!empty($aParentValues) && !$blResolvedToValidVid);

            $aTriggeredRefGroups = array();
            if ($blMisResolved) {
                // Unrecognised parent value → keep every child of this parent.
                foreach ($mChildAttributes as $aRefs) {
                    if (is_array($aRefs)) {
                        $aTriggeredRefGroups[] = $aRefs;
                    }
                }
            } else {
                foreach ($aVids as $mVid) {
                    $sVid = (string)$mVid;
                    if ($sVid !== '' && isset($mChildAttributes[$sVid]) && is_array($mChildAttributes[$sVid])) {
                        $aTriggeredRefGroups[] = $mChildAttributes[$sVid];
                    }
                }
            }

            foreach ($aTriggeredRefGroups as $aRefs) {
                foreach ($aRefs as $aRef) {
                    if (!isset($aRef['childRefPid'])) {
                        continue;
                    }
                    $sChildName = isset($aRefPidToName[(string)$aRef['childRefPid']])
                        ? $aRefPidToName[(string)$aRef['childRefPid']]
                        : null;
                    if ($sChildName !== null && !isset($aValid[$sChildName])) {
                        $aValid[$sChildName] = true;
                        $aQueue[] = $sChildName;
                    }
                }
            }
        }

        return $aValid;
    }

    /**
     * Drop orphaned/mismatched child attributes from the RESOLVED payload map.
     *
     * Operates on the resolved category attributes (after matching resolution),
     * keyed by the hex-encoded attribute name. A child entry is removed when its
     * parent's resolved value does not trigger it — including the case where the
     * parent resolved to no value at all (so it is absent from the payload and its
     * children would be orphans). Non-child entries and entries not present in the
     * category details are always kept. Fail-open when there is no hierarchy.
     *
     * @param array $aResolvedByHex     Resolved payload: hex name → resolved value.
     * @param array $aCategoryAttributes GetCategoryDetails DATA.attributes (plain name keyed).
     * @return array Filtered resolved payload.
     */
    public static function filterResolvedOrphans($aResolvedByHex, $aCategoryAttributes) {
        if (!is_array($aResolvedByHex) || empty($aResolvedByHex)
            || !is_array($aCategoryAttributes) || empty($aCategoryAttributes)) {
            return $aResolvedByHex;
        }

        $blHasHierarchy = false;
        foreach ($aCategoryAttributes as $aAttr) {
            if (isset($aAttr['parentRefPid'])) {
                $blHasHierarchy = true;
                break;
            }
        }
        if (!$blHasHierarchy) {
            return $aResolvedByHex;
        }

        // Map the resolved payload to plain names for lookup.
        $aResolvedByName = array();
        foreach ($aResolvedByHex as $sHexKey => $mValue) {
            $sName = self::safeHex2Bin($sHexKey);
            if ($sName !== null) {
                $aResolvedByName[$sName] = $mValue;
            }
        }

        $aValid = self::getValidResolvedNames($aCategoryAttributes, $aResolvedByName);

        foreach ($aResolvedByHex as $sHexKey => $mValue) {
            $sName = self::safeHex2Bin($sHexKey);
            if ($sName === null || !isset($aCategoryAttributes[$sName])) {
                continue; // Not a known category attribute → keep untouched.
            }
            $blIsChild = isset($aCategoryAttributes[$sName]['parentRefPid']);
            if ($blIsChild && !isset($aValid[$sName])) {
                unset($aResolvedByHex[$sHexKey]);
            }
        }

        return $aResolvedByHex;
    }

    /**
     * True when the array is a sequential (list) array. An empty array counts as
     * a list — the Temu API emits `[]` for "no children" instead of `{}`.
     */
    private static function isSequentialArray($aArr) {
        if (!is_array($aArr)) {
            return false;
        }
        if (empty($aArr)) {
            return true;
        }
        return array_keys($aArr) === range(0, count($aArr) - 1);
    }

    /**
     * hex2bin() that returns null instead of warning/false on non-hex input.
     */
    private static function safeHex2Bin($sHex) {
        if (!is_string($sHex) || $sHex === '' || (strlen($sHex) % 2) !== 0
            || !ctype_xdigit($sHex)) {
            return null;
        }
        $sBin = hex2bin($sHex);
        return $sBin === false ? null : $sBin;
    }
}
