<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Scheduled task purging old log rows.
 *
 * @package    local_contentprotection
 * @copyright  2026 aziznrrn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


namespace local_contentprotection\task;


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
        $DB->delete_records_select('local_contentprotection_logs', 'timecreated < :cutoff', ['cutoff' => $cutoff]);

        return true;
    }
}
