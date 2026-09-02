<?php
// @package local_contentprotection
// @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later.

namespace local_contentprotection\task;

defined('MOODLE_INTERNAL') || die();

/**
 * Daily purge of violation logs older than the configured retention window.
 */
class purge_logs extends \core\task\scheduled_task {

    /**
     * Task name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_purge', 'local_contentprotection');
    }

    /**
     * Delete logs older than logretention days (0 = keep forever).
     *
     * @return bool
     */
    public function execute() {
        global $DB;

        $days = (int) get_config('local_contentprotection', 'logretention');
        if ($days <= 0) {
            return true;
        }
        $cutoff = time() - ($days * DAYSECS);
        $DB->delete_records_select('contentprotection_logs', 'timecreated < :cutoff', ['cutoff' => $cutoff]);

        return true;
    }
}
