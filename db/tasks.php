<?php
// @package local_contentprotection
// @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later.

defined('MOODLE_INTERNAL') || die();

$tasks = [
    [
        'classname' => 'local_contentprotection\task\purge_logs',
        'blocking' => 0,
        'minute' => '17',
        'hour' => '3',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
];
