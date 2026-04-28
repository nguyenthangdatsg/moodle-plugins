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
 * The Wunderbyte table class is an extension of the tablelib table_sql class.
 *
 * @package local_wunderbyte_table
 * @copyright 2023 Wunderbyte Gmbh <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
// phpcs:ignoreFile

namespace local_catalogue;

defined('MOODLE_INTERNAL') || die();

use local_wunderbyte_table\output\table;
use local_wunderbyte_table\wunderbyte_table;
use stdClass;
use html_writer;
require_once($CFG->dirroot . '/local/catalogue/lib.php');

/**
 * Wunderbyte table demo class.
 */
class index_table extends wunderbyte_table {
    public function col_type($values) {
        $type = type_of_course();
        $type = $type[$values->type] ?? 'N/A';
        return html_writer::tag('span', $type, ['class' => 'badge badge-secondary']);
    }

    public function col_image($values) {
        $imageurl = get_course_image_url($values->id);
        return $imageurl;
    }

    public function col_viewdetail($values) {
        global $OUTPUT;
        $data[] = [
            'class' => 'btn btn-secondary w-100',
            'href' => '#',
            'role'=> 'button',
            'iclass' => '',
            'arialabel' => '',
            'title' => get_string('detail', 'local_catalogue'),
            'label' => get_string('viewdetail', 'local_catalogue'),
            'id' => $values->id.'-'.$this->uniqueid,
            'name' => $this->uniqueid.'-'.$values->id,
            'formname' => 'local_catalogue\\form\\detail_form',
            'nomodal' => true,
            'data' => [
                'id' => $values->id,
                'component' => 'local_catalogue',
                'titlestring' => 'detailcourse',
                'submitbuttonstring' => 'submit',
            ]
        ];

        table::transform_actionbuttons_array($data);

        return $OUTPUT->render_from_template('local_wunderbyte_table/component_actionbutton', ['showactionbuttons' => $data]);
    }
/* 
    public function col_category($values) {
        global $DB;
        $category = $DB->get_record('local_catalogue_categories', array('id' => $values->category_id));
        return $category->name;
    }

    public function col_course($values) {
        global $OUTPUT;
    
        // Image placeholder (you can pull from a course image field if available)
        $imageurl = new \moodle_url('/local/catalogue/default_course.png'); // Update with your actual image field
    
        // Course name
        $title = html_writer::tag('h5', format_string($values->name), ['class' => 'card-title mt-2 mb-1']);
    
        // Instructor
        $teacher = html_writer::tag('div',
            $OUTPUT->pix_icon('i/user', '') . ' ' . format_string($values->teacher ?? 'Unknown'),
            ['class' => 'small text-muted']
        );
    
        // Time
        $time = html_writer::tag('div',
            $OUTPUT->pix_icon('i/calendar', '') . ' ' . format_string($values->time ?? 'TBD'),
            ['class' => 'small text-muted']
        );
    
        // Room
        $room = html_writer::tag('div',
            $OUTPUT->pix_icon('i/location', '') . ' ' . format_string(type_of_course()[$values->type] ?? 'N/A'),
            ['class' => 'small text-muted']
        );
    
        // Slots
        $slots = html_writer::tag('div',
            $OUTPUT->pix_icon('i/group', '') . ' ' . ($values->slots ?? '0') . ' / Unlimited',
            ['class' => 'text-success mt-2']
        );
    
        // Price
        $price = html_writer::tag('div', format_float($values->price ?? 0, 2) . ' EUR', ['class' => 'h5 mt-2 mb-2']);
    
        // Add to cart button (dummy example)
        $button = html_writer::tag('button', get_string('detail', 'local_catalogue'), [
            'class' => 'btn btn-primary w-100',
            'type' => 'button'
        ]);
    
        // Combine all content
        $body = html_writer::tag('div', $title . $teacher . $time . $room . $slots . $price . $button, ['class' => 'card-body']);
    
        // Final card
        $card = html_writer::tag('div', $img . $body, ['class' => 'card shadow-sm']);
    
        return $card;
    }
    */
}
