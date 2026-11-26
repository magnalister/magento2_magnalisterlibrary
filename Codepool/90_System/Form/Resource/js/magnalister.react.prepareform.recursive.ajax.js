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
 * Unified React Prepare Form Recursive AJAX Override
 *
 * This override extends the base mlPrepareRecursiveAjax to integrate with
 * the React-based Variations component for all marketplaces (Amazon, eBay,
 * Hood, Check24, Otto, etc.). Before submitting the form, it ensures that
 * React has saved all pending attribute changes via AJAX.
 *
 * This single file replaces marketplace-specific overrides by dynamically
 * detecting the available React save function.
 */

var mlPrepareRecursiveAjax = null;
(function ($) {
    // Flag to prevent infinite loop when React save triggers form submit
    var isReactSaveCompleted = false;

    // The first trigger owns the active save until its callback or Promise settles.
    var activeReactSaveOwner = null;

    // Store active animation timers for cleanup
    var activeAnimationTimers = [];

    /**
     * Validate and scroll to first incomplete mandatory field
     * Checks for required fields marked with red bullet in their label
     *
     * @param {jQuery} form - The form element to validate
     * @returns {Object|null} - Returns {field, label} if incomplete field found, null if all complete
     */
    function validateAndScrollToFirstIncompleteField(form) {
        var incompleteField = null;

        // Find all fields marked as required (have red bullet in label)
        form.find('label').each(function () {
            var $label = $(this);

            var $requiredIndicator = $label.find('span').filter(function () {
                var $span = $(this);

                if ($span.hasClass('bull')) {
                    return true;
                }

                if ($span.text().trim() === '\u2022') {
                    return true;
                }

                var color = $span.css('color');
                if (color && (
                    color.indexOf('227, 26, 28') > -1 ||
                    color.indexOf('#e31a1c') > -1
                )) {
                    return true;
                }

                return false;
            });

            if ($requiredIndicator.length > 0) {
                var fieldId = $label.attr('for');
                // document.getElementById handles any character in IDs (including / and umlauts)
                // unlike jQuery $() which uses CSS selector parsing and fails on special chars.
                var $field = fieldId
                    ? $(document.getElementById(fieldId))
                    : $label.closest('tr, .form-group, .field-wrapper').find('input, select, textarea').first();

                if ($field.length > 0) {
                    if ($field.hasClass('hidden') || $field.closest('.hidden').length > 0 || !$field.is(':visible')) {
                        return true;
                    }

                    var fieldValue = $field.val();
                    var isEmpty = !fieldValue || fieldValue === '' || fieldValue === 'null' || fieldValue === '0';

                    if ($field.is('select')) {
                        var selectedOption = $field.find('option:selected');
                        var selectedValue = selectedOption.val();

                        isEmpty = !selectedOption.length ||
                            !selectedValue ||
                            selectedValue === '' ||
                            selectedValue === 'null' ||
                            selectedValue === '0';
                    }

                    if (isEmpty && !incompleteField) {
                        incompleteField = {
                            field: $field,
                            label: $label.text().trim()
                        };
                        return false;
                    }
                }
            }
        });

        if (incompleteField) {
            console.log('[Prepare Form] Found incomplete required field:', incompleteField.label);

            var $scrollTarget = incompleteField.field.closest('tr').length > 0
                ? incompleteField.field.closest('tr')
                : incompleteField.field;

            $scrollTarget[0].scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });

            var $fieldElement = incompleteField.field;
            if ($fieldElement.is('select') && $fieldElement.hasClass('select2-hidden-accessible')) {
                var $select2Wrapper = $fieldElement.next('.select2-container');
                if ($select2Wrapper.length > 0) {
                    $fieldElement = $select2Wrapper.find('.select2-selection');
                }
            }

            var originalBorder = $fieldElement.css('border');

            activeAnimationTimers.forEach(function (timerId) {
                clearTimeout(timerId);
            });
            activeAnimationTimers = [];

            var currentFlash = 0;
            var totalFlashes = 3;

            function animateFlash() {
                if (currentFlash >= totalFlashes) {
                    $fieldElement.css({
                        'border': '2px solid #e31a1c',
                        'box-shadow': '0 0 5px rgba(227, 26, 28, 0.5)'
                    });
                    return;
                }

                $fieldElement.css({
                    'border': '2px solid #e31a1c',
                    'box-shadow': '0 0 5px rgba(227, 26, 28, 0.5)'
                });

                var grayTimer = setTimeout(function () {
                    $fieldElement.css({
                        'border': originalBorder,
                        'box-shadow': 'none'
                    });

                    var redTimer = setTimeout(function () {
                        currentFlash++;
                        animateFlash();
                    }, 200);

                    activeAnimationTimers.push(redTimer);
                }, 200);

                activeAnimationTimers.push(grayTimer);
            }

            animateFlash();

            return incompleteField;
        }

        return null;
    }

    /**
     * Get the React save function - supports all marketplace-specific and generic names
     * Checks for marketplace-specific function names first, then falls back to generic
     * @returns {Function|null}
     */
    function getReactSaveFunction() {
        return window.magnalisterSaveVariations ||
               window.magnalisterSaveAmazonVariations ||
               window.magnalisterSaveEbayVariations ||
               window.magnalisterSaveHoodVariations ||
               window.magnalisterSaveCheck24Variations ||
               window.magnalisterSaveOttoVariations ||
               window.magnalisterSaveObiVariations ||
               window.magnalisterSaveMetroVariations ||
               window.magnalisterSaveEtsyVariations ||
               window.magnalisterSaveHitmeisterVariations ||
               null;
    }

    /**
     * Release an active save without allowing an older Promise to unlock a newer save.
     *
     * @param {Object} saveOwner - Identity of the save that requests the release
     */
    function releaseReactSaveOwner(saveOwner) {
        if (activeReactSaveOwner === saveOwner) {
            activeReactSaveOwner = null;
            if (saveOwner.hideLoading) {
                var hideLoading = saveOwner.hideLoading;
                saveOwner.hideLoading = null;
                hideLoading();
            }
        }
    }

    /**
     * Make a callback-free save terminal before releasing its ownership.
     *
     * @param {Object} saveOwner - Identity of the terminal save
     */
    function retireReactSaveOwner(saveOwner) {
        saveOwner.retired = true;
        releaseReactSaveOwner(saveOwner);
    }

    /**
     * Handle React component save before form submission
     *
     * @param {Function} onComplete - Callback to execute after React save completes
     */
    function handleReactSaveBeforeSubmit(onComplete) {
        var saveFunction = getReactSaveFunction();

        if (isReactSaveCompleted) {
            return false;
        }

        if (activeReactSaveOwner !== null) {
            return true;
        }

        if (typeof saveFunction === 'function') {
            var saveOwner = {callbackCompleted: false, retired: false, hideLoading: null};
            var saveResult;

            activeReactSaveOwner = saveOwner;
            console.log('[Prepare Form] React component detected, triggering save before form submission...');

            try {
                // The preparation progress dialog starts only after React has saved.
                // Cover that network wait with the existing loading indicator once per owner.
                if (typeof window.mlShowLoading === 'function' && typeof window.mlHideLoading === 'function') {
                    window.mlShowLoading();
                    saveOwner.hideLoading = window.mlHideLoading;
                }
                saveResult = saveFunction(function onReactSaveComplete() {
                    if (
                        saveOwner.callbackCompleted ||
                        saveOwner.retired ||
                        activeReactSaveOwner !== saveOwner
                    ) {
                        return;
                    }

                    saveOwner.callbackCompleted = true;
                    console.log('[Prepare Form] React save completed, proceeding with form submission...');

                    isReactSaveCompleted = true;
                    try {
                        onComplete();
                    } finally {
                        isReactSaveCompleted = false;
                        releaseReactSaveOwner(saveOwner);
                    }
                });

                if (saveResult && typeof saveResult.then === 'function') {
                    saveResult.then(
                        function onReactSaveResolved() {
                            if (!saveOwner.callbackCompleted) {
                                retireReactSaveOwner(saveOwner);
                            }
                        },
                        function onReactSaveRejected() {
                            if (!saveOwner.callbackCompleted) {
                                retireReactSaveOwner(saveOwner);
                            }
                        }
                    );
                }
            } catch (error) {
                retireReactSaveOwner(saveOwner);
                throw error;
            }

            return true;
        }

        return false;
    }

    mlPrepareRecursiveAjax = {
        triggerPrepareRecursiveAjax: function (form, aExtraData) {
            var hasReactComponent = typeof getReactSaveFunction() === 'function';

            if (
                form.attr('id').endsWith('_prepare_apply_form')
                || form.attr('id').endsWith('_prepare_form')
            ) {
                // Step 1: Validate mandatory fields BEFORE React save or form submit
                var incompleteField = validateAndScrollToFirstIncompleteField(form);
                if (incompleteField) {
                    console.log('[Prepare Form] Incomplete required field found:', incompleteField.label);
                    return true;
                }

                // Step 2: Check if React component needs to save
                if (hasReactComponent) {
                    var needsReactSave = handleReactSaveBeforeSubmit(function () {
                        mlSerializer.submitSerializedForm(form, aExtraData);
                    });

                    if (needsReactSave) {
                        return true;
                    }
                }

                // Original logic from base class
                var currentA = form,
                    ajaxData = $("#magnalister_recursive_ajax_data"),
                    // false, not true: onResponse below is the only thing that ever
                    // corrects this, and it never runs when a response cannot be read.
                    // Staying on the preparation form is the harmless outcome, jumping
                    // to the overview and reporting success is not.
                    redirect = false;

                try {
                    var attributeTitle = ajaxData.data('stitle-attribute');
                    var variationThemeTitle = ajaxData.data('stitle-variation');
                    if (attributeTitle && aExtraData['ml[action][prepareaction]'] === 'variation_theme') {
                        $('.magnalisterForm').attr('title', variationThemeTitle);
                    } else if (attributeTitle && aExtraData['ml[action][prepareaction]'] === '0') {
                        $('.magnalisterForm').attr('title', attributeTitle);
                    } else {
                        $('.magnalisterForm').attr('title', ajaxData.data('stitle'));
                    }
                } catch (e) {
                    console.log(e);
                    $('.magnalisterForm').attr('title', ajaxData.data('stitle'));
                }

                currentA.magnalisterRecursiveAjax({
                    sOffset: ajaxData.data('offset'),
                    sAddParam: ajaxData.data('ajax') + '=true&ml[preparedts]=' + mlPreparedTimestamp.now(),
                    aAddParam: [
                        "mlSerialize"
                    ],
                    oI18n: {
                        sProcess: ajaxData.data('sprocess'),
                        sError: ajaxData.data('serror'),
                        sSuccess: ajaxData.data('ssuccess')
                    },
                    onFinalize: function (blError) {
                        // On an error stay on the preparation form, whatever the server
                        // said about redirecting: the merchant has to correct a field
                        // here. Reloading (instead of just returning) is what brings the
                        // error message onto the page - it is kept in the session and
                        // rendered on the next page load, same as for every other
                        // preparation error.
                        if (redirect && !blError) {
                            window.location = ajaxData.data('redirect');
                        } else {
                            window.location = window.location;
                        }
                    },
                    onResponse: function (requestData) {
                        redirect = JSON.parse(requestData).info.redirect;
                    },
                    onProgessBarClick: function (data) {
                        console.dir({data: data});
                    },
                    blDebug: ajaxData.data('bldebug'),
                    sDebugLoopParam: ajaxData.data('saveselection') + '=true'
                });

                $(".ui-dialog").css({
                    'position': 'fixed',
                    'top': '50%',
                    'left': '50%',
                    'transform': 'translate(-50%, -50%)'
                });
                $(".ui-widget-overlay").css({
                    'position': 'fixed',
                    'top': '0',
                    'left': '0',
                    'width': '100%',
                    'height': '100%',
                });
                return true;
            } else if (
                form.attr('id').endsWith('_prepare_variations')
            ) {
                // Variations matching form: Save React state before allowing form submission
                if (hasReactComponent) {
                    var needsReactSave = handleReactSaveBeforeSubmit(function () {
                        console.log('[Prepare Form] React save completed, re-submitting form...');
                        mlSerializer.submitSerializedForm(form, aExtraData);
                    });

                    if (needsReactSave) {
                        return true;
                    }
                }
                // No React component OR React save already completed - let normal form submission proceed
                return false;
            } else {
                return false
            }

        },
    }
})(jqml);
