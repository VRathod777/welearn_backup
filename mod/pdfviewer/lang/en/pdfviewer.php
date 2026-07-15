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
 * English strings for mod_pdfviewer
 *
 * @package    mod_pdfviewer
 * @copyright  2026 Antigravity
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['modulename'] = 'PDF Viewer';
$string['modulename_help'] = 'The PDF Viewer module allows teachers to upload a PDF file and present it to students in a clean, page-by-page reader format (like an ebook). It prevents continuous scrolling, remembers each student\'s last viewed page, and tracks progress.';
$string['modulenameplural'] = 'PDF Viewers';
$string['pluginname'] = 'PDF Viewer';
$string['pluginadministration'] = 'PDF Viewer administration';
$string['pdfviewername'] = 'PDF Viewer Name';
$string['pdfviewer'] = 'PDF Viewer';
$string['selectfiles'] = 'Upload File (.pdf, .docx, .doc, .pptx, .ppt, .xlsx, .xls)';
$string['pdfviewer:addinstance'] = 'Add a new PDF Viewer';
$string['pdfviewer:view'] = 'View PDF Viewer';
$string['progress'] = 'Your Progress';
$string['page'] = 'Page';
$string['of'] = 'of';
$string['completed'] = 'Completed';
$string['nofiles'] = 'No file has been converted or uploaded for this activity yet. Please edit the settings to upload a PDF, Word, PowerPoint, or Excel file.';
$string['lastviewed'] = 'Last viewed';
$string['resume'] = 'Resume reading';
$string['previous'] = 'Previous';
$string['next'] = 'Next';
$string['zoom_in'] = 'Zoom In';
$string['zoom_out'] = 'Zoom Out';
$string['fullscreen'] = 'Fullscreen';
$string['exit_fullscreen'] = 'Exit Fullscreen';
$string['pagecompleted'] = 'Page completed';
$string['readingprogress'] = 'Reading Progress: {$a}%';
$string['display'] = 'Display mode';
$string['display_standard'] = 'Standard Moodle layout (with headers, sidebars, and blocks)';
$string['display_embedded'] = 'Distraction-free layout (hides Moodle headers, footers, sidebars, and blocks)';

$string['libreofficepath'] = 'LibreOffice executable path';
$string['libreofficepath_desc'] = 'The path to the LibreOffice (soffice) executable on the server. On Linux, this is typically /usr/bin/soffice. On Windows, it could be C:\\Program Files\\LibreOffice\\program\\soffice.exe. Leave empty to use system default path (searching in PATH).';
$string['cloudmersivekey'] = 'Cloudmersive API Key';
$string['cloudmersivekey_desc'] = 'Optional. Enter your Cloudmersive API Key for online document conversion. Use this if LibreOffice is not installed on your server (e.g. on shared hosting). Get a free key at cloudmersive.com.';
$string['error_libreoffice_not_installed'] = 'LibreOffice is not installed or not executable on the server.';
$string['error_conversion_failed'] = 'Conversion to PDF failed. Please verify the file and try again.';
$string['error_invalid_file_type'] = 'Invalid file type. Allowed formats: .pdf, .docx, .doc, .pptx, .ppt, .xlsx, .xls';
$string['error_missing_pdf'] = 'Failed to generate PDF. Output file is missing.';
$string['error_no_converter'] = 'No document converter is available. Please configure the LibreOffice path or enter a Cloudmersive API Key in the settings.';


