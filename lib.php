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
 * Plugin entry points and hook callbacks.
 *
 * @package    local_contentprotection
 * @copyright  2026 aziznrrn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */



/**
 * Build the protection CSS + JS payload for <head> when the current request should be
 * protected. Invoked by the before_standard_head_html_generation hook (classes/hook/output.php).
 *
 * @return string
 */
function local_contentprotection_render_head() {
    global $PAGE, $USER;

    if (!isset($PAGE) || empty($USER->id) || !isloggedin()) {
        return '';
    }
    $cfg = get_config('local_contentprotection');
    if (empty($cfg->enable)) {
        return '';
    }
    if (!local_contentprotection_should_protect()) {
        return '';
    }

    return local_contentprotection_build_payload();
}

/**
 * Decide whether the current page request should be protected.
 *
 * @return bool
 */
function local_contentprotection_should_protect() {
    global $PAGE;

    $cfg = get_config('local_contentprotection');

    if (!local_contentprotection_user_protected()) {
        return false;
    }

    $applymode = isset($cfg->applymode) ? $cfg->applymode : 'all';

    // SCORM-only mode: protect SCORM activities in any course (former "SCORM only" toggle).
    // Note: empty($PAGE->cm) is always true (magic __get without __isset) - rely on isset() on the
    // resolved property instead, which is false when there is no cm.
    if ($applymode === 'scorm') {
        return isset($PAGE->cm->modname) && $PAGE->cm->modname === 'scorm';
    }

    $courseid = isset($PAGE->course->id) ? (int) $PAGE->course->id : SITEID;
    // Ponytail: context level is the reliable "real course page" signal; $PAGE->course can lag or
    // default to SITE on admin / site pages. System (admin), User (/my, profile) etc. are not course content.
    $ctxlevel = !empty($PAGE->context->contextlevel) ? (int) $PAGE->context->contextlevel : CONTEXT_SYSTEM;
    // SITEID is defined from the $SITE record and can be a string on some drivers; cast for the strict compare.
    $incourse = ($ctxlevel === CONTEXT_COURSE || $ctxlevel === CONTEXT_MODULE) && $courseid !== (int) SITEID;

    // Ponytail: every remaining mode is course-scoped. Site-wide pages (dashboard, profile,
    // calendar, admin, front page) never get the payload.
    if (!$incourse) {
        return false;
    }
    if ($applymode === 'all') {
        return true; // Any course page where the user holds a protected role.
    }
    if ($applymode === 'courses') {
        return in_array($courseid, local_contentprotection_parse_ids($cfg->courses));
    }
    if ($applymode === 'categories') {
        return local_contentprotection_course_in_categories($courseid, local_contentprotection_parse_ids($cfg->categories));
    }

    return true;
}

/**
 * Is the current user in a protected role? If no roles are configured, fall back to
 * "protect everyone who cannot edit the site/course".
 *
 * @return bool
 */
function local_contentprotection_user_protected() {
    global $USER, $PAGE;

    $cfg = get_config('local_contentprotection');

    // Ponytail: admin preview toggle. Lets admins test the protection without switching accounts.
    if (!empty($cfg->protectadmins) && is_siteadmin()) {
        return true;
    }

    $protected = local_contentprotection_parse_ids($cfg->protectedroles ?? null);

    if (!empty($protected)) {
        $contexts = [];
        // The $PAGE->context property is magic (moodle_page has __get but no __isset), so
        // isset($PAGE->context) is always false. magic_get_context() already falls back to
        // system context when unset, so access it directly.
        $ctx = $PAGE->context;
        $contexts[] = $ctx;
        $sys = \context_system::instance();
        if ($sys->id != $ctx->id) {
            $contexts[] = $sys;
        }
        foreach ($contexts as $context) {
            $roles = get_user_roles($context, $USER->id, false);
            foreach ($roles as $r) {
                if (in_array((int) $r->roleid, $protected)) {
                    return true;
                }
            }
        }
        return false;
    }

    // Default when unconfigured: protect non-editors only.
    if (is_siteadmin()) {
        return false;
    }
    $sysctx = \context_system::instance();
    if (has_capability('moodle/site:config', $sysctx) || has_capability('moodle/course:update', $sysctx)) {
        return false;
    }
    // Magic_get_course() returns $SITE when unset, so ->id is always defined.
    if ($PAGE->course->id != SITEID) {
        return !has_capability('moodle/course:update', \context_course::instance($PAGE->course->id));
    }

    return true;
}

/**
 * Walk the category path of a course to test membership in the given category IDs.
 *
 * @param int $courseid
 * @param array $categoryids
 * @return bool
 */
