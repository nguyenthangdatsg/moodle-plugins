<?php
require_once('../../config.php');

require_login();

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url('/local/catalogue/admin.php');
$PAGE->set_title(get_string('pluginname', 'local_catalogue'));

$PAGE->requires->css('/local/catalogue/style.css');

$catalogue = new \local_catalogue\output\index();

echo $OUTPUT->header();

echo $OUTPUT->render_from_template('local_catalogue/index', $catalogue->render_table());

echo $OUTPUT->footer();