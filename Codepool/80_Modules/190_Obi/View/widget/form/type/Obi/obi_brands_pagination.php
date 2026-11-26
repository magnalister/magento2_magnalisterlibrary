<!-- HTML -->
        <div class="brand-pagination ml-js-noBlockUi">
            <a href="#" onclick="event.preventDefault(); showPage('1')" id="brand-page-first" class="brand-pagination-link ml-js-noBlockUi"><?php echo MLI18n::gi()->get('Productlist_Pagination_sFirstPage') ?></a>
            <?php $totalPages = ceil(count($aField['values']) / $paginationPerPage);
                $page = 1;
                while ($page <= $totalPages) { ?>
                    <a href="#" onclick="event.preventDefault(); showPage('<?php echo $page; ?>')" id="brand-page<?php echo $page; ?>"  class="brand-pagination-link ml-js-noBlockUi"><?php echo $page; ?></a>
                    <?php $page++;
                }
             ?>
            <a href="#" onclick="event.preventDefault(); showPage(<?php echo ceil(count($aField['values']) / $paginationPerPage); ?>)" id="brand-page-last" class="brand-pagination-link ml-js-noBlockUi"><?php echo MLI18n::gi()->get('Productlist_Pagination_sLastPage') ?></a>
        </div>
<!-- End HTML -->
<!-- Script -->
        <script>
            // Initial pagination state. Guarded against null because this inline script can run
            // before #brand-page1 is in the DOM - either through the recursive-AJAX prepare-form
            // loader, or because an HTML minifier (Frosh HTML Minify on Shopware 6) merges every
            // inline script into one block and moves it above the markup it operates on.
            // jQuery's ready runs after parsing, and immediately when the document is already
            // complete, so it covers both cases. showPage() stays global for the markup onclick.
            function initBrandPagination() {
                var firstPage = document.getElementById('brand-page1');
                var firstLink = document.getElementById('brand-page-first');
                if (!firstPage || !firstLink) {
                    return;
                }
                var show = document.getElementsByClassName('brand-page1');
                for (var k = 0; k < show.length; k++) {
                    show[k].style.display = 'table-row';
                }
                firstPage.setAttribute("disabled", "disabled");
                firstLink.setAttribute("disabled", "disabled");
            }
            jqml(document).ready(initBrandPagination);

            function showPage(id) {
                var totalNumberOfPages = <?php echo ceil(count($aField['values']) / $paginationPerPage); ?>;

                for (var i = 1; i < (totalNumberOfPages + 1); i++) {
                    var hide = document.getElementsByClassName('brand-page'+i);
                    var elFirst = document.getElementById('brand-page-first');
                    var elLast = document.getElementById('brand-page-last');
                    var elPage = document.getElementById('brand-page'+i);
                    if (elFirst) { elFirst.removeAttribute("disabled"); }
                    if (elLast) { elLast.removeAttribute("disabled"); }
                    if (elPage) { elPage.removeAttribute("disabled"); }
                    for (var j = 0; j < hide.length; j++) {
                        hide[j].style.display = 'none';
                    }
                }

                var show = document.getElementsByClassName('brand-page'+id);
                var elCurrent = document.getElementById('brand-page'+id);
                if (elCurrent) { elCurrent.setAttribute("disabled", "disabled"); }
                if (id == 1) {
                    var elFirstPage = document.getElementById('brand-page-first');
                    if (elFirstPage) { elFirstPage.setAttribute("disabled", "disabled"); }
                }
                if (id == totalNumberOfPages) {
                    var elLastPage = document.getElementById('brand-page-last');
                    if (elLastPage) { elLastPage.setAttribute("disabled", "disabled"); }
                }
                for (var k = 0; k < show.length; k++) {
                    show[k].style.display = 'table-row';
                }
            }
        </script>
<!-- End Script -->
<!-- Style -->
        <style>
            .brand-pagination {
                text-align: right;
                background: none repeat scroll 0 0 #F3F3F3;
                border-bottom: 1px solid #AAAAAA;
                border-top: 1px solid #AAAAAA;
                padding: 2px 5px;
                margin-bottom: 4px;
                margin-top: 4px;
            }

            .brand-pagination a {
                background: none;
                border: none;
                outline: none;
                cursor: pointer;
                color: gray; text-decoration: none; font-size: 13.33px; padding: 1px 6px;
            }

            .brand-pagination a[disabled] {
                color: inherit;
                cursor: inherit;
            }
        </style>
<!-- END Style -->
