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
 * Tests for the protection decision matrix: should_protect + user_protected.
 *
 * @package    local_contentprotection
 * @copyright  2026 aziznrrn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

final class protection_test extends \advanced_testcase {
    /**
     * Load the lib.php functions under test.
     */
    public static function setUpBeforeClass(): void {
        require_once(__DIR__ . '/../lib.php');
        parent::setUpBeforeClass();
    }

    /**
     * Point the global $PAGE at a real course page.
     *
     * @param \stdClass $course
     */
    private function set_course_page(\stdClass $course): void {
        global $PAGE;

        $PAGE->set_course($course);
        $PAGE->set_context(\context_course::instance($course->id));
    }

    /**
     * Site pages (system context) are never protected, whatever the mode.
     *
     * @covers ::local_contentprotection_should_protect
     */
    public function test_should_protect_site_pages(): void {
        global $PAGE;

        $this->resetAfterTest(true);

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $this->setUser($student);

        foreach (['all', 'courses', 'categories', 'scorm'] as $mode) {
            set_config('applymode', $mode, 'local_contentprotection');
            // Admin / dashboard-style page: system context, no course.
            $PAGE->set_context(\context_system::instance());
            $this->assertFalse(\local_contentprotection_should_protect(), "mode=$mode system context");
        }

        // Profile-style page: a user context is not a course page either.
        $PAGE->set_context(\context_user::instance($student->id));
        $this->assertFalse(\local_contentprotection_should_protect(), 'user context');
    }

    /**
     * The front page is a course context but never protected.
     *
     * @covers ::local_contentprotection_should_protect
     */
    public function test_should_protect_frontpage(): void {
        global $PAGE;

        $this->resetAfterTest(true);

        $student = $this->getDataGenerator()->create_user();
        $this->setUser($student);
        set_config('applymode', 'all', 'local_contentprotection');

        $PAGE->set_course(get_course(SITEID));
        $PAGE->set_context(\context_course::instance(SITEID));

        $this->assertFalse(\local_contentprotection_should_protect());
    }

    /**
     * Mode "all" protects any real course page for protected users.
     *
     * @covers ::local_contentprotection_should_protect
     */
    public function test_should_protect_mode_all(): void {
        $this->resetAfterTest(true);

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $this->setUser($student);

        // Explicit mode and the unset-default both mean "all".
        set_config('applymode', 'all', 'local_contentprotection');
        $this->set_course_page($course);
        $this->assertTrue(\local_contentprotection_should_protect());

        unset_config('applymode', 'local_contentprotection');
        $this->set_course_page($course);
        $this->assertTrue(\local_contentprotection_should_protect());
    }

    /**
     * Mode "courses" protects only the selected course ids.
     *
     * @covers ::local_contentprotection_should_protect
     */
    public function test_should_protect_mode_courses(): void {
        $this->resetAfterTest(true);

        $generator = $this->getDataGenerator();
        $inlist = $generator->create_course();
        $notinlist = $generator->create_course();
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $inlist->id, 'student');
        $generator->enrol_user($student->id, $notinlist->id, 'student');
        $this->setUser($student);
        set_config('applymode', 'courses', 'local_contentprotection');
        set_config('courses', '99999,' . $inlist->id, 'local_contentprotection');

        $this->set_course_page($inlist);
        $this->assertTrue(\local_contentprotection_should_protect());

