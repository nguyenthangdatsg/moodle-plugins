<?php
require_once("$CFG->libdir/externallib.php");
require_once($CFG->dirroot . "/local/course_templates/lib.php");

class local_course_templates_external extends external_api {

    // Define the function parameters.
    public static function get_template_list_parameters() {
        return new external_function_parameters([]);
    }

    // The function itself.
    public static function get_template_list() {
        global $DB, $CFG;

        $params = self::validate_parameters(self::get_template_list_parameters(), []);

        $templates = get_template_list();

        $coursesTemplates = [];
        foreach ($templates as $template) {
            //$context = \context_course::instance($template->id);

            $course = get_course($template->id);
            
            $imageurl = \core_course\external\course_summary_exporter::get_course_image($course);

            // Fallback to default image.
            if (!$imageurl) {
                $imageurl = 'https://dummyimage.com/250x250';
            }

            $coursesTemplates[] = [
                'id' => $template->id,
                'fullname' => $template->fullname, // Use fullname field.
                'summary' => $course->summary,
                'imageurl' => $imageurl,
                'link' => (new moodle_url('/course/view.php', ['id' => $template->id]))->out(),
            ];
        }

        return [
            'templates' => $coursesTemplates,
        ];
    }

    // Define the return values.
    public static function get_template_list_returns() {
        return new external_single_structure(
            array(
                'templates' => new external_multiple_structure(
                    new external_single_structure(
                        array(
                            'id' => new external_value(PARAM_INT, 'Course ID'),
                            'fullname' => new external_value(PARAM_TEXT, 'Course full name'),
                            'summary' => new external_value(PARAM_RAW, 'Course summary'),
                            'imageurl' => new external_value(PARAM_URL, 'Course image URL'),
                            'link' => new external_value(PARAM_URL, 'Course link'),
                        )
                    )
                )
            )
        );
    }
    
    public static function check_shortname_parameters() {
        return new external_function_parameters(
            array('shortname' => new external_value(PARAM_TEXT, 'The short name to check'))
        );
    }

    public static function check_shortname($shortname) {
        global $DB;
        $course = $DB->get_record('course', array('shortname' => $shortname), '*', IGNORE_MULTIPLE);
        $message = '';
        if (!empty($course)) {
            $message = get_string('shortnametaken', '', $course->fullname);
        }

        return ['message' => $message];
    }

    public static function check_shortname_returns() {
        return new external_single_structure(
            array('message' => new external_value(PARAM_TEXT, 'Whether the short name is taken'))
        );
    }

    public static function save_course_parameters() {
        return new external_function_parameters(
            array(
                'fullname' => new external_value(PARAM_TEXT, 'The full name of course'),
                'shortname' => new external_value(PARAM_TEXT, 'The short name of course'),
                'categoryid' => new external_value(PARAM_INT, 'The category id of course'),
                'cid' => new external_value(PARAM_INT, 'The restored courseid of course')
            )
        );
    }

    public static function save_course($fullname, $shortname, $categoryid, $courseid) {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/course/externallib.php');
        require_once($CFG->dirroot . '/course/format/lib.php');

        
        if (isset($categoryid) && !empty($categoryid)) {
            $context = context_coursecat::instance($categoryid);
        } else {
            $context = context_user::instance($USER->id);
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

        $options = array(
            array('name' => 'blocks', 'value' => 1),
            array('name' => 'activities', 'value' => 1),
            array('name' => 'filters', 'value' => 1),
            array('name' => 'users', 'value' => 1)
        );
        $visible = 1;
        if (!$fullname || !$shortname || !$categoryid || !$courseid) {
            exit(json_encode(array('status' => 2, 'id' => $courseid, 'cateid' => $categoryid)));
        }

        $externalobj = new core_course_external();

        try {
            $sections = $DB->get_records('course_sections', array('course' => $courseid), 'section');

            foreach ($sections as $section) {
                if (isset($section->name) && clean_param($section->name, PARAM_CLEANHTML) === '') {
                    course_get_format($section->course)->inplace_editable_update_section_name($section, 'sectionname', null);

                    $section->name = null;
                    $DB->update_record('course_sections', $section);
                }
            }

            $res = $externalobj->duplicate_course($courseid, $fullname, $shortname, $categoryid, $visible, $options);
        } catch (moodle_exception $e) {
            return [
                    'status' => 0,
                    'courseid' => 0,
                    'message' => $e->getMessage()
            ];
        }

        return [
            'status' => 1,
            'courseid' => $res['id'],
            'message' => get_string('createsuccess', 'local_course_templates')
        ];
    }

    public static function save_course_returns() {
        return new external_single_structure(
            array(
                'status' => new external_value( PARAM_INT, 'Return api calling status.' ),
                'courseid' => new external_value( PARAM_INT, 'Return creating courseid.' ),
                'message' => new external_value(PARAM_TEXT, 'Whether the short name is taken')
            )
        );
    }
}