function local_contentprotection_course_in_categories($courseid, $categoryids) {
    global $DB;

    if (empty($categoryids)) {
        return false;
    }
    $course = $DB->get_record('course', ['id' => $courseid], 'category', IGNORE_MISSING);
    if (!$course) {
        return false;
    }
    $catids = [(int) $course->category];
    $cat = $DB->get_record('course_categories', ['id' => $course->category], 'path', IGNORE_MISSING);
    if ($cat && $cat->path) {
        foreach (explode('/', trim($cat->path, '/')) as $pid) {
            if (ctype_digit($pid)) {
                $catids[] = (int) $pid;
            }
        }
    }

    return !empty(array_intersect($catids, $categoryids));
}

/**
 * Parse a comma/space separated id list (or array) into ints.
 *
 * @param mixed $value
 * @return array
 */
function local_contentprotection_parse_ids($value) {
    if (empty($value)) {
        return [];
    }
    if (is_array($value)) {
        $parts = array_map('strval', $value);
    } else {
        $parts = preg_split('/[\s,]+/', trim((string) $value));
    }
    $ids = [];
    foreach ($parts as $p) {
        if ($p !== '' && ctype_digit($p)) {
            $ids[] = (int) $p;
        }
    }

    return $ids;
}

/**
 * Build the inline CSS + JS payload for the current page.
 *
 * @return string
 */
function local_contentprotection_build_payload() {
    global $PAGE, $USER;

    $cfg = get_config('local_contentprotection');

    $lines = [];
    if (!empty($cfg->watermark)) {
        if (!empty($cfg->watermark_showname)) {
            $lines[] = fullname($USER);
        }
        if (!empty($cfg->watermark_showemail)) {
            $lines[] = $USER->email;
        }
        if (!empty($cfg->watermark_showip)) {
            $lines[] = getremoteaddr();
        }
        if (!empty($cfg->watermark_showdatetime)) {
            $lines[] = local_contentprotection_now();
        }
    }

    $selcss = local_contentprotection_selection_selector($cfg);
    $shortcuts = local_contentprotection_shortcuts($cfg);

    $config = [
        'rightclick' => !empty($cfg->disablerightclick),
        'shortcuts' => $shortcuts,
        'drag' => !empty($cfg->disabledragimage),
        'selection' => !empty($cfg->disableselection),
        'selcss' => $selcss,
        'watermark' => !empty($cfg->watermark),
        'moving' => !empty($cfg->movingwatermark),
        'wmInterval' => isset($cfg->watermark_interval) ? (int) $cfg->watermark_interval : 15,
        'wmLines' => $lines,
        'devtools' => !empty($cfg->devtoolsdetect),
        'devtoolsAction' => isset($cfg->devtools_action) ? $cfg->devtools_action : 'warn',
        'screenshot' => !empty($cfg->screenshotdetect),
        'log' => !empty($cfg->logenabled),
        'logurl' => (new moodle_url('/local/contentprotection/log_attempt.php'))->out(false),
        'courseid' => isset($PAGE->course->id) ? (int) $PAGE->course->id : 0,
        'warn' => get_string('jswarning_devtools', 'local_contentprotection'),
        'screenwarn' => get_string('jswarning_screenshot', 'local_contentprotection'),
        'logouturl' => (new moodle_url('/login/logout.php', ['sesskey' => sesskey()]))->out(false),
        'redirecturl' => (new moodle_url('/my/'))->out(false),
    ];

    return local_contentprotection_css($cfg, $selcss) . local_contentprotection_js($config);
}

/**
 * Map the selection-scope setting to a CSS selector for user-select:none.
 *
 * @param object $cfg
 * @return string
 */
function local_contentprotection_selection_selector($cfg) {
    if (empty($cfg->disableselection)) {
        return '';
    }
    switch (isset($cfg->scope) ? $cfg->scope : 'all') {
        case 'course':
            return '#region-main, .course-content';
        case 'labelpage':
            return '.modtype_label, .modtype_page, #region-main';
        case 'all':
        default:
            return 'body';
    }
}

/**
 * Shortcut event types that are blocked.
 *
 * @param object $cfg
 * @return array
 */
function local_contentprotection_shortcuts($cfg) {
    $s = isset($cfg->disableshortcuts) ? $cfg->disableshortcuts : '';
    if (empty($s)) {
        return [];
    }
    if (is_array($s)) {
        return array_values($s);
    }

    return array_values(array_filter(array_map('trim', explode(',', $s)), function ($v) {
        return $v !== '';
    }));
}