        $this->set_course_page($notinlist);
        $this->assertFalse(\local_contentprotection_should_protect());
    }

    /**
     * Mode "categories" protects courses in the selected categories (incl. ancestors).
     *
     * @covers ::local_contentprotection_should_protect
     */
    public function test_should_protect_mode_categories(): void {
        $this->resetAfterTest(true);

        $generator = $this->getDataGenerator();
        $cat = $generator->create_category();
        $incat = $generator->create_course(['category' => $cat->id]);
        $elsewhere = $generator->create_course();
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $incat->id, 'student');
        $generator->enrol_user($student->id, $elsewhere->id, 'student');
        $this->setUser($student);
        set_config('applymode', 'categories', 'local_contentprotection');
        set_config('categories', (string) $cat->id, 'local_contentprotection');

        $this->set_course_page($incat);
        $this->assertTrue(\local_contentprotection_should_protect());

        $this->set_course_page($elsewhere);
        $this->assertFalse(\local_contentprotection_should_protect());
    }

    /**
     * Mode "scorm" protects SCORM activity pages only, nothing else.
     *
     * @covers ::local_contentprotection_should_protect
     */
    public function test_should_protect_mode_scorm(): void {
        global $PAGE;

        $this->resetAfterTest(true);

        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');
        $this->setUser($student);
        $scorm = $generator->create_module('scorm', ['course' => $course->id]);
        set_config('applymode', 'scorm', 'local_contentprotection');

        $scormcm = get_coursemodule_from_instance('scorm', $scorm->id);
        $PAGE->set_cm($scormcm, $course);
        $this->assertTrue(\local_contentprotection_should_protect());
    }

    /**
     * Mode "scorm" leaves non-SCORM activities and plain course pages alone.
     *
     * @covers ::local_contentprotection_should_protect
     */
    public function test_should_protect_mode_scorm_negative(): void {
        global $PAGE;

        $this->resetAfterTest(true);

        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');
        $this->setUser($student);
        $page = $generator->create_module('page', ['course' => $course->id]);
        set_config('applymode', 'scorm', 'local_contentprotection');

        $pagecm = get_coursemodule_from_instance('page', $page->id);
        $PAGE->set_cm($pagecm, $course);
        $this->assertFalse(\local_contentprotection_should_protect());

        // Plain course page (no cm) is not protected in scorm mode either.
        $PAGE = new \moodle_page();
        $this->set_course_page($course);
        $this->assertFalse(\local_contentprotection_should_protect());
    }

    /**
     * Unconfigured roles fall back to "protect everyone who cannot edit".
     *
     * @covers ::local_contentprotection_user_protected
     */
    public function test_user_protected_fallback(): void {
        $this->resetAfterTest(true);

        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_user();
        $teacher = $generator->create_user();
        $manager = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');
        $generator->enrol_user($teacher->id, $course->id, 'editingteacher');
        global $DB;
        $managerrole = $DB->get_field('role', 'id', ['shortname' => 'manager']);
        role_assign($managerrole, $manager->id, \context_system::instance()->id);

        unset_config('protectedroles', 'local_contentprotection');

        $this->setUser($student);
        $this->set_course_page($course);
        $this->assertTrue(\local_contentprotection_user_protected());

        $this->setUser($teacher);
        $this->set_course_page($course);
        $this->assertFalse(\local_contentprotection_user_protected());

        // Managers hold course:update at system level: not protected even before enrolment logic.
        $this->setUser($manager);
        $this->set_course_page($course);
        $this->assertFalse(\local_contentprotection_user_protected());

        $this->setAdminUser();
        $this->set_course_page($course);
        $this->assertFalse(\local_contentprotection_user_protected());
    }

    /**
     * Configured protected roles replace the fallback entirely.
     *
     * @covers ::local_contentprotection_user_protected
     */
    public function test_user_protected_configured_roles(): void {
        global $DB;

        $this->resetAfterTest(true);

        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_user();
        $teacher = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');
        $generator->enrol_user($teacher->id, $course->id, 'editingteacher');

        $studentrole = $DB->get_field('role', 'id', ['shortname' => 'student']);
        set_config('protectedroles', (string) $studentrole, 'local_contentprotection');

        // Student role matches in the course context.
        $this->setUser($student);
        $this->set_course_page($course);
        $this->assertTrue(\local_contentprotection_user_protected());

        // Teacher is not in the configured roles: no fallback, so not protected.
        $this->setUser($teacher);
        $this->set_course_page($course);
        $this->assertFalse(\local_contentprotection_user_protected());

        // A matching system-wide role also protects on pages without course roles.
        $syscourse = $generator->create_course();
        $this->setUser($student);
        $this->set_course_page($syscourse); // Not enrolled here.
        $this->assertFalse(\local_contentprotection_user_protected());
        role_assign($studentrole, $student->id, \context_system::instance()->id);
        $this->set_course_page($syscourse);
        $this->assertTrue(\local_contentprotection_user_protected());
    }

    /**
     * protectadmins lets admins preview the protection.
     *
     * @covers ::local_contentprotection_user_protected
     */
    public function test_user_protected_protectadmins(): void {
        $this->resetAfterTest(true);

        $course = $this->getDataGenerator()->create_course();
        $this->setAdminUser();

        set_config('protectadmins', 0, 'local_contentprotection');
        $this->set_course_page($course);
        $this->assertFalse(\local_contentprotection_user_protected());

        set_config('protectadmins', 1, 'local_contentprotection');
        $this->set_course_page($course);
        $this->assertTrue(\local_contentprotection_user_protected());
    }

    /**
     * render_head gates on plugin enable, user and the decision matrix.
     *
     * @covers ::local_contentprotection_render_head
     */
    public function test_render_head(): void {
        $this->resetAfterTest(true);

        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');
        set_config('applymode', 'all', 'local_contentprotection');

        // Plugin disabled: nothing.
        $this->setUser($student);
        $this->set_course_page($course);
        $this->assertSame('', \local_contentprotection_render_head());

        // Enabled + protected user on a course page: payload.
        set_config('enable', 1, 'local_contentprotection');
        $this->set_course_page($course);
        $payload = \local_contentprotection_render_head();
        $this->assertStringContainsString('<style>', $payload);
        $this->assertStringContainsString('CP_CONFIG', $payload);

        // Enabled but unprotected user (admin, protectadmins off): nothing.
        $this->setAdminUser();
        $this->set_course_page($course);
        $this->assertSame('', \local_contentprotection_render_head());
    }
}
