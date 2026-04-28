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
 * This plugin serves as a database and plan for all learning activities in the organization,
 * where such activities are organized for a more structured learning program.
 * @package    local_catalogue
 * @copyright  3i Logic<lms@3ilogic.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL
 * @author     Azmat Ullah <azmat@3ilogic.com>
 */
namespace local_catalogue\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;

use context;
use context_system;
use core_form\dynamic_form;
use local_wunderbyte_table\wunderbyte_table;
use moodle_url;
use stdClass;
use html_writer;
/**
 * Defines the learning path form.
 */
class detail_form extends dynamic_form {

    /**
     * {@inheritdoc}
     * @see moodleform::definition()
     */
    public function definition() {
        global $OUTPUT, $DB;

        $mform = $this->_form;

        $customdata = $this->_customdata;
        $ajaxformdata = $this->_ajaxformdata;

        $data = $ajaxformdata ?? $customdata;
        $course = $DB->get_record('local_catalogue_courses', ['id' => $data['id']]);

        // If we open an existing campaign, we need to save the id right away.
        if (!empty($ajaxformdata['id'])) {
            $mform->addElement('hidden', 'id', $ajaxformdata['id']);
        }

        // Display course details with all columns.
        $mform->addElement('html', $OUTPUT->box_start('generalbox boxaligncenter boxwidthwide'));
        $mform->addElement('html', '<h3>' . get_string('coursedetail', 'local_catalogue') . '</h3>');
        $mform->addElement('html', '<p><strong>' . get_string('coursename', 'local_catalogue') . ':</strong> ' . $course->name . '</p>');
        $mform->addElement('html', '<p><strong>' . get_string('coursecode', 'local_catalogue') . ':</strong> ' . $course->code . '</p>');
        $mform->addElement('html', '<p><strong>' . get_string('description', 'local_catalogue') . ':</strong> ' . $course->description . '</p>');
        $mform->addElement('html', $OUTPUT->box_end());

        // Fetch and display list of courses with the same custom field code.
        // First, get the course custom code.
        $customcode = $course->code ?? null;

        if (!empty($customcode)) {
            // Fetch courses that have the same customfield value (JOIN with customfield_data).
            $sql = "SELECT c.*
                    FROM {course} c
                    JOIN {customfield_data} d ON d.instanceid = c.id
                    JOIN {customfield_field} f ON f.id = d.fieldid
                    WHERE f.shortname = :shortname
                    AND d.value = :value";
            $params = [
                'shortname' => 'code', // The shortname of your custom field (confirm this in your site).
                'value' => $customcode
            ];

            $relatedcourses = $DB->get_records_sql($sql, $params);

            if (!empty($relatedcourses)) {
                $mform->addElement('html', $OUTPUT->box_start('generalbox boxaligncenter boxwidthwide'));
                $mform->addElement('html', '<h3>' . get_string('relatedcourses', 'local_catalogue') . '</h3>');
            
                // Start table with Bootstrap styling.
                $mform->addElement('html', '<div class="table-responsive">');
                $mform->addElement('html', '<table class="table table-striped table-bordered">');
                $mform->addElement('html', '<thead>');
                $mform->addElement('html', '<tr>');
                $mform->addElement('html', '<th>' . get_string('fullname') . '</th>');
                $mform->addElement('html', '<th>' . get_string('shortname') . '</th>');
                $mform->addElement('html', '<th>' . get_string('startdate') . '</th>');
                $mform->addElement('html', '<th>' . get_string('enddate') . '</th>');
                $mform->addElement('html', '<th>' . get_string('url') . '</th>');
                $mform->addElement('html', '</tr>');
                $mform->addElement('html', '</thead>');
                $mform->addElement('html', '<tbody>');
            
                foreach ($relatedcourses as $relatedcourse) {
                    $courselink = new moodle_url('/course/view.php', ['id' => $relatedcourse->id]);
            
                    $startdate = $relatedcourse->startdate ? userdate($relatedcourse->startdate) : '-';
                    $enddate = $relatedcourse->enddate ? userdate($relatedcourse->enddate) : '-';
            
                    $mform->addElement('html', '<tr>');
                    $mform->addElement('html', '<td>' . format_string($relatedcourse->fullname) . '</td>');
                    $mform->addElement('html', '<td>' . format_string($relatedcourse->shortname) . '</td>');
                    $mform->addElement('html', '<td>' . $startdate . '</td>');
                    $mform->addElement('html', '<td>' . $enddate . '</td>');
                    $mform->addElement('html', '<td><a href="' . $courselink . '" target="_blank">' . get_string('view') . '</a></td>');
                    $mform->addElement('html', '</tr>');
                }
            
                $mform->addElement('html', '</tbody>');
                $mform->addElement('html', '</table>');
                $mform->addElement('html', '</div>'); // Close table-responsive div
                $mform->addElement('html', $OUTPUT->box_end());
            } else {
                $mform->addElement('html', $OUTPUT->box_start('generalbox boxaligncenter boxwidthwide'));
                $mform->addElement('html', '<h3>' . get_string('nocoursefound', 'local_catalogue') . '</h3>');
                $mform->addElement('html', $OUTPUT->box_end());
            }            

            $mform->disable_form_change_checker();
        }
    } 
    public function process_dynamic_submission() {
        $data = parent::get_data();

        $newdata = new stdClass();
        return $newdata;
    }

    public function set_data_for_dynamic_submission(): void {
        $data = (object)$this->_ajaxformdata;
        /*
        if (!empty($data->encodedtable)) {
            $encodedtable = $data->encodedtable;
            $table = wunderbyte_table::instantiate_from_tablecache_hash($encodedtable);
        }
        */

        $this->set_data($data);
    }

    /**
     * Campaings validation.
     *
     * @param array $data
     * @param array $files
     * @return array
     *
     */
    public function validation($data, $files) {
        $errors = [];
        return $errors;
    }

    /**
     * Get page URL for dynamic submission.
     * @return moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): moodle_url {
        return new moodle_url('/local/catalogue/index.php');
    }

    /**
     * Get context for dynamic submission.
     * @return context
     */
    protected function get_context_for_dynamic_submission(): context {
        return context_system::instance();
    }

    /**
     * Check access for dynamic submission.
     * @return void
     */
    protected function check_access_for_dynamic_submission(): void {
        // Perhaps we will need a specific campaigns capability.
        require_capability('local/wunderbyte_table:canedittable', context_system::instance());
    }
}