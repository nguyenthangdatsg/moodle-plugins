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
 * The definition of the plugin's 'list categories' form.
 *
 * @package     local_course_templates
 * @copyright   2022 Andrew Caya <andrewscaya@yahoo.ca>
 * @author      Andrew Caya
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * The create_course_form class.
 *
 * This class is this plugin's 'list categories' form.
 */
class createcourseform extends moodleform {

    /**
     * Array that contains the visible and hidden categories to choose from.
     *
     * @var array
     */
    protected $categoriesarray = array();

    /**
     * Variable that contains the default category id.
     *
     * @var int
     */
    protected $defaultcategory;

    /**
     * The form's main definition method.
     *
     * @throws \coding_exception
     */
    protected function definition() {
		global $CFG;
        $mform = $this->_form;

        $this->_form->disable_form_change_checker();

        //$course = isset($this->_customdata['course']) ? $this->_customdata['course'] : '';

        if (isset($this->_customdata['categoriesarray'])) {
            $this->set_categories_array($this->_customdata['categoriesarray']);
        } else {
            return;
        }

        if (isset($this->_customdata['defaultcategory'])) {
            $this->set_default_category($this->_customdata['defaultcategory']);
        } else {
            return;
        }

        $mform->addElement('hidden', 'cid', null, ['id' => 'id_cid'] );
        $mform->setType('cid', PARAM_INT);

        $mform->addElement('hidden', 'success_returnurl', null, ['id' => 'success_returnurl'] );
        $mform->setType('success_returnurl', PARAM_TEXT);
        $mform->setDefault('success_returnurl', $CFG->wwwroot);

        $mform->addElement('hidden', 'jump_to', null, ['id' => 'jump_to']);
        $mform->setType('jump_to', PARAM_INT);
        $mform->setDefault('jump_to', get_config('local_course_templates')->jump_to);

        $mform->addElement('html', '<div class="bs-stepper-content">');

            // Start a div with a class
            $mform->addElement('html', '<div id="step-1" class="content active" role="tabpanel">');
                $this->step_select_templates($mform);   
            $mform->addElement('html', '</div>');

            $mform->addElement('html', '<div id="step-2" class="content" role="tabpanel">');
                $this->step_generalsetting($mform);
            $mform->addElement('html', '</div>');

            // When there are two elements, we need a group.
            $mform->addElement('html', '<div id="step-3" class="content" role="tabpanel">');
                $this->step_select_course_image($mform);
            $mform->addElement('html', '</div>');
        
        $mform->addElement('html', '</div>');
    }

    /**
     * Gets the categories array (form's custom data).
     *
     * @return array
     */
    public function get_categories_array() {
        return $this->categoriesarray;
    }

    /**
     * Sets the categories array (form's custom data).
     *
     * @param array $categoriesarray
     *
     * @return array
     */
    public function set_categories_array(array $categoriesarray) {
        $this->categoriesarray = $categoriesarray;

        return $this->categoriesarray;
    }

    /**
     * Gets the default category id (form's custom data).
     *
     * @return int
     */
    public function get_default_category() {
        return $this->defaultcategory;
    }

    /**
     * Sets the default category id (form's custom data).
     *
     * @param int $defaultcategory
     *
     * @return int
     */
    public function set_default_category($defaultcategory) {
        $this->defaultcategory = $defaultcategory;

        return $this->defaultcategory;
    }

    /**
     * Gets the default select template step 1.
     *
     * @return int
     */
    public function step_select_templates($mform) {
        $mform->addElement('html', '<div id="course-templates"></div>');
        //$mform->addElement('button', 'next', get_string('next'), array('class' => '', 'onclick' => 'stepper.next()'));
        return $mform;
    }

