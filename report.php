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
 * Violation attempts report.
 *
 * @package    local_contentprotection
 * @copyright  2026 aziznrrn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->libdir . '/tablelib.php');

require_login();
$context = context_system::instance();
require_capability('local/contentprotection:viewlogs', $context);
admin_externalpage_setup('local_contentprotection_report');

$comp = 'local_contentprotection';

$userid = optional_param('userid', 0, PARAM_INT);
$eventtype = optional_param('event', '', PARAM_ALPHANUMEXT);
$clear = optional_param('clear', 0, PARAM_BOOL);
$confirm = optional_param('confirm', 0, PARAM_BOOL);
$baseurl = new moodle_url('/local/contentprotection/report.php');

if ($clear && $confirm && confirm_sesskey()) {
    $DB->delete_records('local_contentprotection_logs');
    \core\notification::success(get_string('clearlogsdone', $comp));
    redirect($baseurl);
}

$eventkeys = ['contextmenu', 'copy', 'cut', 'paste', 'selectall', 'save', 'print',
    'viewsource', 'devtools', 'f12', 'drag', 'select', 'screenshot'];
$eventlabels = [];
foreach ($eventkeys as $ek) {
    $eventlabels[$ek] = get_string('event_' . $ek, $comp);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('logreport', $comp));

// Filters.
$namefields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
$useroptions = ['0' => get_string('allusers', $comp)];
$users = $DB->get_records_sql("SELECT DISTINCT u.id, {$namefields}
                                 FROM {local_contentprotection_logs} l
                                 JOIN {user} u ON u.id = l.userid
                             ORDER BY u.lastname, u.firstname");
foreach ($users as $u) {
    $useroptions[$u->id] = fullname($u);
}

$filterform = html_writer::start_tag('form', ['method' => 'get', 'class' => 'cp-filters']);
$filterform .= html_writer::label(get_string('filter_user', $comp), 'menuuserid', false, ['class' => 'accesshide']);
$filterform .= html_writer::select($useroptions, 'userid', $userid, false);
$filterform .= ' ';
$filterform .= html_writer::label(get_string('filter_event', $comp), 'menuevent', false, ['class' => 'accesshide']);
$filterform .= html_writer::select(['' => get_string('allevents', $comp)] + $eventlabels, 'event', $eventtype, false);
$filterform .= ' ' . html_writer::empty_tag('input', ['type' => 'submit', 'value' => get_string('filter')]);
$filterform .= html_writer::end_tag('form');
echo $filterform;

// Query.
$select = [];
$params = [];
if ($userid) {
    $select[] = 'l.userid = :userid';
    $params['userid'] = $userid;
}
if ($eventtype) {
    $select[] = 'l.eventtype = :event';
    $params['event'] = $eventtype;
}
$where = $select ? implode(' AND ', $select) : '1=1';

$sql = "SELECT l.id, l.userid, l.courseid, l.eventtype, l.detail, l.ip, l.timecreated,
               {$namefields}, c.fullname AS coursename
          FROM {local_contentprotection_logs} l
          LEFT JOIN {user} u ON u.id = l.userid
          LEFT JOIN {course} c ON c.id = l.courseid
         WHERE $where
         ORDER BY l.timecreated DESC";

// Ponytail: cap 500 rows; add tablelib pagination if the log volume justifies it.
$logs = $DB->get_records_sql($sql, $params, 0, 500);

if (!$logs) {
    echo $OUTPUT->notification(get_string('nologs', $comp), 'info');
} else {
    $table = new html_table();
    $table->head = [
        get_string('col_time', $comp),
        get_string('col_user', $comp),
        get_string('col_event', $comp),
        get_string('col_detail', $comp),
        get_string('col_course', $comp),
        get_string('col_ip', $comp),
    ];
    $table->attributes['class'] = 'generaltable';
    foreach ($logs as $l) {
        $evlabel = isset($eventlabels[$l->eventtype]) ? $eventlabels[$l->eventtype] : $l->eventtype;
        $username = fullname($l);
        $coursename = $l->coursename ?: '-';
        $table->data[] = [
            userdate($l->timecreated, get_string('strftimedatetime', 'langconfig')),
            $username,
            $evlabel,
            s($l->detail),
            $coursename,
            s($l->ip),
        ];
    }
    echo html_writer::table($table);
}

if ($logs) {
    $clearurl = new moodle_url($baseurl, ['clear' => 1, 'confirm' => 1, 'sesskey' => sesskey()]);
    $clearbutton = new single_button($clearurl, get_string('clearlogs', $comp), 'post');
    $clearbutton->add_confirm_action(get_string('clearlogsconfirm', $comp));
    echo $OUTPUT->render($clearbutton);
}

echo $OUTPUT->footer();
