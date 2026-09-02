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
 * Admin setting: searchable multi-select.
 *
 * @package    local_contentprotection
 * @copyright  2026 aziznrrn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


namespace local_contentprotection;


/**
 * Searchable multi-select admin setting for picking courses or categories by name.
 *
 * Extends the core multiselect setting (keeps its array<->comma save/load and the
 * form sentinel) and only overrides rendering to add a "search by name" filter box.
 * Choices are loaded lazily so the options query runs only when this setting is
 * actually rendered/saved, not on every admin tree build.
 */
class setting_searchmultiselect extends \admin_setting_configmultiselect {
    /** @var string 'course' or 'category'. */
    protected $listtype;

    /** @var bool choices already loaded. */
    protected $choicesloaded = false;

    /**
     * Constructor.
     *
     * @param string $name
     * @param string $visiblename
     * @param string $description
     * @param array $defaultsetting
     * @param string $listtype 'course' or 'category'
     */
    public function __construct($name, $visiblename, $description, $defaultsetting, $listtype) {
        parent::__construct($name, $visiblename, $description, $defaultsetting, []);
        $this->listtype = $listtype;
    }

    /**
     * Lazy-load the option list the first time it is needed.
     *
     * @return bool
     */
    public function load_choices() {
        global $DB;

        if ($this->choicesloaded) {
            return true;
        }
        $this->choicesloaded = true;
        $this->choices = [];

        if ($this->listtype === 'course') {
            // Ponytail: fetches every course id/fullname. Fine at Badiklat scale; on sites with tens
            // of thousands of courses, switch to an AJAX course-selector form element.
            foreach (get_courses('all', 'c.fullname ASC', 'c.id, c.fullname, c.shortname') as $c) {
                if ($c->id == SITEID) {
                    continue;
                }
                $this->choices[(int) $c->id] = format_string($c->fullname) . ' (' . format_string($c->shortname) . ')';
            }
        } else {
            // Ponytail: direct query on course_categories — avoids the deprecated/removed
            // core_course_category::make_categories_list() API in Moodle 4.5+.
            $cats = $DB->get_records('course_categories', null, 'sortorder ASC', 'id, name, path, depth');
            foreach ($cats as $cat) {
                $indent = str_repeat('— ', max(0, (int) $cat->depth - 1));
                $this->choices[(int) $cat->id] = $indent . format_string($cat->name);
            }
        }

        return true;
    }

    /**
     * Render a searchable multi-select.
     *
     * @param mixed $data
     * @param string $query
     * @return string
     */
    public function output_html($data, $query = '') {
        if (!$this->load_choices() || empty($this->choices)) {
            // Nothing to pick yet: fall back to a plain text field of IDs.
            $value = is_array($data) ? implode(',', $data) : (string) $data;
            $el = \html_writer::empty_tag('input', [
                'type' => 'text',
                'name' => $this->get_full_name(),
                'value' => $value,
                'class' => 'form-control',
            ]);
            return \format_admin_setting($this, $this->visiblename, $el, $this->description, true, '', '', $query);
        }

        if (!is_array($data)) {
            $data = ($data === null || $data === '') ? [] : explode(',', (string) $data);
        }
        $data = array_map('strval', $data);

        $id = $this->get_id();
        $name = $this->get_full_name();
        $searchid = $id . '_search';

        // Hidden sentinel so an empty selection still submits.
        $el = \html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $name . '[xxxxx]', 'value' => '1']);
        $el .= \html_writer::empty_tag('input', [
            'type' => 'text',
            'id' => $searchid,
            'autocomplete' => 'off',
            'placeholder' => get_string('search', 'core'),
            'class' => 'form-control',
            'style' => 'width:100%;margin-bottom:6px;box-sizing:border-box;',
        ]);

        $opts = '';
        foreach ($this->choices as $value => $label) {
            $attrs = ['value' => $value];
            if (in_array((string) $value, $data, true)) {
                $attrs['selected'] = 'selected';
            }
            $opts .= \html_writer::tag('option', $label, $attrs);
        }
        $el .= \html_writer::tag('select', $opts, [
            'id' => $id,
            'name' => $name . '[]',
            'multiple' => 'multiple',
            'size' => '12',
            'class' => 'form-control',
            'style' => 'width:100%;',
        ]);

        // Ponytail: vanilla-JS option filter; no AMD dependency, deterministic in admin pages.
        $js = '<script>(function(){var s=document.getElementById(' . json_encode($id) . '),'
            . 'q=document.getElementById(' . json_encode($searchid) . ');if(!s||!q){return;}'
            . 'q.addEventListener("input",function(){var t=q.value.toLowerCase();'
            . 'Array.prototype.forEach.call(s.options,function(o){'
            . 'o.style.display=(o.textContent||"").toLowerCase().indexOf(t)>-1?"":"none";});});})();</script>';
        $el .= $js;

        return \format_admin_setting($this, $this->visiblename, $el, $this->description, true, '', '', $query);
    }
}
