<?php
// @package local_contentprotection
// @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later.

namespace local_contentprotection\privacy;

defined('MOODLE_INTERNAL') || die();

/**
 * ponytail: these are security/audit logs of content-protection violations. Treated as
 * legitimate-interest system logs, not personal data subject to export/erasure. If a data
 * subject requests erasure, delete rows from mdl_contentprotection_logs manually.
 */
class provider implements \core_privacy\local\metadata\null_provider {

    /**
     * Why no export/erasure.
     *
     * @return string
     */
    public static function get_reason(): string {
        return get_string('privacy:reason', 'local_contentprotection');
    }
}
