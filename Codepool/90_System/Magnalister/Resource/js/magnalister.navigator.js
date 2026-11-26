(function ($) {
    $(document).ready(function () {
        const marketplaceDiv = document.querySelector('.ml-wrapper');
        // Without marketplace tabs there is no scrollable strip to manage.
        if (!marketplaceDiv) {
            return;
        }
        const staticTabsDiv = document.querySelector('#ml-static-tabs');
        const tabLine = document.querySelector('.ml-tabLine');
        const icons = marketplaceDiv.querySelectorAll('.ml-icon');
        const tab = marketplaceDiv.querySelector('.ml-tabs-box');

        icons.forEach(icon => {
            icon.addEventListener('click', () => {
                tab.scrollLeft += icon.firstElementChild.classList.contains('ml-arrow-slider-right') ? 150 : -150;
            })
        });

        tab.addEventListener('scroll', (e)=>{
            magnalisterUpdateIcons(e.target.scrollLeft);
        });

        // Wheel scroll with progressive acceleration:
        // Each consecutive wheel event within RAPID_WINDOW_MS in the same direction
        // increases the streak, which scales the per-tick scroll amount.
        // After 2 rapid scrolls, the per-tick distance starts growing until MAX_STEP.
        const BASE_STEP = 50;
        const MAX_STEP = 300;
        const STEP_INCREMENT = 40;
        const RAPID_WINDOW_MS = 220;
        let wheelLastTime = 0;
        let wheelStreak = 0;
        let wheelLastDir = 0;

        tab.addEventListener('wheel', (e)=>{
            e.preventDefault();
            const now = Date.now();
            const dir = e.deltaY < 0 ? -1 : 1;
            const sinceLast = now - wheelLastTime;

            if (sinceLast < RAPID_WINDOW_MS && dir === wheelLastDir) {
                wheelStreak++;
            } else {
                wheelStreak = 0;
            }
            wheelLastTime = now;
            wheelLastDir = dir;

            let step = BASE_STEP;
            if (wheelStreak >= 2) {
                step = Math.min(BASE_STEP + (wheelStreak - 1) * STEP_INCREMENT, MAX_STEP);
            }

            tab.scrollBy({
                left: dir * step,
                behavior: 'auto'
            });
        });

        // ------- Marketplace search / filter -------
        const searchWrap = document.querySelector('.ml-marketplace-search');
        if (searchWrap) {
            const searchInput = searchWrap.querySelector('.ml-marketplace-search-input');
            const searchToggle = searchWrap.querySelector('.ml-marketplace-search-toggle');
            const searchClear = searchWrap.querySelector('.ml-marketplace-search-clear');

            function magnalisterGetTabLabel(li) {
                const a = li.querySelector('a');
                if (!a) return '';
                const parts = [];
                if (a.title) parts.push(a.title);
                const img = a.querySelector('img');
                if (img && img.alt) parts.push(img.alt);
                parts.push(a.textContent || '');
                return parts.join(' ').toLowerCase();
            }

            function magnalisterApplySearch(rawQuery) {
                const query = (rawQuery || '').trim().toLowerCase();
                const liTabs = document.querySelectorAll('.ml-wrapper .ml-tabs-box li');
                liTabs.forEach(li => {
                    if (!query) {
                        li.classList.remove('ml-filtered-out');
                        return;
                    }
                    const label = magnalisterGetTabLabel(li);
                    if (label.indexOf(query) !== -1) {
                        li.classList.remove('ml-filtered-out');
                    } else {
                        li.classList.add('ml-filtered-out');
                    }
                });

                // Reset horizontal scroll so filtered matches are visible.
                if (query) {
                    tab.scrollLeft = 0;
                }
                magnalisterUpdateIcons(tab.scrollLeft);
                searchWrap.classList.toggle('ml-has-query', !!query);
            }

            function magnalisterOpenSearch() {
                searchWrap.classList.add('ml-search-open');
                searchInput.focus();
            }

            function magnalisterCloseSearch() {
                searchInput.value = '';
                magnalisterApplySearch('');
                searchWrap.classList.remove('ml-search-open');
            }

            searchToggle.addEventListener('click', () => {
                if (searchWrap.classList.contains('ml-search-open')) {
                    magnalisterCloseSearch();
                } else {
                    magnalisterOpenSearch();
                }
            });

            searchClear.addEventListener('click', () => {
                magnalisterCloseSearch();
            });

            searchInput.addEventListener('input', (e) => {
                magnalisterApplySearch(e.target.value);
            });

            searchInput.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    magnalisterCloseSearch();
                }
            });

            searchInput.addEventListener('blur', () => {
                if (!searchInput.value.trim()) {
                    searchWrap.classList.remove('ml-search-open');
                }
            });
        }

        function magnalisterScrollSelectedTabToView() {
            const selected = marketplaceDiv.querySelector('li.selected');

            if (selected !== null) {
                // Move the tab strip only. Element.scrollIntoView() scrolls every scrollable
                // ancestor as well - the page and, inside an iframe, the shop admin around
                // it - which pushed the page out of view vertically.
                const boxRect = tab.getBoundingClientRect();
                const selectedRect = selected.getBoundingClientRect();
                tab.scrollTo({
                    left: tab.scrollLeft + (selectedRect.left + selectedRect.width / 2) - (boxRect.left + boxRect.width / 2),
                    behavior: 'instant'
                });
            }
            magnalisterUpdateIcons(tab.scrollLeft);
        }

        function magnalisterCheckSelectedElementInContainer(movementType) {
            const container = document.querySelector('.ml-wrapper');
            const selectedElement = document.querySelector('.ml-wrapper li.selected a');

            compensateScroll = 0;
            if (movementType === 'scrollLeft') {
                compensateScroll = 150;
            } else if (movementType === 'scrollRight') {
                compensateScroll = -150;
            }

            if (selectedElement) {
                let scrollVal = Math.round(tab.scrollLeft);
                const selectedElementRect = selectedElement.getBoundingClientRect();
                const containerRect = container.getBoundingClientRect();
                let isFirstArrow = 38;
                if (icons[0].classList.contains('ml-hide')) {
                    isFirstArrow = 0;
                }
                let isLastArrow = 0;
                if (!icons[1].classList.contains('ml-hide')) {
                    isLastArrow = 40;
                }
                const insideContainerHorizontally = (selectedElementRect.left >= containerRect.left + isFirstArrow) && (selectedElementRect.right <= containerRect.right - isLastArrow);
                if (insideContainerHorizontally) {
                    selectedElement.style.top = '-9px';
                    selectedElement.style.paddingBottom = '19px';
                } else if (scrollVal > 0 || (scrollVal === 0)) {

                    selectedElement.style.top = '0px';
                    selectedElement.style.paddingBottom = '10px';
                }
            }
        }

        // The search only earns its place when tabs are actually hidden — the same
        // situation that shows the left/right scroll arrows.
        //
        // The test deliberately measures the space available with NO search widget at
        // all. Measuring the space that is left over *after* reserving room for the
        // widget would be circular: hiding it frees 48px, which can make the tabs fit,
        // which hides it again. Comparing against the widget-less width makes the
        // decision monotone, so it settles on the first pass.
        function magnalisterUpdateSearchAvailability() {
            // While the search is open, tabs are filtered and their measured total is
            // meaningless — and yanking the widget away mid-typing would be hostile.
            if (!searchWrap || searchWrap.classList.contains('ml-search-open')) {
                return;
            }
            const spaceWithoutSearch = tabLine.clientWidth - staticTabsDiv.offsetWidth - 3;
            const needed = magnalisterGetAllTabsWidth() > spaceWithoutSearch;

            if (needed === searchWrap.classList.contains('ml-search-available')) {
                return;
            }
            searchWrap.classList.toggle('ml-search-available', needed);
            tabLine.classList.toggle('ml-tabs-overflow', needed);
            if (!needed && typeof magnalisterCloseSearch === 'function') {
                // All tabs are visible again — drop any active filter with the widget.
                magnalisterCloseSearch();
            }
        }

        function magnalisterGetAllTabsWidth() {
            let liWidthAllTabs = 0;
            const liTabs = document.querySelectorAll('.ml-wrapper .ml-tabs-box li');
            for (let i = 0; i < liTabs.length; i++) {
                liWidthAllTabs += liTabs[i].offsetWidth + 3;
            }
            return liWidthAllTabs;
        }

        function magnalisterUpdateIcons(scrolled_width) {
            icons[0].classList.toggle('ml-hide', scrolled_width <= 1);
            icons[1].classList.toggle('ml-hide', (tab.scrollWidth - tab.clientWidth) - scrolled_width <= 1);
            magnalisterCheckSelectedElementInContainer();
        }

        // The width of the tab strip is plain CSS flexbox (see .ml-wrapper in
        // magnalister.css), so it always fits the line. Only the search, the arrows
        // and the position of the selected tab have to follow size changes.
        function magnalisterUpdateLayout() {
            magnalisterUpdateSearchAvailability();
            magnalisterScrollSelectedTabToView();
        }

        // A ResizeObserver also catches width changes without a window resize, e.g. a
        // vertical scrollbar appearing once the content has loaded.
        if (typeof ResizeObserver === 'function') {
            new ResizeObserver(magnalisterUpdateLayout).observe(tabLine);
        } else {
            window.addEventListener('resize', magnalisterUpdateLayout);
        }

        // In jQuery 3.x, $(document).ready() may fire after window 'load' event,
        // so the load handler would never be called. Run immediately if already loaded.
        // Tab widths are only final once the marketplace logos have loaded.
        if (document.readyState === 'complete') {
            magnalisterUpdateLayout();
        } else {
            window.addEventListener('load', magnalisterUpdateLayout);
        }
    })
})(jqml);


