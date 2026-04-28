<?php
// This file is part of the Studyplan plugin for Moodle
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
 * Model class for study plan
 * @package    block_learningpath
 * @copyright  2023 P.M. Kuipers
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_learningpath;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir.'/externallib.php');
require_once($CFG->libdir.'/filelib.php');
require_once($CFG->libdir.'/completionlib.php');
/**
 * Model class for study plan
 */
class learningpath {
    /**
     * Cache retrieved studyitems in this session
     * @var array */
    private static $cache = [];
    
    private $pagecache = [];

    /**
     * Holds database record
     * @var stdClass
     */
    private $r;
    /** @var int */
    private $id;
    /** @var aggregator */
    private $aggregator;

    /**
     * Hold context object once retrieved.
     * @var \context
     */
    private $context = null;
    /**
     * Cache lookup of linked users (saves queries).
     * @var int[]
     */
    private $linkeduserids = null;

    /**
     * Find record in database and return management object
     * Cache objects to avoid multiple creation events in one session.
     * @param int $id Id of database record
     */
    public static function find_by_id($id): self {
        if (!array_key_exists($id, self::$cache)) {
            self::$cache[$id] = new self($id);
        }
        return self::$cache[$id];
    }

    /**
     * Find all studyplans for a given user
     * @param int $userid Id of the user to search for
     * @return studyplan[]
     */
    public static function find_for_user($userid): array {
        global $DB;

        $sql = "SELECT ll.id FROM {local_learningpath} ll
                INNER JOIN {local_learningpath_cohorts} llc ON llc.lpt_id = ll.id
                INNER JOIN {cohort_members} cm ON llc.cohort_id = cm.cohortid
                INNER JOIN {user} u ON cm.userid = u.id
                WHERE cm.userid = :userid AND ll.published = 1";
        $cohortplanids = $DB->get_fieldset_sql($sql, ['userid' => $userid]);

        $sql = "SELECT ll.id FROM {local_learningpath} ll
                INNER JOIN {local_learningpath_users} llu ON llu.lpt_id = ll.id
                INNER JOIN {user} u ON llu.u_id = u.id
                WHERE llu.u_id = :userid AND ll.published = 1";
        $userplanids = $DB->get_fieldset_sql($sql, ['userid' => $userid]);

        $plans = [];
        foreach ($cohortplanids as $id) {
            //$plans[$id] = self::find_by_id($id);
            $plans[$id] = $id;
        }
        foreach ($userplanids as $id) {
            if (!array_key_exists($id, $plans)) {
                //$plans[$id] = self::find_by_id($id);
                $plans[$id] = $id;
            }
        }

        return $plans;
    }

    /**
     * Check if a given user has associated studyplans
     * @param int $userid Id of the user to search for
     */
    public static function exist_for_user($userid): bool {
        global $DB;
        $count = 0;
        $sql = "SELECT COUNT(ll.id) FROM {local_learningpath} ll
                INNER JOIN {local_learningpath_cohorts} llc ON llc.lpt_id = ll.id
                INNER JOIN {cohort_members} cm ON llc.cohort_id = cm.cohortid
                INNER JOIN {user} u ON cm.userid = u.id
                WHERE cm.userid = :userid  AND u.deleted != 1";
        $count += $DB->count_records_sql($sql, ['userid' => $userid]);

        $sql = "SELECT COUNT(ll.id) FROM {local_learningpath} ll
                INNER JOIN {local_learningpath_users} llu ON llu.lpt_id = ll.id
                INNER JOIN {user} u ON llu.u_id = u.id
                WHERE llu.u_id = :userid AND u.deleted != 1";
        $count += $DB->count_records_sql($sql, ['userid' => $userid]);

        return ($count > 0);
    }
    
    public static function progress_of_user($userid, $learningpathId) {
        global $DB;
        $count = $progress = 0;

        // Only get required lines
        $lines = $DB->get_records('local_learningpath_lines', ['lpt_id' => $learningpathId, 'required' => 1]);
        $count = count($lines);
        
        if ($count === 0) {
            return 0;
        }

        $progress = 0;

        foreach ($lines as $line) {
            if (!empty($line->course_id)) {
                // Check if course is fully completed (100%)
                if (self::is_course_complete($line->course_id, $userid)) {
                    $progress += 1;
                }
            } elseif (!empty($line->module_id)) {
                // Check if module is completed
                if (self::is_module_complete($line->module_id, $userid)) {
                    $progress += 1;
                }
            } elseif (!empty($line->catalogue_id)) {
                // Check if catalogue is completed
                if (self::is_catalogue_complete($line->catalogue_id, $userid)) {
                    $progress += 1;
                }
            }
        }
        
        if ($count === 0) {
            return 0;
        }
        
        return round($progress / $count * 100);
    }
    
