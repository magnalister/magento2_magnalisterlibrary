<?php if (!class_exists('ML', false))
    throw new Exception();
/* @var $this ML_Listings_Controller_Widget_Listings_InventoryAbstract */
// Fills the shop data cells (td[data-ml-field], see getShopDataLoadingCell()) of the rows (tr.ml-js-inventory-shopdata-row) by ajax, see callAjaxGetShopData()
?>
    <?php if ($this->isShopDataLoadedByAjax() && !empty($this->aData) && $this->hasShopDataLoadingCells()) {
        $aShopDataRequest = $this->getShopDataRequestSettings();
        $aShopDataPost = MLHttp::gi()->getNeededFormFields();
        $aShopDataPost[MLHttp::gi()->parseFormFieldName('method')] = 'GetShopData';
        $aShopDataPost[MLHttp::gi()->parseFormFieldName('ajax')] = 'true';
        $aShopDataPost[MLHttp::gi()->parseFormFieldName('token')] = $this->getShopDataToken();
        ?>
    <style type="text/css">
        /* placeholders of a value of the shop, see SHOPDATA_LOADING and SHOPDATA_LOADING_TITLE */
        .ml-inventory-shopdata-loading,
        .ml-inventory-shopdata-loading-title {
            display: inline-block;
            height: 0.8em;
            border-radius: 3px;
            background: #c8c8c8;
            vertical-align: middle;
            animation: ml-inventory-shopdata-loading 1.6s ease-in-out infinite;
        }
        .ml-inventory-shopdata-loading {
            width: 3.5em;
        }
        /* the hidden text gives the column the share of a title of usual length, shown is one bar in the height of one line */
        .ml-inventory-shopdata-loading-title {
            max-width: 100%;
            overflow: hidden;
            color: transparent;
            -webkit-user-select: none;
            user-select: none;
        }
        /* see freezeColumns() */
        table.ml-inventory-shopdata-fixed {
            table-layout: fixed;
        }
        table.ml-inventory-shopdata-fixed td {
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        @keyframes ml-inventory-shopdata-loading {
            0%, 100% { opacity: 0.35; }
            50% { opacity: 0.8; }
        }
    </style>
    <script type="text/javascript">/*<![CDATA[*/
        jqml(document).ready(function() {
            var url = <?php echo json_encode($this->getCurrentUrl()) ?>,
                post = <?php echo json_encode($aShopDataPost) ?>,
                rowsField = <?php echo json_encode(MLHttp::gi()->parseFormFieldName('rows')) ?>,
                rowsPerRequest = <?php echo (int)$aShopDataRequest['rowsPerRequest'] ?>,
                maxRows = <?php echo (int)$aShopDataRequest['maxRows'] ?>,
                parallelRequests = <?php echo (int)$aShopDataRequest['parallelRequests'] ?>,
                table = jqml('form.ml-js-plist table.datagrid'),
                errorText = <?php echo json_encode(MLI18n::gi()->get('Productlist_Inventory_sShopDataLoadError')) ?>,
                queue = [];

            table.find('tr.ml-js-inventory-shopdata-row').each(function() {
                queue.push(jqml(this).attr('data-ml-row'));
            });

            // A slow shop needs seconds for one product. So a request asks for as many rows as the shop looked up
            // in about one second the last time: a fast shop gets large packets, a slow shop fills the table
            // row by row and a timeout loses only few rows.
            // duration: ms the shop needed for the rows (response.time), not the time of the whole request
            function adaptRowsPerRequest(rowCount, duration, failed) {
                var rows = failed
                    ? Math.floor(rowsPerRequest / 2)
                    : Math.min(Math.round(1000 / (Math.max(duration, 1) / rowCount)), rowsPerRequest * 2);
                rowsPerRequest = Math.max(1, Math.min(maxRows, rows));
            }

            // without shop data it is unknown which rows are foreign, so tell the user
            function showError() {
                if (table.prevAll('.ml-js-inventory-shopdata-error').length === 0) {
                    jqml('<p class="errorBox ml-js-inventory-shopdata-error"></p>').text(errorText).insertBefore(table);
                }
            }

            // With an automatic table layout the columns would get a new width with every packet of shop data.
            // So they keep the share of the table they have now, with the placeholders.
            function freezeColumns() {
                var cells = table.find('tr.ml-js-inventory-shopdata-row').first().children(),
                    tableWidth = table[0] ? table[0].getBoundingClientRect().width : 0,
                    colgroup = jqml('<colgroup></colgroup>');
                if (!tableWidth || cells.length === 0 || cells.filter('[colspan]').length > 0) {
                    return;
                }
                cells.each(function() {
                    jqml('<col />').css('width', (this.getBoundingClientRect().width / tableWidth * 100) + '%').appendTo(colgroup);
                });
                table.prepend(colgroup).addClass('ml-inventory-shopdata-fixed');
            }

            function fillRows(rows, data) {
                jqml.each(rows, function(i, rowNumber) {
                    var tr = table.find('tr.ml-js-inventory-shopdata-row[data-ml-row="' + rowNumber + '"]'),
                        row = (data && data.rows && data.rows[rowNumber]) ? data.rows[rowNumber] : null;
                    tr.find('td[data-ml-field]').each(function() {
                        var td = jqml(this), field = td.attr('data-ml-field');
                        if (row && typeof row.cells[field] !== 'undefined') {
                            td.replaceWith(row.cells[field]);
                        } else {
                            // keep the data of the marketplace
                            td.removeAttr('data-ml-field').find('.ml-inventory-shopdata-loading, .ml-inventory-shopdata-loading-title').replaceWith('\u2014');
                        }
                    });
                    if (!row) {
                        showError();
                    } else if (!row.found) {
                        tr.css('color', '#e31e1c');
                        tr.find('.ml-js-inventory-foreign').show();
                    }
                });
            }

            function next() {
                var rows = queue.splice(0, rowsPerRequest), data = jqml.extend({}, post);
                if (rows.length === 0) {
                    return;
                }
                data[rowsField] = rows;
                jqml.ajax({
                    url: url,
                    type: 'POST',
                    data: data,
                    dataType: 'json',
                    success: function(response) {
                        fillRows(rows, response);
                        if (response && typeof response.time === 'number') {
                            adaptRowsPerRequest(rows.length, response.time, false);
                        }
                    },
                    error: function() {
                        fillRows(rows, null);
                        adaptRowsPerRequest(rows.length, 0, true);
                    },
                    complete: next
                });
            }

            freezeColumns();
            for (var i = 0; i < parallelRequests; i++) {
                next();
            }
        });
        /*]]>*/</script>
    <?php } ?>
