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
 * Endpoint that logs a protection violation attempt.
 *
 * @package    local_contentprotection
 * @copyright  2026 aziznrrn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


define('AJAX_SCRIPT', true);

require(__DIR__ . '/../../config.php');

require_login();
require_sesskey();

$eventtype = required_param('eventtype', PARAM_ALPHANUMEXT);
$detail = optional_param('detail', '', PARAM_TEXT);

$cfg = get_config('local_contentprotection');

// Only log when enabled; never error to the client.
if (empty($cfg->enable) || empty($cfg->logenabled)) {
    echo json_encode(['status' => 'ok']);
    die;
}

global $DB, $USER, $PAGE;

// Server-side throttle: ignore the same user+eventtype repeated within 10s.
// ponytail: O(1) per request via indexed lookup; sufficient at this traffic level.
$since = time() - 10;
$already = $DB->record_exists_select(
    'local_contentprotection_logs',
    'userid = :uid AND eventtype = :ev AND timecreated > :since',
    ['uid' => $USER->id, 'ev' => $eventtype, 'since' => $since]
);

if (!$already) {
    $courseid = isset($PAGE->course->id) ? (int) $PAGE->course->id : 0;
    $DB->insert_record('local_contentprotection_logs', (object) [
        'userid' => $USER->id,
        'courseid' => $courseid,
        'eventtype' => $eventtype,
        'detail' => $detail,
        'ip' => getremoteaddr(),
        'useragent' => \core_useragent::get_user_agent_string(),
        'timecreated' => time(),
    ]);
}

echo json_encode(['status' => 'ok']);
