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
 * tool supporter external services.
 *
 * @package    tool_supporter
 * @copyright  2019 Benedikt Schneider, Klara Saary
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

$functions = [
    'local_course_templates_get_template_list' => [
        'classname'   => 'local_course_templates_external',
        'methodname'  => 'get_template_list',
        'classpath'   => 'local/course_templates/classes/externallib.php',
        'description' => 'Get the get_template_list in course',
        'type'        => 'read',
        'ajax'        => true,
    ],
    'local_course_templates_check_shortname' => array(
        'classname'   => 'local_course_templates_external',
        'methodname'  => 'check_shortname',
        'classpath'   => 'local/course_templates/classes/externallib.php',
        'description' => 'Check if course shortname is already taken.',
        'type'        => 'read',
        'ajax'        => true
    ),
    'local_course_templates_save_course' => array(
        'classname'   => 'local_course_templates_external',
        'methodname'  => 'save_course',
        'classpath'   => 'local/course_templates/classes/externallib.php',
        'description' => 'Save course.',
        'type'        => 'read',
        'ajax'        => true
    ),
];