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
 * Tests for the pure helper functions in lib.php.
 *
 * @package    local_contentprotection
 * @copyright  2026 aziznrrn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

final class lib_test extends \advanced_testcase {
    /**
     * Load the lib.php functions under test.
     */
    public static function setUpBeforeClass(): void {
        require_once(__DIR__ . '/../lib.php');
        parent::setUpBeforeClass();
    }

    /**
     * Provides parse_ids inputs and expected id lists.
     *
     * @return array
     */
    public static function provider_parse_ids(): array {
        return [
            'empty string' => ['', []],
            'null' => [null, []],
            'zero' => [0, []],
            'single' => ['42', [42]],
            'comma list' => ['1,2,3', [1, 2, 3]],
            'spaces and commas' => ['1,  2 ,4', [1, 2, 4]],
            'newlines and tabs' => ["5\n6\t7", [5, 6, 7]],
            'non-numeric ignored' => ['a,b,2,x9', [2]],
            'negative ignored' => ['-3,4', [4]],
            'array input' => [['3', 'x', '7'], [3, 7]],
            'array with ints' => [[8, 9], [8, 9]],
        ];
    }

    /**
     * parse_ids turns setting strings (or arrays) into clean int lists.
     *
     * @covers ::local_contentprotection_parse_ids
     * @dataProvider provider_parse_ids
     * @param mixed $value
     * @param array $expected
     */
    public function test_parse_ids($value, array $expected): void {
        $this->assertSame($expected, \local_contentprotection_parse_ids($value));
    }

    /**
     * Provides selection scopes and expected CSS selectors.
     *
     * @return array
     */
    public static function provider_selection_selector(): array {
        return [
            'selection off' => [(object) ['disableselection' => 0], ''],
            'scope all' => [(object) ['disableselection' => 1, 'scope' => 'all'], 'body'],
            'scope unset' => [(object) ['disableselection' => 1], 'body'],
            'scope course' => [(object) ['disableselection' => 1, 'scope' => 'course'],
                '#region-main, .course-content'],
            'scope labelpage' => [(object) ['disableselection' => 1, 'scope' => 'labelpage'],
                '.modtype_label, .modtype_page, #region-main'],
            'unknown scope falls back' => [(object) ['disableselection' => 1, 'scope' => 'nope'], 'body'],
        ];
    }

    /**
     * The selection scope maps to the right CSS selector.
     *
     * @covers ::local_contentprotection_selection_selector
     * @dataProvider provider_selection_selector
     * @param \stdClass $cfg
     * @param string $expected
     */
    public function test_selection_selector(\stdClass $cfg, string $expected): void {
        $this->assertSame($expected, \local_contentprotection_selection_selector($cfg));
    }

    /**
     * Provides shortcut settings and expected blocked lists.
     *
     * @return array
     */
    public static function provider_shortcuts(): array {
        return [
            'empty' => [(object) [], []],
            'string list' => [(object) ['disableshortcuts' => 'copy,paste'], ['copy', 'paste']],
            'string list with gaps' => [(object) ['disableshortcuts' => 'copy,, paste ,'], ['copy', 'paste']],
            'array list' => [(object) ['disableshortcuts' => ['f12', 'devtools']], ['f12', 'devtools']],
        ];
    }

    /**
     * Shortcut settings become the blocked-event list handed to the JS payload.
     *
     * @covers ::local_contentprotection_shortcuts
     * @dataProvider provider_shortcuts
     * @param \stdClass $cfg
     * @param array $expected
     */
    public function test_shortcuts(\stdClass $cfg, array $expected): void {
        $this->assertSame($expected, \local_contentprotection_shortcuts($cfg));
    }

    /**
     * The watermark timestamp is rendered in the fixed WIB format.
     *
     * @covers ::local_contentprotection_now
     */
    public function test_now(): void {
        $this->assertMatchesRegularExpression(
            '/^\d{1,2} [A-Z][a-z]+ \d{4}, \d{2}:\d{2} WIB$/',
            \local_contentprotection_now()
        );
    }

    /**
     * Category membership walks the course category path upwards.
     *
     * @covers ::local_contentprotection_course_in_categories
     */
    public function test_course_in_categories(): void {
        global $DB;

        $this->resetAfterTest(true);

        $generator = $this->getDataGenerator();
        $parent = $generator->create_category();
        $child = $generator->create_category(['parent' => $parent->id]);
        $other = $generator->create_category();
        $course = $generator->create_course(['category' => $child->id]);

        // Direct, ancestor and empty-list membership.
        $this->assertTrue(\local_contentprotection_course_in_categories($course->id, [$child->id]));
        $this->assertTrue(\local_contentprotection_course_in_categories($course->id, [$parent->id]));
        $this->assertFalse(\local_contentprotection_course_in_categories($course->id, [$other->id]));
        $this->assertFalse(\local_contentprotection_course_in_categories($course->id, []));
        // Unknown courses and category ids are handled.
        $this->assertFalse(\local_contentprotection_course_in_categories(999999, [$child->id]));
        $this->assertTrue(\local_contentprotection_course_in_categories($course->id, [$other->id, $parent->id]));

        // A course filed directly under a category without ancestors of its own.
        $topcourse = $generator->create_course(['category' => $other->id]);
        $this->assertTrue(\local_contentprotection_course_in_categories($topcourse->id, [$other->id]));
        $this->assertFalse(\local_contentprotection_course_in_categories($topcourse->id, [$parent->id]));

        // Sanity: the child category path actually contains the parent.
        $path = $DB->get_field('course_categories', 'path', ['id' => $child->id]);
        $this->assertStringContainsString('/' . $parent->id . '/', $path . '/');
    }
}
