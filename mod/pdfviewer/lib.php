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
        $fs->delete_area_files($context->id, 'mod_pdfviewer', 'pptx');
        $fs->delete_area_files($context->id, 'mod_pdfviewer', 'content');
    }

    return true;
}

/**
 * Saves draft area files to the module's pptx area and triggers PDF conversion.
 *
 * @param stdClass $data
 */
function pdfviewer_set_mainfile($data) {
    global $USER;
    $fs = get_file_storage();
    $cmid = $data->coursemodule;
    $draftitemid = $data->files;

    $context = context_module::instance($cmid);
    if ($draftitemid) {
        $needs_conversion = true;

        // Check if file has changed by comparing draft hash with existing PPTX hash.
        $draftfiles = $fs->get_area_files(context_user::instance($USER->id)->id, 'user', 'draft', $draftitemid, 'id DESC', false);
        if (!empty($draftfiles)) {
            $draftfile = reset($draftfiles);
            $draft_hash = $draftfile->get_contenthash();

            $currentfiles = $fs->get_area_files($context->id, 'mod_pdfviewer', 'pptx', 0, 'id DESC', false);
            if (!empty($currentfiles)) {
                $currentfile = reset($currentfiles);
                $current_hash = $currentfile->get_contenthash();

                if ($draft_hash === $current_hash) {
                    // Check if the converted PDF still exists.
                    $pdf_files = $fs->get_area_files($context->id, 'mod_pdfviewer', 'content', 0, 'id DESC', false);
                    if (!empty($pdf_files)) {
                        $needs_conversion = false;
                    }
                }
            }
        }

        // Save the draft files (which is a .pptx file) into the 'pptx' filearea.
        file_save_draft_area_files($draftitemid, $context->id, 'mod_pdfviewer', 'pptx', 0, array('subdirs' => false, 'maxfiles' => 1));

        if ($needs_conversion) {
            try {
                pdfviewer_convert_pptx_to_pdf($context->id);
            } catch (Exception $e) {
                // Log conversion failure for administrator inspection.
                debugging('PDF Viewer PPTX to PDF conversion failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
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

    if ($filearea !== 'content' && $filearea !== 'pptx') {
        return false;
    }

    // Ignore revision number which is the first argument in the URL.
    array_shift($args);

    $fs = get_file_storage();
    $relativepath = implode('/', $args);
    $fullpath = rtrim("/$context->id/mod_pdfviewer/$filearea/0/$relativepath", '/');

    if (!$file = $fs->get_file_by_hash(sha1($fullpath))) {
        // Fallback: If hash lookup fails due to URL slash variations, get the first file in the content area directly.
        $files = $fs->get_area_files($context->id, 'mod_pdfviewer', $filearea, 0, 'sortorder DESC, id ASC', false);
        if ($files) {
            $file = reset($files);
        } else {
            return false;
        }
    }

    // Finally send the file.
    send_stored_file($file, null, 0, $forcedownload, $options);
}

/**
 * Helper function to find the LibreOffice executable path.
 *
 * @return string|null Path to executable or null if not found.
 */
function pdfviewer_get_libreoffice_path() {
    $path = get_config('mod_pdfviewer', 'libreofficepath');
    if (!empty($path)) {
        return $path;
    }

    // Auto-detect based on OS.
    if (PHP_OS_FAMILY === 'Windows') {
        $default_paths = [
            'C:\\Program Files\\LibreOffice\\program\\soffice.exe',
            'C:\\Program Files (x86)\\LibreOffice\\program\\soffice.exe'
        ];
        foreach ($default_paths as $p) {
            if (file_exists($p)) {
                return $p;
            }
        }
        // Fallback to system PATH using 'where'.
        $output = [];
        $return_var = -1;
        @exec('where soffice', $output, $return_var);
        if ($return_var === 0 && !empty($output)) {
            return trim($output[0]);
        }
    } else {
        $default_paths = [
            '/usr/bin/soffice',
            '/usr/local/bin/soffice',
            '/usr/bin/libreoffice',
        ];
        foreach ($default_paths as $p) {
            if (file_exists($p) && is_executable($p)) {
                return $p;
            }
        }
        // Fallback to system PATH using 'which'.
        $output = [];
        $return_var = -1;
        @exec('which soffice', $output, $return_var);
        if ($return_var === 0 && !empty($output)) {
            return trim($output[0]);
        }
    }

    return null;
}

/**
 * Check if LibreOffice is available and executable.
 *
 * @return bool
 */
function pdfviewer_is_libreoffice_available() {
    $path = pdfviewer_get_libreoffice_path();
    if (empty($path)) {
        return false;
    }
    if (PHP_OS_FAMILY === 'Windows') {
        return file_exists($path);
    } else {
        return file_exists($path) && is_executable($path);
    }
}

/**
 * Convert PPTX to PDF using LibreOffice in headless mode and save it in the content file area.
 *
 * @param int $contextid The context ID of the activity module.
 * @throws moodle_exception On conversion failure or missing files.
 * @return bool True on success.
 */
function pdfviewer_convert_pptx_to_pdf($contextid) {
    $fs = get_file_storage();

    // Get the original file in the 'pptx' filearea.
    $files = $fs->get_area_files($contextid, 'mod_pdfviewer', 'pptx', 0, 'sortorder DESC, id ASC', false);
    if (empty($files)) {
        throw new moodle_exception('nofiles', 'mod_pdfviewer');
    }

    $file = reset($files);

    // Validate file extension.
    $extension = strtolower(pathinfo($file->get_filename(), PATHINFO_EXTENSION));
    $allowed_extensions = ['pdf', 'docx', 'doc', 'pptx', 'ppt', 'xlsx', 'xls'];
    if (!in_array($extension, $allowed_extensions)) {
        throw new moodle_exception('error_invalid_file_type', 'mod_pdfviewer');
    }

    // Determine the name of the new PDF file: same name as original but with .pdf extension.
    $orig_filename = $file->get_filename();
    $pdf_filename = pathinfo($orig_filename, PATHINFO_FILENAME) . '.pdf';

    // Store the generated PDF file using Moodle File API.
    $fs->delete_area_files($contextid, 'mod_pdfviewer', 'content', 0);

    if ($extension === 'pdf') {
        // If it's already a PDF, just copy it to the 'content' area directly.
        $filerecord = array(
            'contextid' => $contextid,
            'component' => 'mod_pdfviewer',
            'filearea' => 'content',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => $orig_filename,
        );
        $fs->create_file_from_storedfile($filerecord, $file);
        return true;
    }

    // Check if any converter is configured.
    $cloudmersivekey = get_config('mod_pdfviewer', 'cloudmersivekey');
    $local_available = pdfviewer_is_libreoffice_available();
    if (empty($cloudmersivekey) && !$local_available) {
        throw new moodle_exception('error_no_converter', 'mod_pdfviewer');
    }

    // Create unique temp directory.
    $uniqdir = make_unique_writable_directory(make_temp_directory('mod_pdfviewer/conversions'));

    // Register shutdown function to remove the directory.
    \core_shutdown_manager::register_function('remove_dir', array($uniqdir));

    $temp_orig = $uniqdir . '/source.' . $extension;
    if (!$file->copy_content_to($temp_orig)) {
        throw new moodle_exception('error_conversion_failed', 'mod_pdfviewer', '', null, 'Could not copy original file to temp file.');
    }

    // Run the conversion (API or Local).
    $temp_pdf = pdfviewer_convert_temp_file($temp_orig, $extension, $uniqdir);

    if (!$temp_pdf || !file_exists($temp_pdf)) {
        throw new moodle_exception('error_missing_pdf', 'mod_pdfviewer');
    }

    if (filesize($temp_pdf) === 0) {
        throw new moodle_exception('error_conversion_failed', 'mod_pdfviewer', '', null, 'Generated PDF file is empty.');
    }

    $filerecord = array(
        'contextid' => $contextid,
        'component' => 'mod_pdfviewer',
        'filearea' => 'content',
        'itemid' => 0,
        'filepath' => '/',
        'filename' => $pdf_filename,
    );

    $fs->create_file_from_pathname($filerecord, $temp_pdf);

    // Clean up temp directory.
    remove_dir($uniqdir);

    return true;
}

/**
 * Converts a temporary document file to PDF using either Cloudmersive API or local LibreOffice.
 *
 * @param string $temp_orig Path to the original file on disk.
 * @param string $extension Lowercase file extension.
 * @param string $uniqdir Path to the temporary directory.
 * @return string|false Path to the generated PDF on success, or false on failure.
 */
function pdfviewer_convert_temp_file($temp_orig, $extension, $uniqdir) {
    $cloudmersivekey = get_config('mod_pdfviewer', 'cloudmersivekey');
    if (!empty($cloudmersivekey)) {
        return pdfviewer_convert_via_cloudmersive($temp_orig, $cloudmersivekey, $uniqdir);
    }

    // Otherwise, fall back to local LibreOffice.
    $libreofficepath = pdfviewer_get_libreoffice_path();
    if (!$libreofficepath) {
        return false;
    }

    $cmd = escapeshellarg($libreofficepath) . ' --headless --convert-to pdf --outdir ' . escapeshellarg($uniqdir) . ' ' . escapeshellarg($temp_orig);
    $output = [];
    $return_var = -1;
    exec($cmd, $output, $return_var);

    $temp_pdf = $uniqdir . '/source.pdf';
    if ($return_var === 0 && file_exists($temp_pdf)) {
        return $temp_pdf;
    }

    return false;
}

/**
 * Sends the document file to Cloudmersive Autodetect API to convert to PDF.
 *
 * @param string $temp_orig Path to original file on disk.
 * @param string $key Cloudmersive API Key.
 * @param string $uniqdir Target temporary directory path.
 * @return string|false Path to output PDF or false on failure.
 */
function pdfviewer_convert_via_cloudmersive($temp_orig, $key, $uniqdir) {
    $url = 'https://api.cloudmersive.com/convert/autodetect/to/pdf';
    $ch = curl_init();
    
    // Create CURLFile.
    $cfile = new CURLFile($temp_orig);
    $data = array('inputFile' => $cfile);
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Apikey: ' . $key,
        'Content-Type: multipart/form-data'
    ));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 60); // 1 minute timeout.
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($http_code !== 200 || !$response) {
        error_log('Cloudmersive API error (HTTP ' . $http_code . '): ' . $error);
        return false;
    }
    
    $temp_pdf = $uniqdir . '/source.pdf';
    if (file_put_contents($temp_pdf, $response) === false) {
        error_log('Failed to write Cloudmersive response to ' . $temp_pdf);
        return false;
    }
    
    return $temp_pdf;
}

