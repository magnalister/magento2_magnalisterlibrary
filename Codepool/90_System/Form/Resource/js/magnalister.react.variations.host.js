/**
 * Shared React variations host lifecycle for marketplace prepare forms.
 *
 * Marketplace views provide only their host identity and React configuration.
 * Root ownership, validation dispatching, retries, refreshes, and cleanup stay
 * centralized here so every marketplace follows the same lifecycle contract.
 */
(function installMagnalisterVariationsHostRuntime(window, document) {
    'use strict';

    if (
        window.MagnalisterVariationsHost
        && typeof window.MagnalisterVariationsHost.bootstrap === 'function'
    ) {
        return;
    }

    var DEFAULT_LIBRARY_NAMES = ['MagnalisterVariations', 'MagnalisterAmazonVariations'];
    var DEFAULT_COMPONENT_NAMES = ['AmazonVariations'];

    function normalizeCandidateNames(candidateNames, fallbackNames) {
        return Object.prototype.toString.call(candidateNames) === '[object Array]'
            && candidateNames.length > 0
            ? candidateNames.slice()
            : fallbackNames.slice();
    }

    function resolveVariationsDependency(config) {
        var libraryNames = config.libraryNames;
        var componentNames = config.componentNames;

        for (var libraryIndex = 0; libraryIndex < libraryNames.length; libraryIndex++) {
            var library = window[libraryNames[libraryIndex]];
            if (!library) {
                continue;
            }

            for (var componentIndex = 0; componentIndex < componentNames.length; componentIndex++) {
                var component = library[componentNames[componentIndex]];
                if (typeof component === 'function') {
                    return {
                        library: library,
                        component: component
                    };
                }
            }
        }

        return null;
    }

    function getSubmitGuards() {
        window.__magnalisterVariationsSubmitGuards =
            window.__magnalisterVariationsSubmitGuards || {};

        return window.__magnalisterVariationsSubmitGuards;
    }

    function registerSubmitGuard(key, guard) {
        var guards = getSubmitGuards();
        var previousGuard = guards[key];

        if (previousGuard && previousGuard !== guard && typeof previousGuard.destroy === 'function') {
            previousGuard.destroy();
        }

        guards[key] = guard;

        var dispatcher = window.__magnalisterVariationsSubmitDispatcher;
        if (
            dispatcher
            && typeof mlSerializer !== 'undefined'
            && mlSerializer.submitSerializedForm !== dispatcher.wrapper
        ) {
            mlSerializer.submitSerializedForm = dispatcher.wrapper;
        }

        return function unregisterSubmitGuard() {
            if (guards[key] !== guard) {
                return;
            }

            delete guards[key];
            if (typeof guard.destroy === 'function') {
                guard.destroy();
            }
        };
    }

    function bootstrap(options) {
        options = options || {};
        var displayName = options.displayName || 'Magnalister Variations';
        var hostKey = options.hostKey;
        var hostGenerationToken = {};

        window.__magnalisterVariationsHostGenerations =
            window.__magnalisterVariationsHostGenerations || {};

        var hostGenerations = window.__magnalisterVariationsHostGenerations;
        hostGenerations[hostKey] = hostGenerationToken;

        function ownsHostGeneration() {
            return hostGenerations[hostKey] === hostGenerationToken;
        }

        // Global configuration for the React component
        window.magnalisterReactConfig = window.magnalisterReactConfig || {};
        var hostConfig = {
            componentId: options.componentId,
            props: options.props,
            apiEndpoint: options.apiEndpoint,
            formSelector: options.formSelector || '.magnalisterForm',
            libraryNames: normalizeCandidateNames(options.libraryNames, DEFAULT_LIBRARY_NAMES),
            componentNames: normalizeCandidateNames(options.componentNames, DEFAULT_COMPONENT_NAMES),
            valuesKey: options.valuesKey || null,
            generationToken: hostGenerationToken
        };
        window.magnalisterReactConfig[options.configKey] = hostConfig;
        hostConfig.configSignature = JSON.stringify({
            props: hostConfig.props,
            apiEndpoint: hostConfig.apiEndpoint,
            libraryNames: hostConfig.libraryNames,
            componentNames: hostConfig.componentNames,
            valuesKey: hostConfig.valuesKey
        });

        // Install one shared validation dispatcher and refresh this host's live record.
        var installerCompleted = (function installMagnalisterVariationsSubmitDispatcher() {
        var config = hostConfig;
        var componentId = config.componentId;
        var currentContainer = document.getElementById(componentId);
        var dispatcher = window.__magnalisterVariationsSubmitDispatcher;

        window.__magnalisterVariationsMountedRoots =
            window.__magnalisterVariationsMountedRoots || {};

        var mountedRoots = window.__magnalisterVariationsMountedRoots;
        var previousMountedRoot = mountedRoots[hostKey];
        var previousHost = dispatcher && dispatcher.hosts && dispatcher.hosts[hostKey];
        var liveMountedRoot = null;
        var preserveValidation = previousHost
            && previousMountedRoot
            && previousMountedRoot.componentId === componentId
            && previousMountedRoot.container === currentContainer
            && currentContainer
            && document.getElementById(componentId) === currentContainer
            && currentContainer.__magnalisterVariationsReactRootState === previousMountedRoot.rootState
            && previousMountedRoot.rootState
            && previousMountedRoot.rootState.status === 'mounted'
            && previousMountedRoot.rootState.owner === previousMountedRoot.owner
            && previousMountedRoot.rootState.configSignature === config.configSignature;

        // Invalidate validation before unmounting so late callbacks cannot block a submit.
        if (previousHost && !preserveValidation) {
            previousHost.active = false;
            previousHost.validationErrors = [];
            previousHost.container = null;
            previousHost.rootState = null;
            previousHost.rootOwner = null;
            previousHost.generationToken = null;
        }
        if (!preserveValidation) {
            window[options.validationErrorsKey] = [];
        }

        if (
            previousMountedRoot
            && previousMountedRoot.componentId === componentId
            && previousMountedRoot.container === currentContainer
            && currentContainer
            && document.getElementById(componentId) === currentContainer
            && currentContainer.__magnalisterVariationsReactRootState === previousMountedRoot.rootState
            && previousMountedRoot.rootState
            && previousMountedRoot.rootState.status === 'mounted'
            && previousMountedRoot.rootState.owner === previousMountedRoot.owner
        ) {
            liveMountedRoot = previousMountedRoot;
            liveMountedRoot.generationToken = hostGenerationToken;
            liveMountedRoot.rootState.generationToken = hostGenerationToken;
        } else if (previousMountedRoot && mountedRoots[hostKey] === previousMountedRoot) {
            delete mountedRoots[hostKey];

            var staleContainer = previousMountedRoot.container;
            var staleRootState = previousMountedRoot.rootState;
            var ownsStaleMarker = staleContainer
                && staleRootState
                && staleContainer.__magnalisterVariationsReactRootState === staleRootState
                && staleRootState.owner === previousMountedRoot.owner;

            if (ownsStaleMarker) {
                staleRootState.status = 'unmounting';

                // Clear the owned marker before unmount can reenter this inline host.
                delete staleContainer.__magnalisterVariationsReactRootState;

                if (staleRootState.root && typeof staleRootState.root.unmount === 'function') {
                    try {
                        staleRootState.root.unmount();
                    } catch (unmountError) {
                        // The owned marker is still cleared so this generation can recover.
                    }
                }

                if (!ownsHostGeneration()) {
                    return false;
                }
            }
        }

        if (!ownsHostGeneration()) {
            return false;
        }

        // Adopt an exact mounted marker when this script is upgraded on an already-live page.
        if (!liveMountedRoot && currentContainer) {
            var existingRootState = currentContainer.__magnalisterVariationsReactRootState;

            if (
                existingRootState
                && existingRootState.status === 'mounted'
                && existingRootState.owner
            ) {
                existingRootState.generationToken = hostGenerationToken;
                liveMountedRoot = {
                    componentId: componentId,
                    container: currentContainer,
                    rootState: existingRootState,
                    owner: existingRootState.owner,
                    generationToken: hostGenerationToken
                };
                mountedRoots[hostKey] = liveMountedRoot;
            }
        }

        if (typeof mlSerializer === 'undefined' || !mlSerializer.submitSerializedForm) {
            console.warn('[' + displayName + '] mlSerializer not available, validation interception disabled');
            return ownsHostGeneration();
        }

        if (!dispatcher) {
            dispatcher = {
                delegate: mlSerializer.submitSerializedForm,
                hosts: {},
                guards: getSubmitGuards(),
                wrapper: null
            };

            dispatcher.wrapper = function magnalisterVariationsSubmitDispatcher(form, aExtraData, $btn) {
                var formElement = form && form.nodeType === 1
                    ? form
                    : (form && form[0] && form[0].nodeType === 1 ? form[0] : null);
                var guardKey;
                var hostKey;

                for (guardKey in dispatcher.guards) {
                    if (!Object.prototype.hasOwnProperty.call(dispatcher.guards, guardKey)) {
                        continue;
                    }

                    var guard = dispatcher.guards[guardKey];
                    if (guard && typeof guard.validate === 'function' && guard.validate(form, aExtraData, $btn) === false) {
                        return false;
                    }
                }

                for (hostKey in dispatcher.hosts) {
                    if (!Object.prototype.hasOwnProperty.call(dispatcher.hosts, hostKey)) {
                        continue;
                    }

                    var host = dispatcher.hosts[hostKey];
                    var container = host.container;
                    var rootState = host.rootState;
                    var isMounted = host.active
                        && container
                        && window.__magnalisterVariationsHostGenerations
                        && window.__magnalisterVariationsHostGenerations[hostKey] === host.generationToken
                        && document.getElementById(host.componentId) === container
                        && container.__magnalisterVariationsReactRootState === rootState
                        && rootState
                        && (rootState.status === 'mounted' || rootState.status === 'initializing')
                        && rootState.owner === host.rootOwner;
                    var belongsToForm = formElement && container && (
                        formElement === container
                        || (typeof formElement.contains === 'function' && formElement.contains(container))
                    );

                    var blocksForValidation = host.validationPolicy === 'errors-only'
                        ? host.validationErrors.length > 0
                        : host.validationPolicy === 'external'
                            ? false
                            : (!host.validationReady || host.validationErrors.length > 0);

                    if (isMounted && belongsToForm && blocksForValidation) {
                        if (host.validationReady && host.validationErrors.length > 0) {
                            document.dispatchEvent(new CustomEvent(host.scrollEventName));
                        }
                        return false;
                    }
                }

                return dispatcher.delegate.call(this, form, aExtraData, $btn);
            };

            window.__magnalisterVariationsSubmitDispatcher = dispatcher;
        }

        if (!ownsHostGeneration()) {
            return false;
        }

        if (mlSerializer.submitSerializedForm !== dispatcher.wrapper) {
            mlSerializer.submitSerializedForm = dispatcher.wrapper;
        }

        if (!ownsHostGeneration()) {
            return false;
        }

        dispatcher.hosts[hostKey] = {
            active: true,
            componentId: componentId,
            container: currentContainer,
            rootState: liveMountedRoot ? liveMountedRoot.rootState : null,
            rootOwner: liveMountedRoot ? liveMountedRoot.owner : null,
            generationToken: hostGenerationToken,
            scrollEventName: options.eventPrefix + '-scroll-to-error',
            validationPolicy: options.validationPolicy || 'owned-ready',
            validationErrors: preserveValidation ? previousHost.validationErrors : [],
            validationReady: preserveValidation ? previousHost.validationReady : false
        };
        return ownsHostGeneration();
        })();

        if (!installerCompleted || !ownsHostGeneration()) {
            return;
        }

    // Initialize React component when DOM and the UMD bundle are ready.
    (function bootstrapVariations() {
        function VariationsBootstrapController(
            config,
            registry,
            registryKey,
            container,
            generationRegistry,
            generationToken
        ) {
            this.config = config;
            this.registry = registry;
            this.registryKey = registryKey;
            this.componentId = config.componentId;
            this.container = container;
            this.generationRegistry = generationRegistry;
            this.generationToken = generationToken;
            this.attemptCount = 0;
            this.retryTimerId = null;
            this.domReadyListener = null;
            this.started = false;
            this.terminal = false;
            this.initializationInProgress = false;
            this.rootOwnerToken = {};
        }

        VariationsBootstrapController.MAX_ATTEMPTS = 50;
        VariationsBootstrapController.RETRY_DELAY_MS = 50;

        VariationsBootstrapController.prototype.clearRetryTimer = function () {
            if (this.retryTimerId !== null) {
                clearTimeout(this.retryTimerId);
                this.retryTimerId = null;
            }
        };

        VariationsBootstrapController.prototype.removeDomReadyListener = function () {
            if (this.domReadyListener !== null) {
                document.removeEventListener('DOMContentLoaded', this.domReadyListener);
                this.domReadyListener = null;
            }
        };

        VariationsBootstrapController.prototype.updateConfig = function (config) {
            this.config = config;
        };

        VariationsBootstrapController.prototype.isSameGeneration = function (config, container) {
            return this.componentId === config.componentId && this.container === container;
        };

        VariationsBootstrapController.prototype.isCurrentGenerationToken = function (generationToken) {
            return !this.terminal
                && this.generationToken === generationToken
                && this.generationRegistry[this.registryKey] === generationToken
                && this.registry[this.registryKey] === this;
        };

        VariationsBootstrapController.prototype.isCurrentHostGeneration = function () {
            return this.isCurrentGenerationToken(this.generationToken);
        };

        VariationsBootstrapController.prototype.adoptGenerationToken = function (generationToken) {
            this.generationToken = generationToken;
        };

        VariationsBootstrapController.prototype.releaseRegistryOwnership = function () {
            if (this.registry[this.registryKey] === this) {
                delete this.registry[this.registryKey];
            }
        };

        VariationsBootstrapController.prototype.finish = function () {
            this.terminal = true;
            this.initializationInProgress = false;
            this.clearRetryTimer();
            this.removeDomReadyListener();
            this.releaseRegistryOwnership();
        };

        VariationsBootstrapController.prototype.supersede = function () {
            if (this.terminal) {
                return;
            }

            this.finish();
        };

        VariationsBootstrapController.prototype.clearOwnedInitializingRoot = function (container, explicitRoot) {
            var rootState = container && container.__magnalisterVariationsReactRootState;

            if (!rootState || rootState.status !== 'initializing' || rootState.owner !== this.rootOwnerToken) {
                return;
            }

            rootState.status = 'unmounting';
            delete container.__magnalisterVariationsReactRootState;

            var root = explicitRoot || rootState.root;
            if (root && typeof root.unmount === 'function') {
                try {
                    root.unmount();
                } catch (unmountError) {
                    // Preserve the original initialization error as the single terminal error.
                }
            }
        };

        VariationsBootstrapController.prototype.showFallback = function (container, generationToken) {
            if (container && this.generationRegistry[this.registryKey] === generationToken) {
                container.innerHTML = '<div class="error-message" style="padding: 20px; border: 1px solid #f5c6cb; background-color: #f8d7da; color: #721c24; border-radius: 4px;">' +
                    '<strong>Error:</strong> Failed to load the variations component. Please refresh the page or contact support if the problem persists.' +
                    '</div>';
            }
        };

        VariationsBootstrapController.prototype.fail = function (message, container, error) {
            if (this.terminal || !this.isCurrentHostGeneration()) {
                this.supersede();
                return;
            }

            var generationToken = this.generationToken;
            this.finish();
            console.error(message, error || 'No additional error details are available.');
            this.showFallback(container, generationToken);
        };

        VariationsBootstrapController.prototype.scheduleRetry = function () {
            var controller = this;

            if (!this.isCurrentHostGeneration()) {
                this.supersede();
                return;
            }

            this.clearRetryTimer();
            this.retryTimerId = setTimeout(function retryVariationsBootstrap() {
                controller.retryTimerId = null;

                if (!controller.isCurrentHostGeneration()) {
                    controller.supersede();
                    return;
                }

                controller.tryInitialize();
            }, VariationsBootstrapController.RETRY_DELAY_MS);
        };

        /**
         * Takes over a container that was not in the DOM when bootstrap ran, together
         * with the validation record the dispatcher created for this generation.
         */
        VariationsBootstrapController.prototype.adoptLateContainer = function (container) {
            this.container = container;

            var dispatcher = window.__magnalisterVariationsSubmitDispatcher;
            var host = dispatcher && dispatcher.hosts && dispatcher.hosts[this.registryKey];
            if (
                host
                && host.active
                && !host.container
                && host.generationToken === this.generationToken
                && host.componentId === this.componentId
            ) {
                host.container = container;
            }
        };

        /**
         * Waits for DOM ready, then retries, while the container is missing.
         * Returns false once the retries are used up.
         */
        VariationsBootstrapController.prototype.waitForContainer = function () {
            var controller = this;

            if (document.readyState === 'loading') {
                if (this.domReadyListener === null) {
                    this.domReadyListener = function onVariationsContainerDomReady() {
                        controller.handleDomReady();
                    };
                    document.addEventListener('DOMContentLoaded', this.domReadyListener);
                }
                return true;
            }

            this.attemptCount++;
            if (this.attemptCount < VariationsBootstrapController.MAX_ATTEMPTS) {
                this.scheduleRetry();
                return true;
            }

            return false;
        };

        VariationsBootstrapController.prototype.tryInitialize = function () {
            if (this.terminal) {
                return;
            }

            if (!this.isCurrentHostGeneration()) {
                this.supersede();
                return;
            }

            var currentContainer = document.getElementById(this.componentId);

            // HTML minifiers (e.g. FroshPlatformHtmlMinify on SW6) hoist the inline
            // bootstrap above its container, so the container may appear only later.
            if (!this.container && currentContainer) {
                this.adoptLateContainer(currentContainer);
            }

            var container = this.container;

            if (!container && this.waitForContainer()) {
                return;
            }

            if (!container) {
                this.fail(
                    displayName + ' cannot start because container "' + this.componentId + '" is missing. Reload the page; if the problem persists, contact support.',
                    null
                );
                return;
            }

            if (currentContainer !== container) {
                this.supersede();
                return;
            }

            var rootGenerationToken = this.generationToken;
            var registryKey = this.registryKey;
            var generationRegistry = this.generationRegistry;
            var existingRootState = container.__magnalisterVariationsReactRootState;
            if (existingRootState && existingRootState.status === 'mounted') {
                if (existingRootState.configSignature !== this.config.configSignature) {
                    var refreshDependency = resolveVariationsDependency(this.config);
                    var refreshReact = window.__magnalisterReact;
                    var refreshDom = window.__magnalisterReactDOM;
                    if (!refreshDependency || !refreshReact || !refreshDom || !existingRootState.root) {
                        this.attemptCount++;
                        if (this.attemptCount < VariationsBootstrapController.MAX_ATTEMPTS) { this.scheduleRetry(); return; }
                        this.fail(displayName + ' could not refresh its mounted component after 50 attempts.', container);
                        return;
                    }
                    var refreshToken = {};
                    var refreshConfig = this.config;
                    var refreshOwner = existingRootState.owner;
                    var refreshController = this;
                    var refreshOperation = {
                        generationToken: rootGenerationToken,
                        validationToken: refreshToken,
                        owner: refreshOwner,
                        config: refreshConfig,
                        element: null,
                        renderStarted: false,
                        rendered: false,
                        failed: false
                    };
                    existingRootState.validationToken = refreshToken;
                    existingRootState.generationToken = rootGenerationToken;
                    existingRootState.refreshOperation = refreshOperation;
                    this.initializationInProgress = true;
                    var refreshDispatcher = window.__magnalisterVariationsSubmitDispatcher;
                    var refreshHost = refreshDispatcher && refreshDispatcher.hosts[this.registryKey];
                    if (refreshHost) {
                        refreshHost.rootState = existingRootState;
                        refreshHost.rootOwner = refreshOwner;
                        refreshHost.validationReady = false;
                        refreshHost.validationErrors = [];
                        window[options.validationErrorsKey] = [];
                    }
                    function ownsRefreshCallback(allowPreparingOperation) {
                        var active = refreshDispatcher && refreshDispatcher.hosts[registryKey];
                        var mountedRoots = window.__magnalisterVariationsMountedRoots;
                        var mountedRoot = mountedRoots && mountedRoots[registryKey];
                        var currentGenerationToken = existingRootState.generationToken;

                        return (allowPreparingOperation || refreshOperation.renderStarted)
                            && !refreshOperation.failed
                            && existingRootState.refreshOperation === refreshOperation
                            && active
                            && active.active
                            && active.generationToken === currentGenerationToken
                            && active.componentId === refreshConfig.componentId
                            && active.container === container
                            && active.rootState === existingRootState
                            && active.rootOwner === refreshOwner
                            && existingRootState.validationToken === refreshToken
                            && generationRegistry[registryKey] === currentGenerationToken
                            && document.getElementById(refreshConfig.componentId) === container
                            && container.__magnalisterVariationsReactRootState === existingRootState
                            && existingRootState.owner === refreshOwner
                            && existingRootState.status === 'mounted'
                            && mountedRoot
                            && mountedRoot.componentId === refreshConfig.componentId
                            && mountedRoot.container === container
                            && mountedRoot.rootState === existingRootState
                            && mountedRoot.owner === refreshOwner
                            && mountedRoot.generationToken === currentGenerationToken;
                    }
                    function ownsRefreshOperation() {
                        return refreshController.isCurrentGenerationToken(rootGenerationToken)
                            && refreshOperation.generationToken === rootGenerationToken
                            && ownsRefreshCallback(true);
                    }
                    function publishRefreshValues(values) {
                        if (ownsRefreshCallback()) {
                            if (refreshConfig.valuesKey) {
                                window[refreshConfig.valuesKey] = values;
                            }
                            document.dispatchEvent(new CustomEvent(options.eventPrefix + '-changed', {detail: {values: values}}));
                        }
                    }
                    function publishRefreshValidation(errors) {
                        var active = refreshDispatcher && refreshDispatcher.hosts[registryKey];
                        if (ownsRefreshCallback()) {
                            active.validationReady = true;
                            active.validationErrors = errors || [];
                            window[options.validationErrorsKey] = active.validationErrors;
                            document.dispatchEvent(new CustomEvent(options.eventPrefix + '-validation', {detail: {errors: active.validationErrors}}));
                        }
                    }
                    window.__magnalisterVariationsMountedRoots = window.__magnalisterVariationsMountedRoots || {};
                    window.__magnalisterVariationsMountedRoots[this.registryKey] = {
                        componentId: this.componentId,
                        container: container,
                        rootState: existingRootState,
                        owner: refreshOwner,
                        generationToken: rootGenerationToken
                    };
                    try {
                        var refreshElement = refreshReact.createElement(refreshDependency.component, Object.assign({}, refreshConfig.props, {
                            apiEndpoint: refreshConfig.apiEndpoint,
                            onValuesChange: publishRefreshValues,
                            onValidationError: publishRefreshValidation
                        }));
                        refreshOperation.element = refreshElement;
                        if (!ownsRefreshOperation()) {
                            return;
                        }
                        refreshOperation.renderStarted = true;
                        existingRootState.root.render(refreshElement);
                        if (!ownsRefreshOperation()) {
                            var newerOperation = existingRootState.refreshOperation;
                            if (
                                newerOperation
                                && newerOperation !== refreshOperation
                                && newerOperation.rendered
                                && newerOperation.element
                                && document.getElementById(refreshConfig.componentId) === container
                                && container.__magnalisterVariationsReactRootState === existingRootState
                                && existingRootState.root
                            ) {
                                existingRootState.root.render(newerOperation.element);
                            }
                            return;
                        }
                        refreshOperation.rendered = true;
                        existingRootState.configSignature = refreshConfig.configSignature;
                    } catch (refreshError) {
                        if (ownsRefreshOperation()) {
                            refreshOperation.failed = true;
                            existingRootState.validationToken = {};
                            if (refreshHost && refreshHost.rootState === existingRootState) {
                                refreshHost.validationReady = false;
                                refreshHost.validationErrors = [];
                                window[options.validationErrorsKey] = [];
                            }
                            this.initializationInProgress = false;
                            console.error(displayName + ' failed to refresh its mounted component; the previous root remains available for retry.', refreshError);
                            this.finish();
                        }
                        return;
                    }
                }
                existingRootState.generationToken = this.generationToken;
                window.__magnalisterVariationsMountedRoots =
                    window.__magnalisterVariationsMountedRoots || {};
                window.__magnalisterVariationsMountedRoots[this.registryKey] = {
                    componentId: this.componentId,
                    container: container,
                    rootState: existingRootState,
                    owner: existingRootState.owner,
                    generationToken: this.generationToken
                };

                var mountedDispatcher = window.__magnalisterVariationsSubmitDispatcher;
                var mountedHost = mountedDispatcher && mountedDispatcher.hosts[this.registryKey];
                if (
                    mountedHost
                    && mountedHost.active
                    && mountedHost.generationToken === this.generationToken
                    && mountedHost.componentId === this.componentId
                    && mountedHost.container === container
                ) {
                    mountedHost.rootState = existingRootState;
                    mountedHost.rootOwner = existingRootState.owner;
                }

                this.finish();
                return;
            }

            if (existingRootState && existingRootState.status === 'initializing') {
                this.attemptCount++;

                if (this.attemptCount < VariationsBootstrapController.MAX_ATTEMPTS) {
                    this.scheduleRetry();
                    return;
                }

                this.fail(
                    displayName + ' could not replace an initializing component after 50 attempts. Reload the page; if the problem persists, contact support.',
                    container
                );
                return;
            }

            this.attemptCount++;
            rootGenerationToken = this.generationToken;

            try {
                var variationsDependency = resolveVariationsDependency(this.config);
                var BundledReact = window.__magnalisterReact;
                var BundledReactDOM = window.__magnalisterReactDOM;
                var dependenciesReady = variationsDependency
                    && BundledReact
                    && typeof BundledReact.createElement === 'function'
                    && BundledReactDOM
                    && typeof BundledReactDOM.createRoot === 'function';

                if (!dependenciesReady) {
                    if (this.attemptCount < VariationsBootstrapController.MAX_ATTEMPTS) {
                        this.scheduleRetry();
                        return;
                    }

                    this.fail(
                        displayName + ' failed to load after 50 attempts. Verify that the variations UMD bundle loaded successfully, then reload the page.',
                        container
                    );
                    return;
                }

                var config = this.config;
                var VariationsComponent = variationsDependency.component;
                var rootState = null;
                var rootOwnerToken = this.rootOwnerToken;
                var validationToken = {};
                registryKey = this.registryKey;
                generationRegistry = this.generationRegistry;
                this.initializationInProgress = true;
                function ownsInitialCallback() {
                    var dispatcher = window.__magnalisterVariationsSubmitDispatcher;
                    var host = dispatcher && dispatcher.hosts[registryKey];
                    var mountedRoots = window.__magnalisterVariationsMountedRoots;
                    var mountedRoot = mountedRoots && mountedRoots[registryKey];
                    var currentGenerationToken = rootState && rootState.generationToken;

                    return host
                        && host.active
                        && currentGenerationToken
                        && generationRegistry[registryKey] === currentGenerationToken
                        && host.generationToken === currentGenerationToken
                        && host.componentId === config.componentId
                        && host.container === container
                        && host.rootState === rootState
                        && host.rootOwner === rootOwnerToken
                        && document.getElementById(config.componentId) === container
                        && rootState
                        && container.__magnalisterVariationsReactRootState === rootState
                        && rootState.owner === rootOwnerToken
                        && (rootState.status === 'mounted' || rootState.status === 'initializing')
                        && rootState.validationToken === validationToken
                        && mountedRoot
                        && mountedRoot.componentId === config.componentId
                        && mountedRoot.container === container
                        && mountedRoot.rootState === rootState
                        && mountedRoot.owner === rootOwnerToken
                        && mountedRoot.generationToken === currentGenerationToken;
                }
                function publishInitialValues(values) {
                    if (ownsInitialCallback()) {
                        if (config.valuesKey) {
                            window[config.valuesKey] = values;
                        }
                        document.dispatchEvent(new CustomEvent(options.eventPrefix + '-changed', { detail: { values: values } }));
                    }
                }
                function publishInitialValidation(errors) {
                    var dispatcher = window.__magnalisterVariationsSubmitDispatcher;
                    var host = dispatcher && dispatcher.hosts[registryKey];

                    if (!ownsInitialCallback()) {
                        return;
                    }

                    errors = errors || [];
                    window[options.validationErrorsKey] = errors;
                    host.validationErrors = errors;
                    host.validationReady = true;
                    document.dispatchEvent(new CustomEvent(options.eventPrefix + '-validation', { detail: { errors: errors } }));
                }
                var enhancedProps = Object.assign({}, config.props, {
                    onValuesChange: publishInitialValues,
                    onValidationError: publishInitialValidation,

                    apiEndpoint: config.apiEndpoint
                });
                var element = BundledReact.createElement(VariationsComponent, enhancedProps);

                if (!this.isCurrentGenerationToken(rootGenerationToken)) {
                    this.initializationInProgress = false;
                    this.supersede();
                    return;
                }

                rootState = {
                    owner: rootOwnerToken,
                    root: null,
                    status: 'initializing',
                    generationToken: rootGenerationToken,
                    configSignature: config.configSignature,
                    validationToken: validationToken
                };
                container.__magnalisterVariationsReactRootState = rootState;
                var root = BundledReactDOM.createRoot(container);

                if (
                    !this.isCurrentGenerationToken(rootGenerationToken)
                    || document.getElementById(this.componentId) !== container
                    || container.__magnalisterVariationsReactRootState !== rootState
                ) {
                    this.clearOwnedInitializingRoot(container, root);
                    this.initializationInProgress = false;
                    this.supersede();
                    return;
                }

                rootState.root = root;
                window.__magnalisterVariationsMountedRoots = window.__magnalisterVariationsMountedRoots || {};
                window.__magnalisterVariationsMountedRoots[this.registryKey] = {
                    componentId: this.componentId,
                    container: container,
                    rootState: rootState,
                    owner: rootOwnerToken,
                    generationToken: rootGenerationToken
                };
                var initializingDispatcher = window.__magnalisterVariationsSubmitDispatcher;
                var initializingHost = initializingDispatcher && initializingDispatcher.hosts[this.registryKey];
                if (initializingHost && initializingHost.active && initializingHost.generationToken === rootGenerationToken && initializingHost.componentId === config.componentId && initializingHost.container === container) {
                    initializingHost.rootState = rootState;
                    initializingHost.rootOwner = rootOwnerToken;
                }
                root.render(element);

                if (
                    !this.isCurrentGenerationToken(rootGenerationToken)
                    || document.getElementById(this.componentId) !== container
                    || container.__magnalisterVariationsReactRootState !== rootState
                ) {
                    this.clearOwnedInitializingRoot(container);
                    this.initializationInProgress = false;
                    this.supersede();
                    return;
                }

                rootState.status = 'mounted';

                window.__magnalisterVariationsMountedRoots =
                    window.__magnalisterVariationsMountedRoots || {};
                window.__magnalisterVariationsMountedRoots[this.registryKey] = {
                    componentId: this.componentId,
                    container: container,
                    rootState: rootState,
                    owner: rootOwnerToken,
                    generationToken: rootGenerationToken
                };

                var activeDispatcher = window.__magnalisterVariationsSubmitDispatcher;
                var activeHost = activeDispatcher && activeDispatcher.hosts[this.registryKey];
                if (
                    activeHost
                    && activeHost.active
                    && activeHost.generationToken === rootGenerationToken
                    && activeHost.componentId === config.componentId
                    && activeHost.container === container
                ) {
                    activeHost.rootState = rootState;
                    activeHost.rootOwner = rootOwnerToken;
                }

                this.initializationInProgress = false;
                this.finish();
            } catch (error) {
                this.clearOwnedInitializingRoot(container);
                this.initializationInProgress = false;

                if (!this.isCurrentGenerationToken(rootGenerationToken)) {
                    this.supersede();
                    return;
                }

                this.fail(
                    displayName + ' failed to initialize. Reload the page; if the problem persists, contact support.',
                    container,
                    error
                );
            }
        };

        VariationsBootstrapController.prototype.handleDomReady = function () {
            this.removeDomReadyListener();
            this.tryInitialize();
        };

        VariationsBootstrapController.prototype.start = function () {
            var controller = this;

            if (this.started || this.terminal) {
                return;
            }

            this.started = true;

            if (document.readyState === 'loading') {
                this.domReadyListener = function onVariationsDomReady() {
                    controller.handleDomReady();
                };
                document.addEventListener('DOMContentLoaded', this.domReadyListener);

                if (!this.isCurrentHostGeneration()) {
                    this.supersede();
                }

                return;
            }

            this.tryInitialize();
        };

        window.__magnalisterVariationsBootstrapControllers =
            window.__magnalisterVariationsBootstrapControllers || {};

        var config = hostConfig;
        var registry = window.__magnalisterVariationsBootstrapControllers;
        var registryKey = hostKey;
        var currentContainer = document.getElementById(config.componentId);
        var bootstrapController = registry[registryKey];

        if (bootstrapController) {
            if (
                bootstrapController.isSameGeneration(config, currentContainer)
                && !bootstrapController.initializationInProgress
            ) {
                bootstrapController.adoptGenerationToken(hostGenerationToken);
                bootstrapController.updateConfig(config);
                bootstrapController.tryInitialize();
                return;
            }

            bootstrapController.supersede();
        }

        if (!ownsHostGeneration()) {
            return;
        }

        bootstrapController = new VariationsBootstrapController(
            config,
            registry,
            registryKey,
            currentContainer,
            hostGenerations,
            hostGenerationToken
        );
        registry[registryKey] = bootstrapController;
        bootstrapController.start();
        })();
    }

    window.MagnalisterVariationsHost = {
        bootstrap: bootstrap,
        registerSubmitGuard: registerSubmitGuard
    };
})(window, document);
