/**
 * Temu-specific submit validation for the shared React variations host.
 *
 * The shared host owns serializer interception. This adapter contributes only
 * Temu rules that cannot be expressed as generic React validation state.
 */
(function installMagnalisterTemuVariationsValidation(window, document) {
    'use strict';

    if (
        window.MagnalisterTemuVariationsValidation
        && typeof window.MagnalisterTemuVariationsValidation.registerSection === 'function'
    ) {
        return;
    }

    function TemuValidationController() {
        this.sections = {};
        this.highlightTimerId = null;
        this.highlightedCheckboxContainer = null;
    }

    TemuValidationController.HIGHLIGHT_DURATION_MS = 2500;
    TemuValidationController.CHECKBOX_ERROR_ID = 'temu-variation-checkbox-error';

    TemuValidationController.prototype.configureSection = function (key, options) {
        if (Object.prototype.hasOwnProperty.call(this.sections, key)) {
            this.clearCheckboxHighlight();
        }
        this.sections[key] = options || {};
    };

    TemuValidationController.prototype.resolveFormElement = function (form) {
        if (form && form.nodeType === 1) {
            return form;
        }

        if (form && form[0] && form[0].nodeType === 1) {
            return form[0];
        }

        return null;
    };

    TemuValidationController.prototype.sectionBelongsToForm = function (section, formElement) {
        var component = section.componentId
            ? document.getElementById(section.componentId)
            : null;

        return Boolean(
            component
            && formElement
            && (
                component === formElement
                || (typeof formElement.contains === 'function' && formElement.contains(component))
            )
        );
    };

    TemuValidationController.prototype.removeCheckboxError = function () {
        var existingError = document.getElementById(TemuValidationController.CHECKBOX_ERROR_ID);
        if (existingError && existingError.parentNode) {
            existingError.parentNode.removeChild(existingError);
        }
    };

    TemuValidationController.prototype.showCheckboxError = function (checkboxContainer, message) {
        var existingError = document.getElementById(TemuValidationController.CHECKBOX_ERROR_ID);
        if (!existingError && checkboxContainer.parentNode) {
            existingError = document.createElement('div');
            existingError.id = TemuValidationController.CHECKBOX_ERROR_ID;
            existingError.style.cssText =
                'padding: 8px 15px; color: #e31a1c; font-size: 13px; font-weight: bold;';
            checkboxContainer.parentNode.insertBefore(existingError, checkboxContainer.nextSibling);
        }

        if (existingError) {
            existingError.textContent = message || '';
        }
    };

    TemuValidationController.prototype.clearCheckboxHighlight = function () {
        if (this.highlightTimerId !== null) {
            clearTimeout(this.highlightTimerId);
            this.highlightTimerId = null;
        }

        if (this.highlightedCheckboxContainer) {
            this.highlightedCheckboxContainer.style.border = '';
            this.highlightedCheckboxContainer.style.borderRadius = '';
            this.highlightedCheckboxContainer = null;
        }
    };

    TemuValidationController.prototype.highlightCheckboxes = function (checkboxContainer) {
        var controller = this;

        this.clearCheckboxHighlight();
        this.highlightedCheckboxContainer = checkboxContainer;
        checkboxContainer.style.border = '2px solid #e31a1c';
        checkboxContainer.style.borderRadius = '4px';
        this.highlightTimerId = setTimeout(function clearTemuCheckboxHighlight() {
            controller.clearCheckboxHighlight();
        }, TemuValidationController.HIGHLIGHT_DURATION_MS);
    };

    TemuValidationController.prototype.validateCheckboxSelection = function (section) {
        if (!section.checkboxContainerId) {
            return true;
        }

        var checkboxContainer = document.getElementById(section.checkboxContainerId);
        if (!checkboxContainer) {
            return true;
        }

        var checkboxes = checkboxContainer.querySelectorAll('.temu-variation-checkbox');
        var checkedCount = 0;
        for (var checkboxIndex = 0; checkboxIndex < checkboxes.length; checkboxIndex++) {
            if (checkboxes[checkboxIndex].checked) {
                checkedCount++;
            }
        }

        // "Product has no variation" replaces the selection: magnalister sends a substitute spec
        var noVariationCheckbox = checkboxContainer.querySelector('.temu-variation-none-checkbox');
        var blNoVariation = !!(noVariationCheckbox && noVariationCheckbox.checked);

        if (checkboxes.length === 0 || checkedCount > 0 || blNoVariation) {
            this.removeCheckboxError();
            return true;
        }

        this.showCheckboxError(checkboxContainer, section.checkboxRequiredMessage);
        if (typeof checkboxContainer.scrollIntoView === 'function') {
            checkboxContainer.scrollIntoView({behavior: 'smooth', block: 'center'});
        }
        this.highlightCheckboxes(checkboxContainer);
        return false;
    };

    TemuValidationController.prototype.hasReactValidationErrors = function (section) {
        var errors = section.validationErrorsKey
            ? window[section.validationErrorsKey]
            : null;

        if (!errors || errors.length === 0) {
            return false;
        }

        if (section.scrollEventName) {
            document.dispatchEvent(new CustomEvent(section.scrollEventName));
        }
        return true;
    };

    TemuValidationController.prototype.collectUnmatchedOptionalAttributes = function (section) {
        if (!section.currentValuesKey || !section.checkboxContainerId) {
            return [];
        }

        var currentValues = window[section.currentValuesKey] || {};
        var unmatchedKeys = [];
        var seenKeys = {};
        var attributeKey;

        for (attributeKey in currentValues) {
            if (!Object.prototype.hasOwnProperty.call(currentValues, attributeKey)) {
                continue;
            }

            var selectedValue = currentValues[attributeKey];
            if (!selectedValue || !selectedValue.Code) {
                unmatchedKeys.push(attributeKey);
                seenKeys[attributeKey] = true;
            }
        }

        var checkboxContainer = document.getElementById(section.checkboxContainerId);
        var checkedBoxes = checkboxContainer
            ? checkboxContainer.querySelectorAll('.temu-variation-checkbox:checked')
            : [];
        for (var checkboxIndex = 0; checkboxIndex < checkedBoxes.length; checkboxIndex++) {
            attributeKey = checkedBoxes[checkboxIndex].getAttribute('data-variation-key');
            if (
                attributeKey
                && !Object.prototype.hasOwnProperty.call(currentValues, attributeKey)
                && !seenKeys[attributeKey]
            ) {
                unmatchedKeys.push(attributeKey);
                seenKeys[attributeKey] = true;
            }
        }

        return unmatchedKeys;
    };

    TemuValidationController.prototype.markUnmatchedOptionalAttributes = function (unmatchedKeys) {
        for (var keyIndex = 0; keyIndex < unmatchedKeys.length; keyIndex++) {
            var row = document.querySelector('[data-attribute-key="' + unmatchedKeys[keyIndex] + '"]');
            if (!row) {
                continue;
            }

            var nativeSelector = row.querySelector('.attribute-selector');
            if (nativeSelector) {
                nativeSelector.classList.add('has-error');
            }

            var reactSelector = row.querySelector('.attribute-selector-react-select');
            if (reactSelector) {
                reactSelector.classList.add('has-error');
            }
        }

        var firstRow = unmatchedKeys.length > 0
            ? document.querySelector('[data-attribute-key="' + unmatchedKeys[0] + '"]')
            : null;
        if (firstRow && typeof firstRow.scrollIntoView === 'function') {
            firstRow.scrollIntoView({behavior: 'smooth', block: 'center'});
        }
    };

    /**
     * "Product has no variation" is saved by its own request, outside the React save queue.
     * While that request runs, hold the submit back and send it again once the flag is
     * stored; otherwise the verification would read the matching without the flag.
     *
     * @return {boolean} true when the submit was held back
     */
    TemuValidationController.prototype.deferWhileNoVariationSaving = function (section, form, aExtraData, $btn) {
        if (!section.checkboxContainerId) {
            return false;
        }

        var checkboxContainer = document.getElementById(section.checkboxContainerId);
        var noVariationCheckbox = checkboxContainer
            ? checkboxContainer.querySelector('.temu-variation-none-checkbox')
            : null;
        var pending = noVariationCheckbox ? noVariationCheckbox.__mlNoVariationSave : null;
        if (!pending || typeof pending.then !== 'function') {
            return false;
        }

        // Several clicks while saving still lead to one submit
        if (!noVariationCheckbox.__mlResubmitQueued) {
            noVariationCheckbox.__mlResubmitQueued = true;
            pending.then(function resubmitAfterNoVariationSave() {
                noVariationCheckbox.__mlResubmitQueued = false;
                if (typeof mlSerializer !== 'undefined' && mlSerializer.submitSerializedForm) {
                    mlSerializer.submitSerializedForm(form, aExtraData, $btn);
                }
            }, function noVariationSaveFailed() {
                // The checkbox shows the stored state again; the merchant submits anew
                noVariationCheckbox.__mlResubmitQueued = false;
            });
        }
        return true;
    };

    TemuValidationController.prototype.validate = function (form, aExtraData, $btn) {
        var formElement = this.resolveFormElement(form);
        var applicableSections = [];
        var sectionKey;

        for (sectionKey in this.sections) {
            if (
                Object.prototype.hasOwnProperty.call(this.sections, sectionKey)
                && this.sectionBelongsToForm(this.sections[sectionKey], formElement)
            ) {
                applicableSections.push(this.sections[sectionKey]);
            }
        }

        for (var pendingSectionIndex = 0; pendingSectionIndex < applicableSections.length; pendingSectionIndex++) {
            if (this.deferWhileNoVariationSaving(applicableSections[pendingSectionIndex], form, aExtraData, $btn)) {
                return false;
            }
        }

        for (var checkboxSectionIndex = 0; checkboxSectionIndex < applicableSections.length; checkboxSectionIndex++) {
            if (!this.validateCheckboxSelection(applicableSections[checkboxSectionIndex])) {
                return false;
            }
        }

        for (var errorSectionIndex = 0; errorSectionIndex < applicableSections.length; errorSectionIndex++) {
            if (this.hasReactValidationErrors(applicableSections[errorSectionIndex])) {
                return false;
            }
        }

        for (var optionalSectionIndex = 0; optionalSectionIndex < applicableSections.length; optionalSectionIndex++) {
            var unmatchedKeys = this.collectUnmatchedOptionalAttributes(
                applicableSections[optionalSectionIndex]
            );
            if (unmatchedKeys.length > 0) {
                this.markUnmatchedOptionalAttributes(unmatchedKeys);
                return false;
            }
        }

        return true;
    };

    TemuValidationController.prototype.destroy = function () {
        this.clearCheckboxHighlight();
        this.sections = {};
    };

    var controller = null;
    var unregisterGuard = null;

    function ensureController() {
        if (controller) {
            return controller;
        }

        var sharedHost = window.MagnalisterVariationsHost;
        if (!sharedHost || typeof sharedHost.registerSubmitGuard !== 'function') {
            console.warn('[Temu Variations] Shared validation host is not available.');
            return null;
        }

        controller = new TemuValidationController();
        unregisterGuard = sharedHost.registerSubmitGuard('temu-variations', controller);
        return controller;
    }

    function registerSection(key, options) {
        var activeController = ensureController();
        if (activeController) {
            activeController.configureSection(key, options);
        }
    }

    function destroy() {
        var activeController = controller;
        controller = null;

        if (typeof unregisterGuard === 'function') {
            unregisterGuard();
        }
        unregisterGuard = null;

        if (activeController) {
            activeController.destroy();
        }
    }

    window.MagnalisterTemuVariationsValidation = {
        registerSection: registerSection,
        destroy: destroy
    };
})(window, document);
