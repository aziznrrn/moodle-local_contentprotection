<?php
// @package local_contentprotection
// @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later.

defined('MOODLE_INTERNAL') || die();

// ponytail: migrated from the deprecated before_standard_html_head legacy callback to the
// hook API (Moodle 4.4+). Removes the deprecation notice and survives future callback removal.
$callbacks = [
    [
        'hook' => \core\hook\output\before_standard_head_html_generation::class,
        'callback' => \local_contentprotection\hook\output::class . '::before_standard_head_html_generation',
    ],
];