/**
 * Server-rendered timestamp in Indonesian form.
 * ponytail: hard-coded WIB + server time; swap for userdate() if per-user TZ fidelity matters.
 *
 * @return string
 */
function local_contentprotection_now() {
    $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
        'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = time();

    return date('j', $t) . ' ' . $months[(int) date('n', $t) - 1] . ' ' . date('Y, H:i', $t) . ' WIB';
}

/**
 * Record a protection violation attempt (server side of log_attempt.php).
 * Throttled: ignores the same user+eventtype repeated within 10s.
 *
 * @param string $eventtype Violation type (e.g. copy, f12)
 * @param string $detail Optional client detail text
 * @return bool True when a new log row was inserted
 */
function local_contentprotection_record_attempt($eventtype, $detail = '') {
    global $DB, $USER, $PAGE;

    $cfg = get_config('local_contentprotection');
    if (empty($cfg->enable) || empty($cfg->logenabled)) {
        return false;
    }

    // Server-side throttle: ignore the same user+eventtype repeated within 10s.
    // ponytail: O(1) per request via indexed lookup; sufficient at this traffic level.
    $since = time() - 10;
    $already = $DB->record_exists_select(
        'local_contentprotection_logs',
        'userid = :uid AND eventtype = :ev AND timecreated > :since',
        ['uid' => $USER->id, 'ev' => $eventtype, 'since' => $since]
    );
    if ($already) {
        return false;
    }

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

    return true;
}

/**
 * Inline CSS for selection block, drag block, watermark overlay, blur and warning banner.
 *
 * @param object $cfg
 * @param string $selcss
 * @return string
 */
function local_contentprotection_css($cfg, $selcss) {
    $rules = [];
    if ($selcss) {
        $rules[] = $selcss . '{-webkit-user-select:none!important;-moz-user-select:none!important;'
            . '-ms-user-select:none!important;user-select:none!important;}';
    }
    if (!empty($cfg->disabledragimage)) {
        $rules[] = 'img{-webkit-user-drag:none!important;}';
    }
    $rules[] = '.cp-wm{position:fixed;pointer-events:none;z-index:2147483646;color:rgba(0,0,0,0.10);'
        . 'font-size:14px;font-family:Arial,Helvetica,sans-serif;transform:rotate(-30deg);'
        . 'white-space:nowrap;text-align:center;line-height:1.4;}';
    $rules[] = '.cp-wm span{display:block;}';
    $rules[] = '.cp-blur #page{filter:blur(8px)!important;}';
    $rules[] = '#cp-warn{position:fixed;top:0;left:0;right:0;z-index:2147483647;background:#b91c1c;color:#fff;'
        . 'padding:12px;text-align:center;font-family:Arial,Helvetica,sans-serif;font-weight:bold;}';
    $rules[] = '.cp-screenwarn{position:fixed;inset:0;z-index:2147483647;background:rgba(180,30,30,0.72);'
        . 'color:#fff;display:flex;align-items:center;justify-content:center;text-align:center;'
        . 'font-family:Arial,Helvetica,sans-serif;font-size:22px;font-weight:bold;padding:24px;cursor:pointer;}';

    return '<style>' . implode('', $rules) . '</style>';
}

/**
 * Inline JS payload. No jQuery, no AMD module — one self-contained script.
 *
 * @param array $config
 * @return string
 */
