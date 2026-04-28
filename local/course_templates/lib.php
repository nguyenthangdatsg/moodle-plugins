<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Main library file.
 *
 * @package   local_course_templates
 * @copyright 2017 onwards, emeneo (www.emeneo.com)
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
use local_course_templates\coursetemplateslistform;
use local_course_templates\coursegeneralsettingform;
use local_course_templates\courseimagesettingform;

defined('MOODLE_INTERNAL') || die();

/*
function local_course_templates_extend_navigation(global_navigation $nav) {
    global $PAGE;
	
    // Include the CSS and JS files
    $PAGE->requires->css('/local/course_templates/css/bs-stepper.min.css');
    $PAGE->requires->js(new moodle_url('/local/course_templates/js/bs-stepper.min.js'));

    // Include any additional initialization JavaScript if necessary
    $PAGE->requires->js_init_code('
        document.addEventListener("DOMContentLoaded", function () {
            var stepper = new Stepper(document.querySelector("#step_createcourse"));
        });
    ');
}
*/

/**
 * Loads category specific settings in the navigation
 *
 * @param navigation_node $parentnode
 * @param context_coursecat $context
 *
 * @return navigation_node
 */
function local_course_templates_extend_navigation_category_settings($parentnode, $context) {
    $capabilities = array(
        'moodle/backup:backupcourse',
        'moodle/backup:userinfo',
        'moodle/restore:restorecourse',
        'moodle/restore:userinfo',
        'moodle/course:create',
        'moodle/site:approvecourse',
    );

    if (has_capability('local/course_templates:view', $context)
            && has_all_capabilities($capabilities, $context)
    ) {
        $parentnode->add(
            get_string('addcourse', 'local_course_templates'),
            new moodle_url('/local/course_templates/index.php', array('cateid' => $context->instanceid)),
            navigation_node::TYPE_SETTING,
            null,
            null,
            new pix_icon('t/add', get_string('addcourse', 'local_course_templates'))
        );
    };
}

function local_course_templates_display_step($currentStep = 1) {
    global $OUTPUT;

    $steps = [
        1 => get_string('choosetemplatebanner', 'local_course_templates'),
        2 => get_string('selectcategorybanner', 'local_course_templates'),
        3 => get_string('definesettingsbanner', 'local_course_templates'),
    ];

    $stepHtml = html_writer::start_div('bs-stepper');
    
    // Stepper Header
    $stepHtml .= html_writer::start_div('bs-stepper-header', ['role' => 'tablist']);
    
    $stepNumber = 1;
    foreach ($steps as $step => $label) {
        $isActive = ($currentStep == $step) ? ' active' : '';
        
        $stepHtml .= html_writer::start_div('step' . $isActive, ['data-target' => '#step-' . $step]);
        $stepHtml .= html_writer::start_tag('button', [
            'type' => 'button',
            'class' => 'step-trigger',
            'role' => 'tab',
            'aria-controls' => 'step-' . $step,
            'id' => 'step-' . $step . '-trigger',
            'disabled' => 'disabled'
        ]);
        $stepHtml .= html_writer::tag('span', $stepNumber++, ['class' => 'bs-stepper-circle']);
        $stepHtml .= html_writer::tag('span', $label, ['class' => 'bs-stepper-label']);
        $stepHtml .= html_writer::end_tag('button');
        $stepHtml .= html_writer::end_div();
        
        if ($step < count($steps)) {
            $stepHtml .= html_writer::div('', 'line');
        }
    }
    
    $stepHtml .= html_writer::end_div(); // End stepper-header
    $stepHtml .= html_writer::end_div(); // End bs-stepper
    
    return $stepHtml;
}


/**
 * Gets the list of templates.
 *
 * @return array
 *
 * @throws dml_exception
 */
function get_template_list() {
    global $DB;

    $namecategoryid = get_config('local_course_templates', 'namecategory');

    $sql = "select id, fullname from {course} where category = (select id from {course_categories} where id='$namecategoryid')";

    return $DB->get_records_sql($sql);
}

/**
 * Gets the form for the template list.
 *
 * @param int $cateid
 *
 * @return string
 *
 * @throws coding_exception
 * @throws dml_exception
 */
