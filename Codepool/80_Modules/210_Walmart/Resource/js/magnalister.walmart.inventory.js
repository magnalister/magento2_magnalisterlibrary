/*
 * Inventory tab: a click on the info icon before a status opens the reasons of
 * that status in a dialog (the hover tooltip disappears as soon as the mouse
 * leaves it, so its text cannot be read in full or copied). Links inside the
 * tooltip keep working.
 */
jqml(document).on('click', '.ml-js-walmart-status-info', function (e) {
    if (jqml(e.target).closest('a').length) {
        return;
    }
    e.preventDefault();
    var oInfo = jqml(this);
    jqml('<div class="ml-walmart-status-info-dialog"></div>')
        .attr('title', oInfo.data('title'))
        .html(oInfo.find('.ml-info-tooltip-text').html())
        .jDialog({width: '600px'});
});
