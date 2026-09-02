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
//
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// but WITHOUT ANY WARRANTY; without even the implied warranty of
//
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * English strings.
 *
 * @package    local_contentprotection
 * @copyright  2026 aziznrrn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


defined('MOODLE_INTERNAL') || die();

$string['allevents'] = 'All events';
$string['allusers'] = 'All users';
$string['applymode'] = 'Protect which courses';
$string['applymode_all'] = 'All courses';
$string['applymode_categories'] = 'Only selected categories';
$string['applymode_courses'] = 'Only selected courses';
$string['applymode_desc'] = 'Protection only activates on course pages. Choose all courses, a category or course selection, or SCORM activities only. Site-wide pages (dashboard, profile, admin, front page) are never protected.';
$string['applymode_scorm'] = 'Only SCORM activities';
$string['categories'] = 'Categories';
$string['categories_desc'] = 'Pick categories by name (use the search box to filter). Used when "Only selected categories" is chosen.';
$string['clearlogs'] = 'Clear all logs';
$string['clearlogsconfirm'] = 'Delete all violation log entries? This cannot be undone.';
$string['clearlogsdone'] = 'All logs cleared.';
$string['col_course'] = 'Course';
$string['col_detail'] = 'Detail';
$string['col_event'] = 'Event';
$string['col_ip'] = 'IP';
$string['col_time'] = 'Time';
$string['col_user'] = 'User';
$string['courses'] = 'Courses';
$string['courses_desc'] = 'Pick courses by name (use the search box to filter). Used when "Only selected courses" is chosen.';
$string['devtools_action'] = 'Developer Tools response';
$string['devtoolsaction_blur'] = 'Blur whole page';
$string['devtoolsaction_logout'] = 'Automatic logout';
$string['devtoolsaction_none'] = 'Do nothing';
$string['devtoolsaction_redirect'] = 'Redirect to Dashboard';
$string['devtoolsaction_warn'] = 'Show warning only';
$string['devtoolsdetect'] = 'Developer Tools detection';
$string['devtoolsdetect_desc'] = 'Best-effort detection. Choose the response when Developer Tools appears to be open.';
$string['disabledragimage'] = 'Disable image drag';
$string['disablerightclick'] = 'Disable right-click (context menu)';
$string['disableselection'] = 'Disable text selection';
$string['disableshortcuts'] = 'Disable keyboard shortcuts';
$string['disableshortcuts_desc'] = 'Select which shortcuts to block.';
$string['enable'] = 'Enable content protection';
$string['enable_desc'] = 'Master switch. When off, no protection or watermark is injected anywhere.';
$string['event_contextmenu'] = 'Right-click attempt';
$string['event_copy'] = 'Copy attempt';
$string['event_cut'] = 'Cut attempt';
$string['event_devtools'] = 'DevTools opened';
$string['event_drag'] = 'Image drag attempt';
$string['event_f12'] = 'F12 pressed';
$string['event_paste'] = 'Paste attempt';
$string['event_print'] = 'Print attempt';
$string['event_save'] = 'Save attempt';
$string['event_screenshot'] = 'Screenshot attempt';
$string['event_select'] = 'Selection attempt';
$string['event_selectall'] = 'Select-all attempt';
$string['event_viewsource'] = 'View-source attempt';
$string['filter_event'] = 'Filter by event';
$string['filter_user'] = 'Filter by user';
$string['jswarning_devtools'] = 'Developer Tools are disabled on this page.';
$string['jswarning_screenshot'] = 'Screenshots are not permitted on this page. This activity is logged.';
$string['logenabled'] = 'Log violation attempts';
$string['logenabled_desc'] = 'Record right-click, shortcut, DevTools and selection violations to a reportable log.';
$string['logreport'] = 'Content protection violation log';
$string['logretention'] = 'Log retention (days)';
$string['logretention_desc'] = 'Logs older than this are purged by a daily task. 0 = keep forever.';
$string['movingwatermark'] = 'Moving watermark';
$string['movingwatermark_desc'] = 'Watermark repositions every few seconds to make it harder to remove via Inspect Element.';
$string['nologs'] = 'No violations logged.';
$string['pluginname'] = 'Content Protection';
$string['privacy:reason'] = 'This plugin logs content-protection violation attempts (user id, course, event type, IP, time) as security/audit records held on a legitimate-interest basis; they are not exported or erased through the privacy API.';

$string['protectadmins'] = 'Apply protection to admins too';
$string['protectadmins_desc'] = 'Lets site admins preview the protection and watermark as users see it, without switching accounts. Off by default.';
$string['protectedroles'] = 'Roles to protect';
$string['protectedroles_desc'] = 'Protection applies only to users holding at least one selected role in the current context. Uncheck to leave a role unaffected (e.g. administrators, managers, teachers).';
$string['reportlink'] = 'Open violation log report';
$string['sc_copy'] = 'Copy (Ctrl+C)';
$string['sc_cut'] = 'Cut (Ctrl+X)';
$string['sc_devtools'] = 'DevTools (Ctrl+Shift+I / J / C)';
$string['sc_f12'] = 'DevTools (F12)';
$string['sc_paste'] = 'Paste (Ctrl+V)';
$string['sc_print'] = 'Print (Ctrl+P)';
$string['sc_save'] = 'Save (Ctrl+S)';
$string['sc_selectall'] = 'Select all (Ctrl+A)';
$string['sc_viewsource'] = 'View source (Ctrl+U)';
$string['scope'] = 'Text-selection target';
$string['scope_all'] = 'Whole page';
$string['scope_course'] = 'Course content area';
$string['scope_desc'] = 'Which page elements block text selection. Only used when "Disable text selection" is enabled.';
$string['scope_labelpage'] = 'Label / Page modules';
$string['screenshotdetect'] = 'Screenshot warning (experimental)';
$string['screenshotdetect_desc'] = 'Best-effort: shows a layered warning when the PrintScreen key is detected. Browser/OS screenshot shortcuts cannot be detected, so this only fires on the physical PrintScreen key.';
$string['setting_features'] = 'Protection features';
$string['setting_general'] = 'General';
$string['setting_logging'] = 'Logging';
$string['setting_watermark'] = 'Watermark';
$string['setting_where'] = 'Where protection applies';

$string['task_purge'] = 'Purge old content protection logs';
$string['watermark'] = 'Dynamic watermark';

$string['watermark_interval'] = 'Reposition interval (seconds)';
$string['watermark_interval_desc'] = 'How often the moving watermark changes position. Set to 0 to disable movement.';
$string['watermark_showdatetime'] = 'Show date/time';
$string['watermark_showemail'] = 'Show email';
$string['watermark_showip'] = 'Show IP address';
$string['watermark_showname'] = 'Show name';