    /**
     * Gets the general setting template step 2.
     *
     * @return int
     */
    public function step_generalsetting($mform) {
        $mform->addElement('text', 'name', get_string('coursename', 'local_course_templates'), ['size' => '64']);
        $mform->addHelpButton('name', 'fullnamecourse');
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->setDefault('name', isset($course->fullname) ? $course->fullname : '');
        $mform->addElement('html','<div class="form-control-feedback invalid-feedback" id="id_error_coursefullname"></div>');

        $mform->addElement('text', 'shortname', get_string('shortnamecourse'), ['maxlength' => '100', 'size' => '20']);
        $mform->addHelpButton('shortname', 'shortnamecourse');
        $mform->addRule('shortname', get_string('missingshortname'), 'required', null, 'client');
        $mform->setType('shortname', PARAM_TEXT);
        $mform->addElement('html','<div class="form-control-feedback invalid-feedback" id="id_error_shortname"></div>');
/*
        $choices = array();
        $choices['0'] = get_string('hide');
        $choices['1'] = get_string('show');
        $mform->addElement('select', 'visible', get_string('coursevisibility'), $choices);
        $mform->addHelpButton('visible', 'coursevisibility');
        $mform->setDefault('visible', $course->visible);

        $mform->addElement('date_time_selector', 'startdate', get_string('startdate'));
        $mform->addHelpButton('startdate', 'startdate');
        $date = (new \DateTime())->setTimestamp(usergetmidnight(time()));
        $date->modify('+1 day');
        $mform->setDefault('startdate', $date->getTimestamp());

        $mform->addElement('date_time_selector', 'enddate', get_string('enddate'), array('optional' => true));
        $mform->addHelpButton('enddate', 'enddate');
*/
        $options = array(
            'multiple' => false,
            'class' => 'categoryid'
        );

        $categorieslistraw = $this->get_categories_array();
        $defaultcategory = $this->get_default_category();
        $categorieslistdefault = array_intersect_key($categorieslistraw, array_flip([$defaultcategory]));

        // Make sure that the default category was found, before unsetting it in the original array.
        if (isset($categorieslistdefault[$defaultcategory])) {
            unset($categorieslistraw[$defaultcategory]);
        }

        $categorieslist = $categorieslistdefault + $categorieslistraw;

        $mform->addElement(
            'autocomplete',
            'categoryid',
            get_string('selectcategorybanner', 'local_course_templates'),
            $categorieslist,
            $options
        );

        $mform->addRule('categoryid', get_string('requiredelement', 'form'), 'required', null, 'client');
        $mform->addRule('categoryid', get_string('requiredelement', 'form'), 'required', null, 'server');

        // Adding course description 
        $mform->addElement('editor', 'course_description', get_string('coursedescription', 'local_course_templates'), []);
        $mform->setType('course_description', PARAM_RAW);
        //$mform->setDefault('course_description', ['text' => isset($course->summary) ? $course->summary : '', 'format' => FORMAT_HTML]);

        $buttonarray = array();
        $buttonarray[] = &$mform->createElement(
            'button',
            'previous',
            get_string('previous'),
            array('id' => 'backtotemplate')
        );
        $buttonarray[] = &$mform->createElement(
            'button',
            'next',
            get_string('next'),
            array('id' => 'nexttoselectimage')
        );
        $mform->addGroup($buttonarray, 'buttonar', '', array(' '), false);
        return $mform;
    }

    /**
     * Gets the default select course image step 3.
     *
     * @return int
     */
    public function step_select_course_image($mform) {
        $mform->addElement('html', '<div class="row course-template">');

        $mform->addElement('html', '<div class="col-md-5 text-center">');
        $mform->addElement('html', '<h3 class="title mb-4">'.get_string('courseimage', 'local_course_templates').'</h3>');
    
        // Search Image Button
        $mform->addElement('html', '<div class="form-group">');
        //$mform->addElement('html', '<button type="button" class="btn btn-primary large-button" id="searchImageBtn">' . get_string('searchimage', 'local_course_templates') . '</button>');
         // Add a file picker element.
        $mform->addElement('filepicker', 'imagefile', get_string('searchimage', 'local_course_templates'), null, [
            'accepted_types' => ['image'], // Restrict to images only.
            'maxbytes' => 10485760,       // 10 MB limit.
        ]);
        $mform->addElement('html', '</div>');

        //$mform->addElement('html', '<span>'.get_string('or', 'local_course_templates').'</span>');
    
        // Upload Image Button
        //$mform->addElement('html', '<div class="form-group">');
        //$mform->addElement('html', '<input type="file" class="form-control-file btn-lg" id="uploadImageBtn" name="course_image">');
        //$mform->addElement('html', '</div>');

        $mform->addElement('html', '</div>');

        $mform->addElement('html', '<div class="col-md-7">');
        $mform->addElement('html', '<h3 class="title mb-4">'.get_string('preview').'</h3>');
        // Preview Image
        $mform->addElement('html', '<div class="view-part">');
        $mform->addElement('html', '<img id="imagePreview" src="#" alt="Image Preview" class="img-fluid rounded-14" />');
        $mform->addElement('html', '</div>');
        $mform->addElement('html', '</div>');

        $mform->addElement('html', '</div>');
    
        $mform->addElement('html', '<div class="text-center">');
        $mform->addElement('html','<div class="form-control-feedback invalid-feedback" id="id_error_savecourse"></div>');
        // Buttons Group
        $buttonarray = array();
        $buttonarray[] = &$mform->createElement('button', 'previous', get_string('previous'), array('onclick' => 'stepper.previous()'));
        $buttonarray[] = &$mform->createElement('button', 'save', get_string('save'), array('id'=>'savetocourse'));
        $mform->addGroup($buttonarray, 'buttonar', '', array(' '), false);
        $mform->addElement('html', '</div>');

        return $mform;
    }
    
}
