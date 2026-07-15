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
 * Renderer for PDF Viewer activity module.
 *
 * @package    mod_pdfviewer
 * @copyright  2026 Antigravity
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

class mod_pdfviewer_renderer extends plugin_renderer_base {

    /**
     * Renders a warning notification when no PDF file has been uploaded.
     *
     * @param stdClass $pdfviewer The activity record
     * @param stdClass $cm The course module record
     * @return string HTML output
     */
    public function no_file_notification($pdfviewer, $cm) {
        $output = '';
        $context = context_module::instance($cm->id);

        $message = get_string('nofiles', 'mod_pdfviewer');
        $output .= $this->notification($message, 'warning');

        if (has_capability('moodle/course:manageactivities', $context)) {
            $editurl = new moodle_url('/course/modedit.php', array('update' => $cm->id));
            $output .= html_writer::tag('div',
                html_writer::link($editurl, get_string('pluginadministration', 'mod_pdfviewer'), array('class' => 'btn btn-primary')),
                array('class' => 'text-center mt-3')
            );
        }

        return $output;
    }

    /**
     * Renders the HTML structure for the book-like PDF reader.
     *
     * @param stdClass $pdfviewer The activity record
     * @param string|moodle_url $fileurl The file URL
     * @param int $lastpage The last page viewed by user
     * @param int $highestpage The highest page viewed by user
     * @param stdClass $cm The course module record
     * @param string $workerurl The URL of the PDF worker
     * @return string HTML output
     */
    public function render_viewer($pdfviewer, $fileurl, $lastpage, $highestpage, $cm, $workerurl) {
        $escapedurl = s($fileurl);
        $escapedworker = s($workerurl);

        $html = '
        <div class="pdfviewer-main">
            <!-- Progress Section -->
            <div class="pdf-progress-container mb-4">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="font-weight-bold text-muted progress-title">' . get_string('progress', 'mod_pdfviewer') . '</span>
                    <span id="pdf-progress-text" class="font-weight-bold text-primary">0%</span>
                </div>
                <div class="progress" style="height: 10px; border-radius: 5px; background-color: rgba(0,0,0,0.05);">
                    <div id="pdf-progress-bar-inner" class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>

            <!-- Main Viewer Container -->
            <div id="pdf-viewer-container" 
                 data-fileurl="' . $escapedurl . '" 
                 data-cmid="' . $cm->id . '" 
                 data-lastpage="' . $lastpage . '" 
                 data-highestpage="' . $highestpage . '"
                 data-workerurl="' . $escapedworker . '">
                 
                 <!-- Navigation Controls (Top / Float) -->
                 <div id="pdf-nav-arrows">
                     <button id="pdf-prev-arrow" class="nav-arrow" title="' . get_string('previous', 'mod_pdfviewer') . '" disabled>
                         <i class="fa fa-chevron-left"></i>
                     </button>
                     <button id="pdf-next-arrow" class="nav-arrow" title="' . get_string('next', 'mod_pdfviewer') . '" disabled>
                         <i class="fa fa-chevron-right"></i>
                     </button>
                 </div>

                 <!-- Viewport -->
                 <div id="pdf-viewport">
                     <div id="pdf-loading-spinner" class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                         <span class="sr-only">Loading...</span>
                     </div>
                     <div id="pdf-canvas-container">
                         <canvas id="pdf-canvas"></canvas>
                     </div>
                 </div>

                 <!-- Bottom Toolbar -->
                 <div id="pdf-toolbar" class="d-flex justify-content-between align-items-center">
                      <div class="toolbar-left"></div>
                     
                     <div class="toolbar-center">
                         <span class="page-nav-text bg-light border px-3 py-2 rounded">
                             ' . get_string('page', 'mod_pdfviewer') . ' 
                             <strong id="pdf-current-page">' . $lastpage . '</strong> 
                             ' . get_string('of', 'mod_pdfviewer') . ' 
                             <strong id="pdf-total-pages">-</strong>
                         </span>
                     </div>
                     
                     <div class="toolbar-right d-flex gap-2">
                         <button id="pdf-zoom-out-btn" class="btn btn-secondary btn-icon mr-1" title="' . get_string('zoom_out', 'mod_pdfviewer') . '" disabled>
                             <i class="fa fa-search-minus"></i>
                         </button>
                         <button id="pdf-zoom-in-btn" class="btn btn-secondary btn-icon mr-2" title="' . get_string('zoom_in', 'mod_pdfviewer') . '" disabled>
                             <i class="fa fa-search-plus"></i>
                         </button>
                         <button id="pdf-fullscreen-btn" class="btn btn-dark btn-icon" title="' . get_string('fullscreen', 'mod_pdfviewer') . '" disabled>
                             <i class="fa fa-expand"></i>
                         </button>
                     </div>
                 </div>
            </div>
        </div>
        ';

        return $html;
    }
}
