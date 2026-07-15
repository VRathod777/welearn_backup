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
 * Contains the custom course format content class for format_welearn.
 *
 * @package   format_welearn
 * @copyright 2026 Antigravity
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace format_welearn\output\courseformat;

defined('MOODLE_INTERNAL') || die();

use core_courseformat\output\local\content as core_content;
use renderer_base;
use stdClass;

/**
 * Custom content exporter for format_welearn.
 */
class content extends core_content {

    /**
     * Get the name of the template to use for this templatable.
     *
     * @param renderer_base $renderer The renderer requesting the template name
     * @return string
     */
    public function get_template_name(renderer_base $renderer): string {
        return 'format_welearn/local/content';
    }

    /**
     * Export this data so it can be used as the context for a mustache template.
     *
     * @param renderer_base $output typically, the renderer that's calling this function
     * @return stdClass data context for a mustache template
     */
    public function export_for_template(renderer_base $output) {
        global $USER, $CFG, $DB;

        $format = $this->format;
        $course = $format->get_course();
        $context = \context_course::instance($course->id);

        // 1. Get Course Image URL
        $courseimage = '';
        $fs = get_file_storage();
        $files = $fs->get_area_files($context->id, 'course', 'overviewfiles', 0, 'filename', false);
        if (!empty($files)) {
            foreach ($files as $file) {
                if ($file->is_valid_image()) {
                    $courseimage = \moodle_url::make_file_url(
                        '/pluginfile.php',
                        '/' . $file->get_contextid() . '/' . $file->get_component() . '/' . $file->get_filearea() . $file->get_filepath() . $file->get_filename()
                    )->out(false);
                    break;
                }
            }
        }
        if (empty($courseimage)) {
            // Default stock placeholder image
            $courseimage = $output->image_url('course-default', 'theme')->out(false);
        }

        // 2. Get Course Progress
        $progress = 0;
        $isprogressactive = false;
        if ($course->enablecompletion) {
            $courseprogress = \core_completion\progress::get_course_progress_percentage($course, $USER->id);
            if ($courseprogress !== null) {
                $progress = round($courseprogress);
                $isprogressactive = true;
            }
        }

        // 3. Check for active badges in this course
        $hasbadges = false;
        if (!empty($CFG->enablebadges)) {
            require_once($CFG->libdir . '/badgeslib.php');
            $coursebadges = badges_get_badges(BADGE_TYPE_COURSE, $course->id);
            if (!empty($coursebadges)) {
                $hasbadges = true;
            }
        }

        $modinfo = $format->get_modinfo();

        // 4. Export sections and activities
        $sectionsdata = [];
        $hasanycms = false;
        $showeditor = $format->show_editor();

        foreach ($modinfo->get_section_info_all() as $section) {
            if (!$section->uservisible || !$format->is_section_visible($section)) {
                continue;
            }

            // Skip section 0 if it has no activities to keep layout clean, unless editing is active
            if (!$showeditor && $section->section == 0 && empty($modinfo->sections[0])) {
                continue;
            }

            $sectioncms = [];
            if (!empty($modinfo->sections[$section->section])) {
                foreach ($modinfo->sections[$section->section] as $cmid) {
                    $cm = $modinfo->get_cm($cmid);
                    if (!$cm->uservisible) {
                        continue;
                    }

                    // Get native Moodle icon URL
                    $iconurl = $cm->get_icon_url()->out(false);

                    // Get Completion Status
                    $iscomplete = false;
                    $hascompletion = false;
                    if ($course->enablecompletion && $cm->completion != COMPLETION_TRACKING_NONE) {
                        $hascompletion = true;
                        $completiondetails = \core_completion\cm_completion_details::get_instance($cm, $USER->id, false);
                        $overallstate = $completiondetails->get_overall_completion();
                        if ($overallstate == COMPLETION_COMPLETE || $overallstate == COMPLETION_COMPLETE_PASS) {
                            $iscomplete = true;
                        }
                    }

                    // Parse Time Estimate if present in name or description
                    $timeestimate = '';
                    if (preg_match('/(\d+)\s*(hr|min|hour|mins|hours)/i', $cm->name, $matches)) {
                        $timeestimate = $matches[1] . ' ' . $matches[2];
                    } else if ($cm->intro && preg_match('/(\d+)\s*(hr|min|hour|mins|hours)/i', $cm->intro, $matches)) {
                        $timeestimate = $matches[1] . ' ' . $matches[2];
                    }

                    // Strip HTML tags from description but keep formatting or keep it clean
                    $description = '';
                    if ($cm->intro) {
                        $description = format_text($cm->intro, $cm->introformat, ['context' => $context]);
                        // If it's too long, truncate it
                        $description = html_entity_decode(strip_tags($description));
                        if (strlen($description) > 180) {
                            $description = substr($description, 0, 180) . '...';
                        }
                    }

                    // Export activity control menu if editing is enabled
                    $cmcontrolmenu = null;
                    if ($showeditor) {
                        $cmcontrolmenuclass = $format->get_output_classname('content\\cm\\controlmenu');
                        $cmcontrol = new $cmcontrolmenuclass($format, $section, $cm);
                        $cmcontrolmenu = $cmcontrol->export_for_template($output);
                    }

                    $sectioncms[] = (object)[
                        'id' => $cm->id,
                        'name' => $cm->get_formatted_name(),
                        'url' => $cm->url ? $cm->url->out(false) : '#',
                        'description' => $description,
                        'icon_url' => $iconurl,
                        'modname' => get_string('pluginname', 'mod_' . $cm->modname),
                        'has_completion' => $hascompletion,
                        'is_complete' => $iscomplete,
                        'time_estimate' => $timeestimate,
                        'controlmenu' => $cmcontrolmenu,
                    ];
                    $hasanycms = true;
                }
            }

            // Format section title for display
            $sectiontitle = $format->get_section_name($section);

            // Export section control menu and add-cm controls if editing is enabled
            $sectioncontrolmenu = null;
            $cmcontrols = '';
            if ($showeditor) {
                $controlmenuclass = $format->get_output_classname('content\\section\\controlmenu');
                $sectioncontrol = new $controlmenuclass($format, $section);
                $sectioncontrolmenu = $sectioncontrol->export_for_template($output);

                $cmcontrols = $output->course_section_add_cm_control(
                    $course,
                    $section->section,
                    $format->get_section_number()
                );
            }

            $sectionsdata[] = (object)[
                'id' => $section->id,
                'num' => $section->section,
                'title' => $sectiontitle,
                'sectionreturnid' => $format->get_section_number(),
                // Only show section headers if we have more than 1 non-empty section, to keep it clean!
                'section_title_display' => ($section->section > 0) ? $sectiontitle : '',
                'cms' => $sectioncms,
                'has_cms' => !empty($sectioncms),
                'controlmenu' => $sectioncontrolmenu,
                'cmcontrols' => $cmcontrols,
            ];
        }

        // 4. Get Reviews and Average Rating dynamically from local_mb2reviews table
        $rating = 0;
        $reviewscount = 0;

        $tableexists = false;
        try {
            $tableexists = $DB->get_manager()->table_exists('local_mb2reviews_items');
        } catch (\Throwable $e) {
            $tableexists = false;
        }

        if ($tableexists) {
            $reviewscount = $DB->count_records('local_mb2reviews_items', ['course' => $course->id, 'enable' => 1]);
            if ($reviewscount > 0) {
                $ratingsum = $DB->get_field_sql('SELECT SUM(rating) FROM {local_mb2reviews_items} WHERE course = ? AND enable = 1', [$course->id]);
                if ($ratingsum) {
                    $rating = round($ratingsum / $reviewscount, 1);
                }
            }
        }

        $stars = [];
        for ($i = 1; $i <= 5; $i++) {
            if ($i <= $rating) {
                $stars[] = (object)['icon' => 'fa-star text-warning'];
            } else if ($i - 0.5 <= $rating) {
                $stars[] = (object)['icon' => 'fa-star-half-alt text-warning'];
            } else {
                $stars[] = (object)['icon' => 'fa-star text-muted'];
            }
        }

        $numsections = null;
        if ($showeditor) {
            $addsectionclass = $format->get_output_classname('content\\addsection');
            $addsection = new $addsectionclass($format);
            $numsections = $addsection->export_for_template($output);
        }

        $data = (object)[
            'uniqid' => uniqid(),
            'format' => $format->get_format(),
            'editing' => $showeditor,
            'sectionreturn' => $format->get_section_number(),
            'numsections' => $numsections,
            'course_fullname' => format_string($course->fullname),
            'course_summary' => html_entity_decode(strip_tags(format_text($course->summary, $course->summaryformat, ['context' => $context]))),
            'course_image_url' => $courseimage,
            'course_code' => $course->shortname,
            'progress' => $progress,
            'is_progress_active' => $isprogressactive,
            'reviews_count' => $reviewscount,
            'stars' => $stars,
            'has_badges' => $hasbadges,
            'sections' => $sectionsdata,
            'has_any_cms' => $hasanycms,
        ];

        return $data;
    }
}
