<?php
// @package local_contentprotection
// @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later.

namespace local_contentprotection\hook;

defined('MOODLE_INTERNAL') || die();

/**
 * Hook listener that injects the content-protection payload into the page <head>.
 */
class output {

    /**
     * Add the protection payload to the page head when the request should be protected.
     *
     * @param \core\hook\output\before_standard_head_html_generation $hook
     */
    public static function before_standard_head_html_generation(
        \core\hook\output\before_standard_head_html_generation $hook
    ): void {
        global $CFG;
        require_once($CFG->dirroot . '/local/contentprotection/lib.php');

        $html = \local_contentprotection_render_head();
        if ($html !== '') {
            $hook->add_html($html);
        }
    }
}
