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
 * Plugin admin settings.
 *
 * @package    local_contentprotection
 * @copyright  2026 aziznrrn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage(
        'local_contentprotection',
        get_string('pluginname', 'local_contentprotection')
    );
    $ADMIN->add('localplugins', $settings);

    $comp = 'local_contentprotection';
    $reporturl = new moodle_url('/local/contentprotection/report.php');

    // General.
    $settings->add(new admin_setting_configcheckbox(
        "$comp/enable",
        get_string('enable', $comp),
        get_string('enable_desc', $comp),
        0
    ));

    $settings->add(new admin_setting_configcheckbox(
        "$comp/protectadmins",
        get_string('protectadmins', $comp),
        get_string('protectadmins_desc', $comp),
        0
    ));

    $roleoptions = [];
    foreach (role_get_names() as $role) {
        $roleoptions[$role->id] = $role->localname;
    }
    $settings->add(new admin_setting_configmulticheckbox(
        "$comp/protectedroles",
        get_string('protectedroles', $comp),
        get_string('protectedroles_desc', $comp),
        [],
        $roleoptions
    ));

    $settings->add(new admin_setting_heading(
        "$comp/whereheading",
        get_string('setting_where', $comp),
        ''
    ));
    $settings->add(new admin_setting_configselect(
        "$comp/applymode",
        get_string('applymode', $comp),
        get_string('applymode_desc', $comp),
        'all',
        [
            'all' => get_string('applymode_all', $comp),
            'categories' => get_string('applymode_categories', $comp),
            'courses' => get_string('applymode_courses', $comp),
            'scorm' => get_string('applymode_scorm', $comp),
        ]
    ));
    $settings->add(new \local_contentprotection\setting_searchmultiselect(
        "$comp/categories",
        get_string('categories', $comp),
        get_string('categories_desc', $comp),
        [],
        'category'
    ));
    $settings->add(new \local_contentprotection\setting_searchmultiselect(
        "$comp/courses",
        get_string('courses', $comp),
        get_string('courses_desc', $comp),
        [],
        'course'
    ));
    // Features.
    $settings->add(new admin_setting_heading(
        "$comp/featuresheading",
        get_string('setting_features', $comp),
        ''
    ));
    $settings->add(new admin_setting_configcheckbox("$comp/disablerightclick", get_string('disablerightclick', $comp), '', 1));

    $scoptions = [
        'copy' => get_string('sc_copy', $comp),
        'paste' => get_string('sc_paste', $comp),
        'cut' => get_string('sc_cut', $comp),
        'selectall' => get_string('sc_selectall', $comp),
        'save' => get_string('sc_save', $comp),
        'print' => get_string('sc_print', $comp),
        'viewsource' => get_string('sc_viewsource', $comp),
        'devtools' => get_string('sc_devtools', $comp),
        'f12' => get_string('sc_f12', $comp),
    ];
    $settings->add(new admin_setting_configmulticheckbox(
        "$comp/disableshortcuts",
        get_string('disableshortcuts', $comp),
        get_string('disableshortcuts_desc', $comp),
        implode(',', array_keys($scoptions)),
        $scoptions
    ));

    $settings->add(new admin_setting_configcheckbox("$comp/disabledragimage", get_string('disabledragimage', $comp), '', 1));

    $settings->add(new admin_setting_configcheckbox("$comp/disableselection", get_string('disableselection', $comp), '', 1));
    $settings->add(new admin_setting_configselect(
        "$comp/scope",
        get_string('scope', $comp),
        get_string('scope_desc', $comp),
        'all',
        [
            'all' => get_string('scope_all', $comp),
            'course' => get_string('scope_course', $comp),
            'labelpage' => get_string('scope_labelpage', $comp),
        ]
    ));

    $settings->add(new admin_setting_configcheckbox("$comp/watermark", get_string('watermark', $comp), '', 1));
    $settings->add(new admin_setting_configcheckbox(
        "$comp/movingwatermark",
        get_string('movingwatermark', $comp),
        get_string('movingwatermark_desc', $comp),
        1
    ));
    $settings->add(new admin_setting_configcheckbox(
        "$comp/devtoolsdetect",
        get_string('devtoolsdetect', $comp),
        get_string('devtoolsdetect_desc', $comp),
        1
    ));
    $settings->add(new admin_setting_configcheckbox(
        "$comp/screenshotdetect",
        get_string('screenshotdetect', $comp),
        get_string('screenshotdetect_desc', $comp),
        0
    ));

    // Watermark fields.
    $settings->add(new admin_setting_heading("$comp/watermarkheading", get_string('setting_watermark', $comp), ''));
    $settings->add(new admin_setting_configcheckbox("$comp/watermark_showname", get_string('watermark_showname', $comp), '', 1));
    $settings->add(new admin_setting_configcheckbox("$comp/watermark_showemail", get_string('watermark_showemail', $comp), '', 1));
    $settings->add(new admin_setting_configcheckbox("$comp/watermark_showip", get_string('watermark_showip', $comp), '', 0));
    $settings->add(new admin_setting_configcheckbox(
        "$comp/watermark_showdatetime",
        get_string('watermark_showdatetime', $comp),
        '',
        1
    ));
    $settings->add(new admin_setting_configtext(
        "$comp/watermark_interval",
        get_string('watermark_interval', $comp),
        get_string('watermark_interval_desc', $comp),
        15,
        PARAM_INT
    ));

    // Devtools action.
    $settings->add(new admin_setting_configselect(
        "$comp/devtools_action",
        get_string('devtools_action', $comp),
        '',
        'warn',
        [
            'none' => get_string('devtoolsaction_none', $comp),
            'warn' => get_string('devtoolsaction_warn', $comp),
            'blur' => get_string('devtoolsaction_blur', $comp),
            'logout' => get_string('devtoolsaction_logout', $comp),
            'redirect' => get_string('devtoolsaction_redirect', $comp),
        ]
    ));

    // Logging.
    $settings->add(new admin_setting_heading("$comp/loggingheading", get_string('setting_logging', $comp), ''));
    $settings->add(new admin_setting_configcheckbox(
        "$comp/logenabled",
        get_string('logenabled', $comp),
        get_string('logenabled_desc', $comp),
        1
    ));
    $settings->add(new admin_setting_configtext(
        "$comp/logretention",
        get_string('logretention', $comp),
        get_string('logretention_desc', $comp),
        30,
        PARAM_INT
    ));

    $settings->add(new admin_setting_description(
        "$comp/reportlink",
        get_string('reportlink', $comp),
        html_writer::link($reporturl, get_string('reportlink', $comp))
    ));

    // Expose the log report under Site administration > Reports.
    $ADMIN->add('reports', new admin_externalpage(
        'local_contentprotection_report',
        get_string('pluginname', $comp),
        $reporturl,
        'local/contentprotection:viewlogs'
    ));
}
