<?php
// @package local_contentprotection
// @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later.

defined('MOODLE_INTERNAL') || die();

/**
 * Plugin upgrade steps.
 *
 * Fresh standalone line: v1.0.0 is the first released version, no legacy steps.
 *
 * @param int $oldversion Version the plugin is upgrading from.
 * @return bool
 */
function xmldb_local_contentprotection_upgrade($oldversion) {
    return true;
}
