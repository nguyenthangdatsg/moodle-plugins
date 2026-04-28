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
 * Summary renderable.
 *
 * @package    local_catalogue
 * @copyright  2016 Frédéric Massart - FMCorz.net
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_catalogue\output;
defined('MOODLE_INTERNAL') || die();

use cache;
use local_wunderbyte_table\filters\types\datepicker;
use local_wunderbyte_table\filters\types\hierarchicalfilter;
use local_wunderbyte_table\filters\types\hourlist;
use local_wunderbyte_table\filters\types\intrange;
use local_wunderbyte_table\filters\types\standardfilter;
use local_wunderbyte_table\wunderbyte_table;
use local_catalogue\index_table;
use renderable;
use renderer_base;
use templatable;

/**
 * Summary renderable class.
 *
 * @package    local_catalogue
 * @copyright  2016 Frédéric Massart - FMCorz.net
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class index implements renderable, templatable {

    /**
     * An idstring for the table & spinner.
     *
     * @var string
     */
    public $idstring;

    /**
     * The encoded settings for the sql table.
     *
     * @var string
     */
    public $encodedtable;

    /**
     * Constructor.
     *
     */
    public function __construct() {}

    private function render_index() {
        global $DB;
        //cache_helper::purge_by_event('index_table');
        $table = new index_table('index_table');
        $columns = ['name', 'code', 'description', 'type', 'duration', 'type'];

        $table->define_headers([]);
        $table->define_columns($columns);

        $table->add_subcolumns('cardimage', ['image']);
        $table->add_classes_to_subcolumns('cardimage', ['columnvalueclass' => 'w-100'], ['image']);

        // 1. Card body.
        $cardbody = [];
        $cardbody[] = 'name';

        $table->add_subcolumns('cardbody', $cardbody);
        $table->add_classes_to_subcolumns('cardbody', ['columnkeyclass' => 'd-none']);
        $table->add_classes_to_subcolumns('cardbody', ['columnkeyclass' => 'd-none'], ['code', 'category', 'duration', 'type', 'description', 'image']);
        $table->add_classes_to_subcolumns('cardbody', ['columnvalueclass' => 'd-none'], ['code', 'category', 'duration', 'type', 'description', 'image']);
        $table->add_classes_to_subcolumns('cardbody', ['columnvalueclass' => 'h5 text-center'], ['name']);

        // 2. Cardlist.
        $cardlist = [];
        $cardlist[] = 'category';
        $cardlist[] = 'code';
        $cardlist[] = 'duration';
        $cardlist[] = 'type';

        $table->add_subcolumns('cardlist', $cardlist);
        $table->add_classes_to_subcolumns('cardlist', ['columnkeyclass' => 'd-none']);

        $table->add_classes_to_subcolumns('cardlist', ['columnclass' => 'text-left pr-2 text-gray'], ['category']);
        $table->add_classes_to_subcolumns('cardlist', ['columniclassbefore' => 'fas fa-stream fa-fw text-gray'], ['category']);

        $table->add_classes_to_subcolumns('cardlist', ['columnclass' => 'text-left text-gray pr-2'], ['code']);
        $table->add_classes_to_subcolumns('cardlist', ['columniclassbefore' => 'fas fa-laptop-code fa-fw text-gray'], ['code']);

        $table->add_classes_to_subcolumns('cardlist', ['columnclass' => 'text-left text-gray pr-2'], ['duration']);
        $table->add_classes_to_subcolumns('cardlist', ['columniclassbefore' => 'fa fa-clock-o fa-fw text-gray'], ['duration']);

        $table->add_classes_to_subcolumns('cardlist', ['columnclass' => 'text-left text-gray  pr-2'], ['type']);
        $table->add_classes_to_subcolumns('cardlist', ['columniclassbefore' => 'fas fa-map-marker'], ['type']);

        // 3. Cardfooter.

        $table->add_subcolumns('cardfooter', ['viewdetail']);
        //$table->add_classes_to_subcolumns('cardfooter', ['columnkeyclass' => 'd-none']);
        //$table->add_classes_to_subcolumns('cardfooter', ['columnclass' => ''], ['viewdetail']);
        $table->add_classes_to_subcolumns('cardfooter', ['columnkeyclass' => 'd-none'], ['viewdetail']);
        $table->add_classes_to_subcolumns('cardfooter', ['columnvalueclass' => 'mx-auto'], ['viewdetail']);
        
        //$table->add_classes_to_subcolumns('cardfooter', ['columnclass' => 'text-left mt-1 text-gray'], ['progressbar']);
        //$table->add_classes_to_subcolumns('cardfooter', ['columnclass' => 'mt-1'], ['ratings']);
        //$table->add_classes_to_subcolumns('cardfooter', ['columnclass' => 'theme-text-color bold '], ['price']);

        // Additional descriptions.
        $table->add_classes_to_subcolumns('cardlist', ['columnalt' => 'location'], ['location']);


        //Filters
        $hierarchicalfilter = new hierarchicalfilter('category', get_string('category'));

        $categories = $DB->get_records('local_catalogue_categories', ['visible' => 1, 'status' => 1], 'sortorder ASC');
        $options = [];
        foreach ($categories as $cat) {
            $options[$cat->id] = format_string($cat->name);
        }
        
        $hierarchicalfilter->add_options($options);
        $table->add_filter($hierarchicalfilter);


        //$table->define_sortablecolumns(['name', 'timecreated']);
        //$table->sort_default_column = 'name';
        $table->define_fulltextsearchcolumns(['name', 'code']);

        $table->addcheckboxes = false;
        //$table->showfilterbutton = true;
        $table->set_filter_sql('*', "(SELECT DISTINCT llc.id, llc.name, llcc.name as category, llc.description, llc.code, llc.duration, llc.type 
                                        FROM {local_catalogue_courses} llc
                                        LEFT JOIN {local_catalogue_categories} llcc ON llc.category_id = llcc.id
                                        WHERE llc.status = 1 AND llcc.status = 1 AND llcc.visible = 1
                                        ORDER BY id ASC LIMIT 112) as s1", '1=1', '');

        $table->cardsort = true;
        $table->tabletemplate = 'local_catalogue/table_cards';

        $table->define_cache('local_catalogue', 'indextable');

        $table->pageable(true);

        $table->infinitescroll = 20;
        $table->stickyheader = false;
        $table->showcountlabel = false;
        $table->showdownloadbutton = false;
        $table->showreloadbutton = false;
        $table->showrowcountselect = false;
        $table->filteronloadinactive = false;
        //$table->hide_filter();

        return $table->outhtml(3, true);
        //list($idstring, $encodedtable, $html) = $table->lazyouthtml(20, true);
        //return $html;
    }

    public function render_table(){
        return [
            'table' => $this->render_index()
        ];
    }

    /**
     * Prepare data for use in a template
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output) {
        return [
            'table' => $this->render_index()
        ];
    }

    public function add_category_recursive($parentid, $tree, &$parents, &$children, $parentNameMap) {
        if (empty($tree[$parentid])) {
            return;
        }
    
        foreach ($tree[$parentid] as $cat) {
            $catname = format_string($cat->name);
            $name = $cat->name;
    
            if ($parentid == 0) {
                // Top-level category
                $parents[$name] = $catname;
            } else {
                $children[$name] = [
                    'localizedname' => $catname,
                    'parent' => $parentid
                ];
            }
    
            // Recurse if this category has children
            $this->add_category_recursive($name, $tree, $parents, $children, $parentNameMap);
        }
    }

}
