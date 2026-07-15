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
 * The main view page for PDF Viewer.
 *
 * @package    mod_pdfviewer
 * @copyright  2026 Antigravity
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id = required_param('id', PARAM_INT); // Course Module ID

list($course, $cm) = get_course_and_cm_from_cmid($id, 'pdfviewer');

$pdfviewer = $DB->get_record('pdfviewer', array('id' => $cm->instance), '*', MUST_EXIST);

require_course_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/pdfviewer:view', $context);

// Trigger course_module_viewed event if the class exists, otherwise trigger standard event
$params = array(
    'context' => $context,
    'objectid' => $pdfviewer->id
);
if (class_exists('\\mod_pdfviewer\\event\\course_module_viewed')) {
    $event = \mod_pdfviewer\event\course_module_viewed::create($params);
    $event->add_record_snapshot('course_modules', $cm);
    $event->add_record_snapshot('course', $course);
    $event->add_record_snapshot('pdfviewer', $pdfviewer);
    $event->trigger();
}

// Completion API
$completion = new completion_info($course);
$completion->set_module_viewed($cm);

// Log page layout setup
$PAGE->set_url(new moodle_url('/mod/pdfviewer/view.php', array('id' => $cm->id)));
$PAGE->set_title(format_string($pdfviewer->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_activity_record($pdfviewer);

// Set display layout based on settings (embedded = distraction-free, incourse = standard Moodle layout)
if (isset($pdfviewer->display) && $pdfviewer->display == 1) {
    $PAGE->set_pagelayout('embedded');
} else {
    $PAGE->set_pagelayout('incourse');
}

// Get the files
$fs = get_file_storage();
$files = $fs->get_area_files($context->id, 'mod_pdfviewer', 'content', 0, 'sortorder DESC, id ASC', false);
$file = null;
$fileurl = '';

if ($files) {
    $file = reset($files);
    // Construct pluginfile URL
    $fileurl = moodle_url::make_pluginfile_url($context->id, 'mod_pdfviewer', 'content', 0, $file->get_filepath(), $file->get_filename());
}

// Get user progress
$lastpage = 1;
$highestpage = 1;
$progress = $DB->get_record('pdfviewer_progress', array('pdfviewerid' => $pdfviewer->id, 'userid' => $USER->id));
if ($progress) {
    $lastpage = $progress->lastpage;
    $highestpage = $progress->highestpage;
}

// Add PDF.js and worker libraries (check local copy first, auto-download if missing, fallback to CDN)
$jsdir = __DIR__ . '/js';
$pdfjs_local_file = $jsdir . '/pdf.min.js';
$worker_local_file = $jsdir . '/pdf.worker.min.js';

$pdfjs_cdn = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
$worker_cdn = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

$pdfjs_url = $pdfjs_cdn;
$worker_url = $worker_cdn;

if (file_exists($pdfjs_local_file) && file_exists($worker_local_file)) {
    $pdfjs_url = (new moodle_url('/mod/pdfviewer/js/pdf.min.js'))->out(false);
    $worker_url = (new moodle_url('/mod/pdfviewer/js/pdf.worker.min.js'))->out(false);
} else {
    // Attempt server-side download to avoid CORS and offline limitations.
    require_once($CFG->libdir . '/filelib.php');
    $download_success = true;
    
    try {
        if (!file_exists($jsdir)) {
            mkdir($jsdir, 0777, true);
        }
        
        if (!file_exists($pdfjs_local_file)) {
            $js_content = download_file_content($pdfjs_cdn);
            if ($js_content) {
                file_put_contents($pdfjs_local_file, $js_content);
            } else {
                $download_success = false;
            }
        }
        
        if (!file_exists($worker_local_file)) {
            $worker_content = download_file_content($worker_cdn);
            if ($worker_content) {
                file_put_contents($worker_local_file, $worker_content);
            } else {
                $download_success = false;
            }
        }
    } catch (Exception $e) {
        $download_success = false;
    }
    
    if ($download_success && file_exists($pdfjs_local_file) && file_exists($worker_local_file)) {
        $pdfjs_url = (new moodle_url('/mod/pdfviewer/js/pdf.min.js'))->out(false);
        $worker_url = (new moodle_url('/mod/pdfviewer/js/pdf.worker.min.js'))->out(false);
    }
}

$PAGE->requires->js(new moodle_url($pdfjs_url), true);
$PAGE->requires->js(new moodle_url('/mod/pdfviewer/js/viewer.js'));

$renderer = $PAGE->get_renderer('mod_pdfviewer');

echo $renderer->header();


if (!$file) {
    echo $renderer->no_file_notification($pdfviewer, $cm);
} else {
    echo $renderer->render_viewer($pdfviewer, $fileurl, $lastpage, $highestpage, $cm, $worker_url);
}

echo $renderer->footer();