function get_template_list_form($cateid = null) {
    global $CFG, $USER;

    if (isset($cateid) && !empty($cateid)) {
        $cateid = (int) $cateid;

        $context = context_coursecat::instance($cateid);
    } else {
        $context = context_user::instance($USER->id);
    }

    $redirecturl = $CFG->wwwroot.'/local/course_templates/index.php?cateid=' . $cateid . '&step=2';

    $rows = get_template_list();

    $table = new html_table();
    $table->align = array('left');

    foreach ($rows as $row) {
        $data = array();

        $data[] = format_string($row->fullname, true, ['context' => $context]);

        $mform = new coursetemplateslistform($redirecturl . '&cid=' . $row->id, array('buttonid' => $row->id));

        // Turn on output buffering because MoodleQuickForm writes to the buffer directly.
        ob_start();
        $mform->display();
        $data[] = ob_get_clean();

        $table->data[] = $data;
    }

    return html_writer::table($table);
}

/**
 * Gets the form for the course categories.
 *
 * @param int $cid
 * @param int $cateid
 *
 * @return string
 *
 * @throws coding_exception
 * @throws dml_exception
 */
function get_course_general_setting_form($cid, $cateid = null) {
    global $CFG, $USER, $DB;

    $capabilities = array(
        'moodle/backup:backupcourse',
        'moodle/backup:userinfo',
        'moodle/restore:restorecourse',
        'moodle/restore:userinfo',
        'moodle/course:create',
        'moodle/site:approvecourse',
        'local/course_templates:view',
    );

    $course = $DB->get_record('course', ['id' => $cid]);

    $cateid = (int) $cateid ?? 1;

    $redirecturl = $CFG->wwwroot . '/local/course_templates/index.php?cateid=' . $cateid . '&step=3&cid=' . $cid;

    $rowsarray = \core_course_category::make_categories_list($capabilities);

    $categoriesarray = array();

    foreach ($rowsarray as $key => $row) {
        $categoriesarray[$key] = $row;
    }

    $mform = new coursegeneralsettingform(
        $redirecturl,
        array(
            'step'            => 2,
            'course'          => $course,
            'categoriesarray' => $categoriesarray,
            'defaultcategory' => $cateid,
        )
    );

    // Turn on output buffering because MoodleQuickForm writes to the buffer directly.
    ob_start();
    $mform->display();
    $data[] = ob_get_clean();

    $output = '';
    $table = new html_table();
    $table->align = array('left');

    $table->data[] = $data;

    $output .= html_writer::table($table);

    return json_encode(['setting_form' => $output]);
    //return $output;
}

function local_course_loading_icon(){
    $output = '';
    $output .= html_writer::start_div('loading', ['id' => 'loading-icon', 'class' => 'text-center my-4 hide']);
    $output .= html_writer::tag('i', '', ['class' => 'fa fa-spinner fa-spin fa-2x']);
    $output .= html_writer::end_div();
    return $output;
}

// Make sure that we are compatible with Moodle 3.6+.
if (!function_exists('require_all_capabilities')) {
    /**
     * A convenience function that tests has_capability for a list of capabilities, and displays an error if
     * the user does not have that capability.
     *
     * This is just a utility method that calls has_capability in a loop. Try to put
     * the capabilities that fewest users are likely to have first in the list for best
     * performance.
     *
     * @category access
     * @see has_capability()
     *
     * @param array $capabilities an array of capability names.
     * @param context $context the context to check the capability in. You normally get this with context_xxxx::instance().
     * @param int $userid A user id. By default (null) checks the permissions of the current user.
     * @param bool $doanything If false, ignore effect of admin role assignment
     * @param string $errormessage The error string to to user. Defaults to 'nopermissions'.
     * @param string $stringfile The language file to load the error string from. Defaults to 'error'.
     * @return void terminates with an error if the user does not have the given capability.
     */
    function require_all_capabilities(
        array $capabilities,
        context $context,
        $userid = null,
        $doanything = true,
        $errormessage = 'nopermissions',
        $stringfile = '')
    : void {
        foreach ($capabilities as $capability) {
            if (!has_capability($capability, $context, $userid, $doanything)) {
                throw new required_capability_exception($context, $capability, $errormessage, $stringfile);
            }
        }
    }
}

