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
 * Library of functions and callbacks for the PDF Viewer activity module.
 *
 * @package    mod_pdfviewer
 * @copyright  2026 Antigravity
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * List of features supported in PDF Viewer module
 *
 * @param string $feature FEATURE_xx constant for requested feature
 * @return mixed True if module supports feature, false if not, null if doesn't know or string for the module purpose.
 */
function pdfviewer_supports($feature) {
    switch($feature) {
        case FEATURE_MOD_INTRO:               return true;
        case FEATURE_SHOW_DESCRIPTION:        return true;
        case FEATURE_COMPLETION_TRACKS_VIEWS: return true;
        case FEATURE_MOD_PURPOSE:             return MOD_PURPOSE_CONTENT;
        case FEATURE_BACKUP_MOODLE2:          return true;
        default:                              return null;
    }
}

/**
 * Add pdfviewer instance.
 *
 * @param stdClass $data
 * @param moodleform $mform
 * @return int new pdfviewer instance id
 */
function pdfviewer_add_instance($data, $mform) {
    global $DB;

    $data->timemodified = time();
    $data->id = $DB->insert_record('pdfviewer', $data);

    // Context is now available since record is in DB. Set instance on course module.
    $cmid = $data->coursemodule;
    $DB->set_field('course_modules', 'instance', $data->id, array('id' => $cmid));

    pdfviewer_set_mainfile($data);

    return $data->id;
}

/**
 * Update pdfviewer instance.
 *
 * @param stdClass $data
 * @param moodleform $mform
 * @return bool true
 */
function pdfviewer_update_instance($data, $mform) {
    global $DB;

    $data->timemodified = time();
    $data->id = $data->instance;

    $DB->update_record('pdfviewer', $data);

    pdfviewer_set_mainfile($data);

    return true;
}

/**
 * Delete pdfviewer instance.
 *
 * @param int $id
 * @return bool true on success, false on failure
 */
function pdfviewer_delete_instance($id) {
    global $DB;

    if (!$pdfviewer = $DB->get_record('pdfviewer', array('id' => $id))) {
        return false;
    }

    // Delete records from database.
    $DB->delete_records('pdfviewer', array('id' => $pdfviewer->id));
    $DB->delete_records('pdfviewer_progress', array('pdfviewerid' => $pdfviewer->id));

    // Delete files associated with this module instance.
    $cm = get_coursemodule_from_instance('pdfviewer', $id);
    if ($cm) {
        $context = context_module::instance($cm->id);
        $fs = get_file_storage();
        $fs->delete_area_files($context->id, 'mod_pdfviewer', 'content');
    }

    return true;
}

/**
 * Saves draft area files to the module's content area.
 *
 * @param stdClass $data
 */
function pdfviewer_set_mainfile($data) {
    $fs = get_file_storage();
    $cmid = $data->coursemodule;
    $draftitemid = $data->files;

    $context = context_module::instance($cmid);
    if ($draftitemid) {
        file_save_draft_area_files($draftitemid, $context->id, 'mod_pdfviewer', 'content', 0, array('subdirs' => false, 'maxfiles' => 1));
    }
}

/**
 * Serves the PDF Viewer files.
 *
 * @param stdClass $course course object
 * @param stdClass $cm course module object
 * @param stdClass $context context object
 * @param string $filearea file area
 * @param array $args extra arguments
 * @param bool $forcedownload whether or not force download
 * @param array $options additional options affecting the file serving
 * @return bool false if file not found, does not return if found - just sends the file
 */
function pdfviewer_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = array()) {
    global $CFG, $DB;

    if ($context->contextlevel != CONTEXT_MODULE) {
        return false;
    }

    require_course_login($course, true, $cm);

    if (!has_capability('mod/pdfviewer:view', $context)) {
        return false;
    }

    if ($filearea !== 'content') {
        return false;
    }

    // Ignore revision number which is the first argument in the URL.
    array_shift($args);

    $fs = get_file_storage();
    $relativepath = implode('/', $args);
    $fullpath = rtrim("/$context->id/mod_pdfviewer/$filearea/0/$relativepath", '/');

    if (!$file = $fs->get_file_by_hash(sha1($fullpath))) {
        // Fallback: If hash lookup fails due to URL slash variations, get the first file in the content area directly.
        $files = $fs->get_area_files($context->id, 'mod_pdfviewer', 'content', 0, 'sortorder DESC, id ASC', false);
        if ($files) {
            $file = reset($files);
        } else {
            return false;
        }
    }

    // Finally send the file.
    send_stored_file($file, null, 0, $forcedownload, $options);
}
