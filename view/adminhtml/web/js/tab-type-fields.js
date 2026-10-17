/**
 * ============================================================
 *  SMCstylus_TabManager – Tab Edit Type-Driven Fields
 * ============================================================
 *
 * Show only the fields the selected tab type actually uses:
 * Text needs the content editors, CMS Block needs the block
 * picker, Theme tab needs the theme picker. Titles stay visible
 * for every type, since any tab can be renamed per store.
 *
 * Split out of the old js/tab-form.js: this part is specific to
 * the Tab entity's `type` field and its theme_child/cms_block
 * companions, unlike the generic widgets now shared from
 * SMCstylus_MainCore/js/form-widgets.
 *
 * @package   SMCstylus_TabManager
 * @category  JavaScript
 * @version   1.0.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */
define(['jquery'], function ($) {
    'use strict';

    /**
     * Show only the fields the selected tab type uses.
     *
     * Hiding the row (.admin__field) rather than the input keeps the
     * label with it, and a hidden input is still submitted — so a tab
     * switched from CMS Block to Text keeps its old block reference
     * until saved, exactly like the previous value in any Magento form.
     */
    function wireTypeVisibility() {
        var $type = $('#type');

        if (!$type.length) {
            return;
        }

        function rowOf(selector) {
            return $(selector).closest('.admin__field');
        }

        function apply() {
            var type = $type.val(),
                needsTheme = (type === 'theme'),
                needsBlock = (type === 'cms_block'),
                needsContent = (type === 'text');

            rowOf('#theme_child').toggle(needsTheme);
            rowOf('#cms_block').toggle(needsBlock);

            // Content editors + their inserter bars only matter for Text.
            $('textarea[id^="store_content_"]').each(function () {
                $(this).closest('.admin__field').toggle(needsContent);
                $(this).closest('.admin__field').prev('.smc-inserter').toggle(needsContent);
            });
        }

        $type.on('change', apply);
        apply();
    }

    return function () {
        $(wireTypeVisibility);
    };
});