    /**
     * Check if a course is fully completed by a user (public)
     * @param int $courseid
     * @param int $userid
     * @return bool
     */
    public static function is_course_complete($courseid, $userid) {
        global $DB;
        
        $course = $DB->get_record('course', ['id' => $courseid]);
        if (!$course) {
            return false;
        }
        
        // Check if course has completion enabled
        if (empty($course->enablecompletion)) {
            return false;
        }
        
        // Check if user has completed the course using Moodle's completion API
        $completion = new \completion_info($course);
        return $completion->is_course_complete($userid);
    }
    
    /**
     * Check if a module (activity) is completed by a user (public)
     * @param int $moduleid Course module ID
     * @param int $userid
     * @return bool
     */
    public static function is_module_complete($moduleid, $userid) {
        global $DB;
        
        $cm = $DB->get_record('course_modules', ['id' => $moduleid]);
        if (!$cm) {
            return false;
        }
        
        if (empty($cm->completion)) {
            return false;
        }
        
        $completion = new \completion_info(get_course($cm->course));
        $completiondata = $completion->get_data($cm, false, $userid);
        
        return ($completiondata->completionstate == COMPLETION_COMPLETE ||
                $completiondata->completionstate == COMPLETION_COMPLETE_PASS);
    }
    
    /**
     * Check if a catalogue item is completed by a user
     * @param int $catalogueid
     * @param int $userid
     * @return bool
     */
    private static function is_catalogue_complete($catalogueid, $userid) {
        global $DB;
        
        // Get courses linked to this catalogue
        $courses = $DB->get_records_sql("
            SELECT c.id 
            FROM {course} c
            JOIN {customfield_field} cf ON cf.shortname = 'code'
            JOIN {customfield_data} cd ON cd.fieldid = cf.id AND cd.instanceid = c.id
            WHERE cd.value = :catalogueid
        ", ['catalogueid' => $catalogueid]);
        
        if (empty($courses)) {
            return false;
        }
        
        // Check if user has completed any course linked to this catalogue
        foreach ($courses as $course) {
            if (self::is_course_complete($course->id, $userid)) {
                return true;
            }
        }
        
        return false;
    }
    
    public static function get_course_progress($courseid, $userid) {
        global $DB;
        
        $course = $DB->get_record('course', ['id' => $courseid]);
        if (!$course || empty($course->enablecompletion)) {
            return 0.0;
        }
        
        $total = $DB->count_records('course_modules', [
            'course' => $courseid,
            'deletioninprogress' => 0,
            'completion' => 1
        ]);
        
        if ($total === 0) {
            $total = $DB->count_records('course_modules', [
                'course' => $courseid,
                'deletioninprogress' => 0
            ]);
        }
        
        if ($total === 0) {
            return 0.0;
        }
        
        $completed = $DB->count_records_sql("
            SELECT COUNT(DISTINCT cmc.coursemoduleid) 
            FROM {course_modules_completion} cmc
            JOIN {course_modules} cm ON cm.id = cmc.coursemoduleid
            WHERE cm.course = ? 
            AND cmc.userid = ? 
            AND cmc.completionstate IN (1, 2)
        ", [$courseid, $userid]);
        
        return $completed / $total;
    }
    
    public static function get_module_progress($moduleid, $userid) {
        global $DB;
        
        $cm = $DB->get_record('course_modules', ['id' => $moduleid]);
        if (!$cm || empty($cm->completion)) {
            return 0.0;
        }
        
        $completion = $DB->get_record('course_modules_completion', [
            'coursemoduleid' => $moduleid,
            'userid' => $userid
        ]);
        
        if ($completion && in_array($completion->completionstate, [1, 2])) {
            return 1.0;
        }
        
        return 0.0;
    }
    
    public static function get_catalogue_progress($catalogueid, $userid) {
        global $DB;
        
        $items = $DB->get_records('local_catalogue_courses', ['catalogue_id' => $catalogueid]);
        if (empty($items)) {
            return 1.0;
        }
        
        $total = count($items);
        $completed = 0;
        
        foreach ($items as $item) {
            $comp = $DB->get_record('course_completions', [
                'userid' => $userid,
                'course' => $item->course_id
            ]);
            if ($comp && $comp->timecompleted) {
                $completed++;
            }
        }
        
        return $completed / $total;
    }
}