/**
 * ============================================================
 *  SMCstylus_TabManager – Grid Drag & Drop Ordering
 * ============================================================
 *
 * Makes the tab grid rows draggable, so the order tabs appear in
 * on the product page can be set by dragging instead of typing
 * sort numbers. On drop the new order is posted and persisted,
 * and the Sort Order column is refreshed in place.
 *
 * Dragging is only enabled while the grid is displayed in stored
 * order (Sort Order ascending). In any other sort the visible
 * order is not the saved one, so dragging would write something
 * the user never actually sees — a notice is shown instead.
 *
 * @package   SMCstylus_TabManager
 * @category  JavaScript
 * @version   1.2.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */
define(['jquery', 'jquery/ui'], function ($) {
    'use strict';

    /**
     * Read the tab id carried in the row class (smctm-id-N).
     */
    function rowId(el) {
        var match = /smctm-id-(\d+)/.exec(el.className || '');
        return match ? parseInt(match[1], 10) : null;
    }

    /**
     * The grid is in stored order when the Sort Order header is the
     * ascending-sorted one. Magento marks it with _ascend / _descend.
     */
    function inStoredOrder($table) {
        var $sorted = $table.find('th._ascend, th._descend');

        if (!$sorted.length) {
            return true; // no explicit sort applied → default (sort_order asc)
        }
        return $sorted.hasClass('_ascend') && /sort_order/.test($sorted.attr('data-sort') || $sorted.text());
    }

    return function (config) {
        $(function () {
            var $table = $('#smcstylusTabManagerGrid_table'),
                $body = $table.find('tbody').first();

            if (!$table.length || !$body.find('tr.smctm-row').length) {
                return;
            }

            if (!inStoredOrder($table)) {
                $('.smctm-drag-handle').attr('title', config.disabledNotice).addClass('smctm-handle-off');
                return;
            }

            $body.sortable({
                axis: 'y',
                handle: '.smctm-drag-handle',
                placeholder: 'smctm-drop-placeholder',
                helper: function (event, ui) {
                    // Freeze cell widths so the dragged row keeps its shape.
                    ui.children().each(function () {
                        $(this).width($(this).width());
                    });
                    return ui;
                },
                update: function () {
                    var ids = $body.find('tr.smctm-row').map(function () {
                        return rowId(this);
                    }).get().filter(function (id) {
                        return id !== null;
                    });

                    if (!ids.length) {
                        return;
                    }

                    $table.addClass('smctm-saving');

                    $.post(config.saveUrl, {
                        form_key: window.FORM_KEY,
                        tab_ids: ids
                    }).done(function (response) {
                        $table.removeClass('smctm-saving');

                        if (!response || !response.success) {
                            window.location.reload();
                            return;
                        }
                        $body.find('tr.smctm-row .smctm-sort-value').each(function (index) {
                            $(this).text(response.order[index]);
                        });
                    }).fail(function () {
                        $table.removeClass('smctm-saving');
                        window.location.reload();
                    });
                }
            });
        });
    };
});
