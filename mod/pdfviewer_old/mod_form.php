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
 * The configuration form for the PDF Viewer activity module.
 *
 * @package    mod_pdfviewer
 * @copyright  2026 Antigravity
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

require_once($CFG->dirroot.'/course/moodleform_mod.php');

class mod_pdfviewer_mod_form extends moodleform_mod {
    /**
     * Form definition
     */
    public function definition() {
        global $CFG, $DB;
        $mform =& $this->_form;

        //-------------------------------------------------------
        // General header
        $mform->addElement('header', 'general', get_string('general', 'form'));

        // Activity Name
        $mform->addElement('text', 'name', get_string('pdfviewername', 'mod_pdfviewer'), array('size' => '48'));
        if (!empty($CFG->formatstringstriptags)) {
            $mform->setType('name', PARAM_TEXT);
        } else {
            $mform->setType('name', PARAM_CLEANHTML);
        }
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        // Introduction/Description
        $this->standard_intro_elements();

        //-------------------------------------------------------
        // PDF File upload header
        $mform->addElement('header', 'contentsection', get_string('content', 'form'));

        // Filemanager options - lock down to 1 PDF file
        $filemanager_options = array(
            'accepted_types' => array('.pdf'),
            'maxbytes' => 0, // course limit
            'maxfiles' => 1, // only one file
            'mainfile' => true
        );

        $mform->addElement('filemanager', 'files', get_string('selectfiles', 'mod_pdfviewer'), null, $filemanager_options);
        $mform->addRule('files', null, 'required', null, 'client');

        // Appearance settings
        $mform->addElement('header', 'appearancehdr', get_string('appearance'));
        $display_options = array(
            0 => get_string('display_standard', 'mod_pdfviewer'),
            1 => get_string('display_embedded', 'mod_pdfviewer')
        );
        $mform->addElement('select', 'display', get_string('display', 'mod_pdfviewer'), $display_options);
        $mform->setDefault('display', 0);
        $mform->setType('display', PARAM_INT);

        // Add standard course module elements (completion, visibility, etc.)
        $this->standard_coursemodule_elements();

        // Add standard action buttons
        $this->add_action_buttons();
    }

    /**
     * Load existing data for editing form
     *
     * @param array $default_values
     */
    public function data_preprocessing(&$default_values) {
        if ($this->current->instance) {
            $draftitemid = file_get_submitted_draft_itemid('files');
            file_prepare_draft_area(
                $draftitemid,
                $this->context->id,
                'mod_pdfviewer',
                'content',
                0,
                array('subdirs' => false, 'maxfiles' => 1)
            );
            $default_values['files'] = $draftitemid;
        }
    }
}
