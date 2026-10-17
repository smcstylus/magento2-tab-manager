<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Tab Assets Block
 * ============================================================
 *
 * Outputs the custom CSS / JS configured on the managed tabs of
 * the current page, as one <style> and one <script> block.
 *
 * The CSS/JS are per tab but global across store views (they are
 * layout, not copy), so they are collected from every tab shown
 * on the page and concatenated once.
 *
 * Content is authored by an administrator and printed verbatim —
 * that is the point of the feature — so it is NOT escaped. The
 * only hardening applied is stripping a closing tag that would
 * break out of the surrounding element.
 *
 * @package   SMCstylus_TabManager
 * @category  Block
 * @version   1.1.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Block;

use Magento\Framework\View\Element\AbstractBlock;

class Assets extends AbstractBlock
{
    /**
     * === SECTION: Render
     *
     * @return string
     */
    protected function _toHtml()
    {
        $css = $this->sanitize((string)$this->getData('tab_css'), 'style');
        $js = $this->sanitize((string)$this->getData('tab_js'), 'script');

        $html = '';
        if ($css !== '') {
            $html .= '<style id="smctm-tab-css">' . $css . '</style>';
        }
        if ($js !== '') {
            $html .= '<script id="smctm-tab-js">' . $js . '</script>';
        }
        return $html;
    }

    /**
     * Prevent the authored snippet from closing its own wrapper tag.
     */
    private function sanitize(string $content, string $tag): string
    {
        $content = trim($content);
        if ($content === '') {
            return '';
        }
        return (string)preg_replace('#</\s*' . $tag . '#i', '<\\/' . $tag, $content);
    }
}