function local_contentprotection_js($config) {
    $json = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    // No $ characters in the JS body, so heredoc interpolation only affects $json.
    $js = <<<JS
<script>
var CP_CONFIG = $json;
document.addEventListener('DOMContentLoaded', function () {
    var C = CP_CONFIG;
    var lastlog = {};
    function log(type, detail) {
        if (!C.log) { return; }
        var now = Math.floor(Date.now() / 1000);
        // ponytail: 10s per-type client throttle; server also throttles. Lower if realtime needed.
        if (lastlog[type] && now - lastlog[type] < 10) { return; }
        lastlog[type] = now;
        try {
            var fd = new FormData();
            fd.append('eventtype', type);
            fd.append('detail', detail || '');
            fd.append('sesskey', M.cfg.sesskey);
            navigator.sendBeacon(C.logurl, fd);
        } catch (e) { }
    }

    if (C.rightclick) {
        document.addEventListener('contextmenu', function (e) { e.preventDefault(); log('contextmenu'); });
    }

    if (C.shortcuts && C.shortcuts.length) {
        document.addEventListener('keydown', function (e) {
            var k = e.key, ctrl = e.ctrlKey || e.metaKey, shift = e.shiftKey, lk = k.toLowerCase();
            if (k === 'F12' && C.shortcuts.indexOf('f12') >= 0) { e.preventDefault(); log('f12'); return; }
            if (!ctrl) { return; }
            if (C.shortcuts.indexOf('copy') >= 0 && lk === 'c' && !shift) { e.preventDefault(); log('copy'); }
            else if (C.shortcuts.indexOf('cut') >= 0 && lk === 'x') { e.preventDefault(); log('cut'); }
            else if (C.shortcuts.indexOf('paste') >= 0 && lk === 'v') { e.preventDefault(); log('paste'); }
            else if (C.shortcuts.indexOf('selectall') >= 0 && lk === 'a') { e.preventDefault(); log('selectall'); }
            else if (C.shortcuts.indexOf('save') >= 0 && lk === 's') { e.preventDefault(); log('save'); }
            else if (C.shortcuts.indexOf('print') >= 0 && lk === 'p') { e.preventDefault(); log('print'); }
            else if (C.shortcuts.indexOf('viewsource') >= 0 && lk === 'u') { e.preventDefault(); log('viewsource'); }
            else if (C.shortcuts.indexOf('devtools') >= 0 && shift && (lk === 'i' || lk === 'j' || lk === 'c')) {
                e.preventDefault(); log('devtools');
            }
        });
    }

    if (C.drag) {
        // ponytail: Firefox fires dragstart on the <a> when an image is link-wrapped (e.g. site logo),
        // not the <img> itself. Block any drag whose source is or contains an image.
        document.addEventListener('dragstart', function (e) {
            var t = e.target;
            if (t && (t.tagName === 'IMG' || (t.querySelector && t.querySelector('img')))) {
                e.preventDefault(); log('drag');
            }
        });
        document.addEventListener('drag', function (e) { e.preventDefault(); });
    }

    if (C.screenshot) {
        // ponytail: only the physical PrintScreen key fires a keyup (keyCode 44). OS shortcuts
        // (Win+Shift+S, Cmd+Shift+3/4, Snipping Tool) cannot be detected from JS — that is the ceiling.
        document.addEventListener('keyup', function (e) {
            if (e.key === 'PrintScreen' || e.keyCode === 44) {
                e.preventDefault();
                log('screenshot');
                showOverlay(C.screenwarn);
            }
        });
    }

    function showOverlay(msg) {
        var o = document.createElement('div');
        o.className = 'cp-screenwarn';
        o.textContent = msg;
        document.body.appendChild(o);
        var remove = function () { if (o.parentNode) { o.parentNode.removeChild(o); } };
        o.addEventListener('click', remove);
        setTimeout(remove, 6000);
    }

    if (C.selection && C.selcss) {
        document.addEventListener('selectstart', function () { log('select'); });
    }

    if (C.watermark && C.wmLines && C.wmLines.length) {
        function makeNode() {
            var n = document.createElement('div');
            n.className = 'cp-wm';
            C.wmLines.forEach(function (l) { var s = document.createElement('span'); s.textContent = l; n.appendChild(s); });
            return n;
        }
        function place(n) {
            n.style.left = Math.floor(Math.random() * (window.innerWidth - 260)) + 20 + 'px';
            n.style.top = Math.floor(Math.random() * (window.innerHeight - 120)) + 20 + 'px';
        }
        for (var i = 0; i < 3; i++) {
            (function () {
                var node = makeNode();
                document.body.appendChild(node);
                place(node);
                if (C.moving && C.wmInterval > 0) { setInterval(function () { place(node); }, C.wmInterval * 1000); }
            })();
        }
    }

    if (C.devtools) {
        var fired = false;
        // ponytail: window-size heuristic. False positives at small viewports / docked panels.
        // A debugger-timer is more reliable but throws on detection — skipped to stay side-effect free.
        var TH = 170;
        setInterval(function () {
            if (fired) { return; }
            if (window.outerWidth - window.innerWidth > TH || window.outerHeight - window.innerHeight > TH) {
                fired = true;
                onDevtools();
            }
        }, 1000);
    }

    function onDevtools() {
        log('devtools');
        var a = C.devtoolsAction;
        if (a === 'warn') {
            if (!document.getElementById('cp-warn')) {
                var b = document.createElement('div');
                b.id = 'cp-warn';
                b.textContent = C.warn;
                document.body.appendChild(b);
            }
        } else if (a === 'blur') {
            document.body.classList.add('cp-blur');
        } else if (a === 'logout') {
            window.location.href = C.logouturl;
        } else if (a === 'redirect') {
            window.location.href = C.redirecturl;
        }
    }
});
</script>
JS;

    return $js;
}
