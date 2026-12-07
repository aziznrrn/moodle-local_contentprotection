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

namespace local_contentprotection\task;

/**
 * Tests for the log purge scheduled task.
 *
 * @package    local_contentprotection
 * @copyright  2026 aziznrrn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

final class purge_logs_test extends \advanced_testcase {
    /**
     * Insert a synthetic log row with the given age.
     *
     * @param int $userid
     * @param int $agesecs
     * @return int Row id
     */
    private function insert_log(int $userid, int $agesecs): int {
        global $DB;

        return $DB->insert_record('local_contentprotection_logs', (object) [
            'userid' => $userid,
            'courseid' => 0,
            'eventtype' => 'copy',
            'detail' => '',
            'ip' => '',
            'useragent' => 'test',
            'timecreated' => time() - $agesecs,
        ]);
    }

    /**
     * Retention 0 keeps everything.
     *
     * @covers \local_contentprotection\task\purge_logs::execute
     */
    public function test_no_purge_when_retention_zero(): void {
        global $DB;

        $this->resetAfterTest(true);

        $user = $this->getDataGenerator()->create_user();
        $oldid = $this->insert_log($user->id, 400 * DAYSECS);
        set_config('logretention', 0, 'local_contentprotection');

        $task = new purge_logs();
        $this->assertTrue($task->execute());
        $this->assertTrue($DB->record_exists('local_contentprotection_logs', ['id' => $oldid]));
    }

    /**
     * Rows older than the retention window are deleted, newer rows kept.
     *
     * @covers \local_contentprotection\task\purge_logs::execute
     */
    public function test_purge_deletes_only_old_rows(): void {
        global $DB;

        $this->resetAfterTest(true);

        $user = $this->getDataGenerator()->create_user();
        $oldid = $this->insert_log($user->id, 40 * DAYSECS);
        $boundaryid = $this->insert_log($user->id, 29 * DAYSECS);
        $freshid = $this->insert_log($user->id, 0);
        set_config('logretention', 30, 'local_contentprotection');

        $task = new purge_logs();
        $this->assertTrue($task->execute());

        $this->assertFalse($DB->record_exists('local_contentprotection_logs', ['id' => $oldid]));
        $this->assertTrue($DB->record_exists('local_contentprotection_logs', ['id' => $boundaryid]));
        $this->assertTrue($DB->record_exists('local_contentprotection_logs', ['id' => $freshid]));
    }

    /**
     * The task exposes a name from the language pack.
     *
     * @covers \local_contentprotection\task\purge_logs::get_name
     */
    public function test_get_name(): void {
        $this->resetAfterTest(true);

        $task = new purge_logs();
        $this->assertNotSame('', $task->get_name());
    }
}
