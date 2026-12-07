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

namespace local_contentprotection;

/**
 * Tests for the server side of the log_attempt.php endpoint.
 *
 * The endpoint itself only wires require_login/require_sesskey/params around
 * local_contentprotection_record_attempt(); those core guards are exercised by
 * core tests, the gating/throttle/insert logic lives in the tested function.
 *
 * @package    local_contentprotection
 * @copyright  2026 aziznrrn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

final class log_attempt_test extends \advanced_testcase {
    /**
     * Load the lib.php functions under test.
     */
    public static function setUpBeforeClass(): void {
        require_once(__DIR__ . '/../lib.php');
        parent::setUpBeforeClass();
    }

    /**
     * Set up a logged-in user on a course page with logging enabled.
     *
     * @return array [course, user]
     */
    private function setup_logging_page(): array {
        global $PAGE;

        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $user = $generator->create_user();
        $generator->enrol_user($user->id, $course->id, 'student');
        $this->setUser($user);
        $PAGE->set_course($course);
        $PAGE->set_context(\context_course::instance($course->id));
        set_config('enable', 1, 'local_contentprotection');
        set_config('logenabled', 1, 'local_contentprotection');

        return [$course, $user];
    }

    /**
     * Nothing is logged while the plugin or logging is disabled.
     *
     * @covers ::local_contentprotection_record_attempt
     */
    public function test_disabled_writes_nothing(): void {
        global $DB;

        $this->resetAfterTest(true);

        [, $user] = $this->setup_logging_page();

        set_config('logenabled', 0, 'local_contentprotection');
        $this->assertFalse(\local_contentprotection_record_attempt('copy'));

        set_config('logenabled', 1, 'local_contentprotection');
        set_config('enable', 0, 'local_contentprotection');
        $this->assertFalse(\local_contentprotection_record_attempt('copy'));

        $this->assertFalse($DB->record_exists('local_contentprotection_logs', ['userid' => $user->id]));
    }

    /**
     * A valid attempt writes one row with the expected fields.
     *
     * @covers ::local_contentprotection_record_attempt
     */
    public function test_inserts_row_with_fields(): void {
        global $DB;

        $this->resetAfterTest(true);

        [$course, $user] = $this->setup_logging_page();
        $_SERVER['REMOTE_ADDR'] = '203.0.113.5';
        $_SERVER['HTTP_USER_AGENT'] = 'TestAgent/1.0';
        \core_useragent::instance(true); // Singleton cached the CLI (false) agent at bootstrap.

        $this->assertTrue(\local_contentprotection_record_attempt('f12', 'devtools'));
        $row = $DB->get_record('local_contentprotection_logs', ['userid' => $user->id], '*', MUST_EXIST);

        $this->assertSame('f12', $row->eventtype);
        $this->assertSame('devtools', $row->detail);
        $this->assertEquals($course->id, $row->courseid);
        $this->assertEquals($user->id, $row->userid);
        $this->assertSame('203.0.113.5', $row->ip);
        $this->assertSame('TestAgent/1.0', $row->useragent);
        $this->assertGreaterThanOrEqual(time() - 5, $row->timecreated);
    }

    /**
     * The same user+eventtype is throttled for 10s, others are not.
     *
     * @covers ::local_contentprotection_record_attempt
     */
    public function test_throttle_per_user_and_eventtype(): void {
        global $DB;

        $this->resetAfterTest(true);

        [, $user] = $this->setup_logging_page();

        $this->assertTrue(\local_contentprotection_record_attempt('copy'));
        // Immediate repeat of the same type: suppressed.
        $this->assertFalse(\local_contentprotection_record_attempt('copy'));
        // Different type: logged.
        $this->assertTrue(\local_contentprotection_record_attempt('paste'));
        $this->assertEquals(2, $DB->count_records('local_contentprotection_logs', ['userid' => $user->id]));

        // Once the window passes, the same type is logged again.
        $DB->set_field(
            'local_contentprotection_logs',
            'timecreated',
            time() - 11,
            ['userid' => $user->id, 'eventtype' => 'copy']
        );
        $this->assertTrue(\local_contentprotection_record_attempt('copy'));
        $this->assertEquals(3, $DB->count_records('local_contentprotection_logs', ['userid' => $user->id]));
    }

    /**
     * Throttles are per user.
     *
     * @covers ::local_contentprotection_record_attempt
     */
    public function test_throttle_is_per_user(): void {
        global $DB;

        $this->resetAfterTest(true);

        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $one = $generator->create_user();
        $two = $generator->create_user();
        $generator->enrol_user($one->id, $course->id, 'student');
        $generator->enrol_user($two->id, $course->id, 'student');
        set_config('enable', 1, 'local_contentprotection');
        set_config('logenabled', 1, 'local_contentprotection');

        $this->setUser($one);
        $this->assertTrue(\local_contentprotection_record_attempt('copy'));

        $this->setUser($two);
        $this->assertTrue(\local_contentprotection_record_attempt('copy'));
    }
}
