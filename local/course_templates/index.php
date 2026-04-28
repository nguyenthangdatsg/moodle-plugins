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
 * Index file.
 *
 * @package   local_course_templates
 * @copyright 2017 onwards, emeneo (www.emeneo.com)
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(dirname(__FILE__) . '/../../config.php');
require_once('lib.php');
require_once('createcourseform.php');

require_login();

global $CFG, $DB, $USER, $PAGE, $OUTPUT;

$step = optional_param('step', 0, PARAM_INT);
$cid = optional_param('cid', 0, PARAM_INT);
$coursestatus = optional_param('status', 0, PARAM_INT);
$courseid = optional_param('courseid', 0, PARAM_INT);
$cateid = optional_param('cateid', $CFG->defaultrequestcategory, PARAM_INT);

$params = array();
$userid = $USER->id;  // Owner of the page.

if (isset($cateid) && !empty($cateid)) {
    $context = context_coursecat::instance($cateid);
} else {
    $context = context_user::instance($userid);
}

$capabilities = array(
    'moodle/backup:backupcourse',
    'moodle/backup:userinfo',
    'moodle/restore:restorecourse',
    'moodle/restore:userinfo',
    'moodle/course:create',
    'moodle/site:approvecourse',
);

require_capability('local/course_templates:view', $context);
require_all_capabilities($capabilities, $context);

$header = fullname($USER);

$PAGE->set_context($context);
$PAGE->set_url('/local/course_templates/index.php', $params);
$PAGE->requires->js(new moodle_url('/local/course_templates/js/bs-stepper.min.js'), true);
$PAGE->requires->js(new moodle_url('/local/course_templates/js/process.js'), true);
$PAGE->requires->js_call_amd('local_course_templates/index', 'init');

$PAGE->requires->css(new moodle_url('/local/course_templates/css/bs-stepper.min.css'));
$PAGE->requires->css(new moodle_url('/local/course_templates/css/throbber.css'));
$PAGE->requires->css(new moodle_url('/local/course_templates/styles.css'));
$PAGE->set_pagelayout('standard');

$PAGE->set_title(get_string('createcoursefromtemplate', 'local_course_templates'));
$PAGE->set_heading($header);

$rowsarray = \core_course_category::make_categories_list($capabilities);

$categoriesarray = array();
foreach ($rowsarray as $key => $row) {
    $categoriesarray[$key] = $row;
}

$mform = new createcourseform(null, [
    'categoriesarray' => $categoriesarray,
    'defaultcategory' => $cateid,
]);

// Output page header
echo $OUTPUT->header();

echo html_writer::start_div('step_createcourse', ['class' => 'bs-stepper']);

echo local_course_templates_display_step();
echo local_course_loading_icon();
$mform->display();

echo html_writer::end_div();

// Output page footer
echo $OUTPUT->footer();