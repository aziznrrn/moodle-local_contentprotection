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
 * Tests for the watermark / CSS / JS payload builder.
 *
 * @package    local_contentprotection
 * @copyright  2026 aziznrrn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

final class payload_test extends \advanced_testcase {
    /**
     * Load the lib.php functions under test.
     */
    public static function setUpBeforeClass(): void {
        require_once(__DIR__ . '/../lib.php');
        parent::setUpBeforeClass();
    }

    /**
     * Set up a protected student on a course page so the payload can be built.
     *
     * @return array [course, user]
     */
    private function setup_protected_page(): array {
        global $PAGE;

        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $user = $generator->create_user();
        $generator->enrol_user($user->id, $course->id, 'student');
        $this->setUser($user);
        $PAGE->set_course($course);
        $PAGE->set_context(\context_course::instance($course->id));

        return [$course, $user];
    }

    /**
     * Watermark lines reflect the configured name/email fields.
     *
     * @covers ::local_contentprotection_build_payload
     */
    public function test_payload_watermark_fields(): void {
        $this->resetAfterTest(true);

        [, $user] = $this->setup_protected_page();

        set_config('watermark', 1, 'local_contentprotection');
        set_config('watermark_showname', 1, 'local_contentprotection');
        set_config('watermark_showemail', 1, 'local_contentprotection');
        set_config('watermark_showip', 0, 'local_contentprotection');
        set_config('watermark_showdatetime', 0, 'local_contentprotection');

        $payload = \local_contentprotection_build_payload();
        $this->assertStringContainsString(fullname($user), $payload);
        $this->assertStringContainsString($user->email, $payload);

        // All fields off: no identity in the payload.
        set_config('watermark_showname', 0, 'local_contentprotection');
        set_config('watermark_showemail', 0, 'local_contentprotection');
        $payload = \local_contentprotection_build_payload();
        $this->assertStringNotContainsString(fullname($user), $payload);
        $this->assertStringNotContainsString($user->email, $payload);

        // Watermark off entirely: same, even with fields on.
        set_config('watermark_showname', 1, 'local_contentprotection');
        set_config('watermark', 0, 'local_contentprotection');
        $payload = \local_contentprotection_build_payload();
        $this->assertStringNotContainsString(fullname($user), $payload);
    }

    /**
     * Feature flags and defaults land in the JS config as expected.
     *
     * @covers ::local_contentprotection_build_payload
     */
    public function test_payload_config_flags(): void {
        $this->resetAfterTest(true);

        [$course] = $this->setup_protected_page();

        set_config('disablerightclick', 1, 'local_contentprotection');
        set_config('disableshortcuts', 'copy,paste', 'local_contentprotection');
        set_config('disableselection', 1, 'local_contentprotection');
        set_config('scope', 'course', 'local_contentprotection');
        set_config('watermark_interval', 7, 'local_contentprotection');
        set_config('devtoolsdetect', 1, 'local_contentprotection');
        set_config('devtools_action', 'blur', 'local_contentprotection');
        set_config('screenshotdetect', 1, 'local_contentprotection');
        set_config('logenabled', 1, 'local_contentprotection');
        set_config('watermark', 0, 'local_contentprotection');

        $payload = \local_contentprotection_build_payload();

        $this->assertStringContainsString('"rightclick":true', $payload);
        $this->assertStringContainsString('"shortcuts":["copy","paste"]', $payload);
        $this->assertStringContainsString('"wmInterval":7', $payload);
        $this->assertStringContainsString('"devtoolsAction":"blur"', $payload);
        $this->assertStringContainsString('"screenshot":true', $payload);
        // Selection selector rendered into the CSS block.
        $this->assertStringContainsString('#region-main, .course-content{-webkit-user-select:none', $payload);
        // Log endpoint and current course id are wired through.
        $this->assertStringContainsString('/local/contentprotection/log_attempt.php', $payload);
        $this->assertStringContainsString('"courseid":' . $course->id, $payload);

        // Defaults when interval/action are unset.
        unset_config('watermark_interval', 'local_contentprotection');
        unset_config('devtools_action', 'local_contentprotection');
        $payload = \local_contentprotection_build_payload();
        $this->assertStringContainsString('"wmInterval":15', $payload);
        $this->assertStringContainsString('"devtoolsAction":"warn"', $payload);
    }

    /**
     * Disabled features stay out of the payload.
     *
     * @covers ::local_contentprotection_build_payload
     */
    public function test_payload_disabled_features(): void {
        $this->resetAfterTest(true);

        $this->setup_protected_page();

        set_config('disablerightclick', 0, 'local_contentprotection');
        set_config('disableshortcuts', '', 'local_contentprotection');
        set_config('disableselection', 0, 'local_contentprotection');
        set_config('watermark', 0, 'local_contentprotection');
        set_config('movingwatermark', 1, 'local_contentprotection');
        set_config('devtoolsdetect', 0, 'local_contentprotection');
        set_config('screenshotdetect', 0, 'local_contentprotection');
        set_config('logenabled', 0, 'local_contentprotection');

        $payload = \local_contentprotection_build_payload();

        $this->assertStringContainsString('"rightclick":false', $payload);
        $this->assertStringContainsString('"shortcuts":[]', $payload);
        $this->assertStringContainsString('"wmLines":[]', $payload);
        $this->assertStringContainsString('"devtools":false', $payload);
        $this->assertStringContainsString('"log":false', $payload);
        // No user-select CSS rule when selection blocking is off.
        $this->assertStringNotContainsString('user-select', $payload);
    }
}
