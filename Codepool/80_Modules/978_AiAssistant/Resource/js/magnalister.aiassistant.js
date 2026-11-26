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
/*
 * Page "AI-Assistent": example questions in the chat preview, client tabs, copy button.
 * Without JS the page shows the first example finished and the first client guide.
 */
(function () {
    'use strict';

    var STEP_DELAY = 650;
    // how long a finished answer stays before the next example starts
    var HOLD_DELAY = 4000;

    function init() {
        var oPage = document.querySelector('[data-ml-ai]');
        if (!oPage) {
            return;
        }
        var blReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var blAutoplay = !blReducedMotion;
        var aTimers = [];
        var aChips = oPage.querySelectorAll('[data-ml-ai-show]');

        // chat preview: the steps get their tick one after another, then the answer appears
        function play(oBody, fnDone) {
            var aSteps = oBody.querySelectorAll('.ml-ai-chat-steps li');
            var oStatus = oBody.querySelector('.ml-ai-chat-status');
            var oAnswer = oBody.querySelector('.ml-ai-chat-answer');
            aTimers.forEach(clearTimeout);
            aTimers = [];
            if (blReducedMotion) {
                return;
            }
            oStatus.textContent = oStatus.getAttribute('data-working');
            oAnswer.classList.remove('is-shown');
            Array.prototype.forEach.call(aSteps, function (oStep, i) {
                oStep.classList.remove('is-done');
                aTimers.push(setTimeout(function () {
                    oStep.classList.add('is-done');
                }, STEP_DELAY * (i + 1)));
            });
            aTimers.push(setTimeout(function () {
                oStatus.textContent = oStatus.getAttribute('data-done');
                oAnswer.classList.add('is-shown');
                fnDone();
            }, STEP_DELAY * (aSteps.length + 1)));
        }

        // shows one example; while autoplay runs, the examples follow one another and the active chip shows the waiting time
        function show(iIndex) {
            var oChip = aChips[iIndex];
            var sKey = oChip.getAttribute('data-ml-ai-show');
            Array.prototype.forEach.call(aChips, function (oOther) {
                var blActive = oOther === oChip;
                oOther.classList.toggle('is-active', blActive);
                oOther.classList.remove('is-waiting');
                oOther.setAttribute('aria-pressed', blActive ? 'true' : 'false');
            });
            Array.prototype.forEach.call(oPage.querySelectorAll('[data-ml-ai-example]'), function (oBody) {
                var blShow = oBody.getAttribute('data-ml-ai-example') === sKey;
                oBody.hidden = !blShow;
                if (blShow) {
                    play(oBody, function () {
                        if (!blAutoplay) {
                            return;
                        }
                        oChip.style.setProperty('--ml-ai-hold', HOLD_DELAY + 'ms');
                        oChip.classList.add('is-waiting');
                        aTimers.push(setTimeout(function () {
                            show((iIndex + 1) % aChips.length);
                        }, HOLD_DELAY));
                    });
                }
            });
        }

        Array.prototype.forEach.call(aChips, function (oChip, i) {
            oChip.addEventListener('click', function () {
                // the user picked an example: stop the autoplay
                blAutoplay = false;
                show(i);
            });
        });
        if (aChips.length) {
            show(0);
        }

        // client tabs; the connection step follows the chosen client
        var aTabs = oPage.querySelectorAll('[data-ml-ai-tab]');
        function selectTab(oTab) {
            Array.prototype.forEach.call(aTabs, function (oOther) {
                var blActive = oOther === oTab;
                oOther.classList.toggle('is-active', blActive);
                oOther.setAttribute('aria-selected', blActive ? 'true' : 'false');
                oOther.tabIndex = blActive ? 0 : -1;
                document.getElementById(oOther.getAttribute('aria-controls')).hidden = !blActive;
            });
        }
        Array.prototype.forEach.call(aTabs, function (oTab, i) {
            oTab.tabIndex = i === 0 ? 0 : -1;
            oTab.addEventListener('click', function () {
                selectTab(oTab);
            });
            oTab.addEventListener('keydown', function (oEvent) {
                var iMove = oEvent.key === 'ArrowRight' ? 1 : (oEvent.key === 'ArrowLeft' ? -1 : 0);
                if (iMove) {
                    var oNext = aTabs[(i + iMove + aTabs.length) % aTabs.length];
                    selectTab(oNext);
                    oNext.focus();
                    oEvent.preventDefault();
                }
            });
        });

        // copy the server address
        Array.prototype.forEach.call(oPage.querySelectorAll('[data-ml-ai-copy]'), function (oButton) {
            var sLabel = oButton.textContent;
            oButton.addEventListener('click', function () {
                var sText = oButton.getAttribute('data-ml-ai-copy');
                var fnDone = function () {
                    oButton.textContent = oButton.getAttribute('data-copied');
                    oButton.classList.add('is-copied');
                    setTimeout(function () {
                        oButton.textContent = sLabel;
                        oButton.classList.remove('is-copied');
                    }, 1600);
                };
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(sText).then(fnDone, function () {
                        copyFallback(sText) && fnDone();
                    });
                } else if (copyFallback(sText)) {
                    fnDone();
                }
            });
        });

        // "Jetzt einrichten" scrolls to the setup (a button, because loading-timer.js blocks the page on link clicks)
        Array.prototype.forEach.call(oPage.querySelectorAll('[data-ml-ai-scroll]'), function (oButton) {
            oButton.addEventListener('click', function () {
                var oTarget = document.getElementById(oButton.getAttribute('data-ml-ai-scroll'));
                if (oTarget) {
                    oTarget.scrollIntoView({behavior: blReducedMotion ? 'auto' : 'smooth', block: 'start'});
                }
            });
        });
    }

    function copyFallback(sText) {
        var oArea = document.createElement('textarea');
        oArea.value = sText;
        oArea.setAttribute('readonly', '');
        oArea.style.position = 'fixed';
        oArea.style.opacity = '0';
        document.body.appendChild(oArea);
        oArea.select();
        var blOk = false;
        try {
            blOk = document.execCommand('copy');
        } catch (oEx) {
        }
        document.body.removeChild(oArea);
        return blOk;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
