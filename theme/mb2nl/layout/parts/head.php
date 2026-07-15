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
 *
 * @package   theme_mb2nl
 * @copyright 2017 - 2025 Mariusz Boloz (lmsstyle.com)
 * @license   PHP and HTML: http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later. Other parts: http://themeforest.net/licenses
 *
 */

defined('MOODLE_INTERNAL') || die();

global $ADMIN, $OUTPUT, $PAGE;

$html = '';

// Disable secondary navigation.
// New Learning provide custom navigation.
if (!theme_mb2nl_theme_setting($PAGE, 'secnav')) {
    $PAGE->set_secondary_navigation(false);
}

$PAGE->requires->data_for_js('mb2nljs', theme_mb2nl_php2js());
$PAGE->requires->js_call_amd('theme_mb2nl/actions', 'init');
$PAGE->requires->js_call_amd('theme_mb2nl/access', 'focusClass');
$PAGE->requires->js_call_amd('theme_mb2nl/sidebars', 'sidebarToggle');
$PAGE->requires->js_call_amd('theme_mb2nl/scrollpos', 'panelLink');
$PAGE->requires->js_call_amd('theme_mb2nl/megamenu', 'setWrapPos');
$PAGE->requires->js_call_amd('theme_mb2nl/megamenu', 'toggleSubmenus');
$PAGE->requires->js_call_amd('theme_mb2nl/stickynav', 'init');
$PAGE->requires->js_call_amd('theme_mb2nl/tgsdb', 'init');

if (theme_mb2nl_theme_setting($PAGE, 'showmorebtn')) {
    $PAGE->requires->js_call_amd('theme_mb2nl/morelessbtn', 'init');
    $PAGE->requires->js_call_amd('theme_mb2nl/morelessbtn', 'toggleContent');
}

if (theme_mb2nl_is_notice_plugin()) {
    $PAGE->requires->js_call_amd('theme_mb2nl/mb2notices', 'closeNotice');
}

if (has_capability('moodle/site:config', context_system::instance())) {
    $PAGE->requires->js_call_amd('theme_mb2nl/settings', 'toggleAll');
    $PAGE->requires->js_call_amd('theme_mb2nl/settings', 'toggleCat');
}

theme_mb2nl_scripts();
theme_mb2nl_skiplinks();
theme_mb2nl_fpredirect();

$html .= '<html ' . $OUTPUT->htmlattributes() . ' class="html' . theme_mb2nl_acsb_cls() . '">';
$html .= '<head>';
$html .= theme_mb2nl_ganalytics();
$html .= '<title>' . $OUTPUT->page_title() . '</title>';
$html .= theme_mb2nl_favicon();
$html .= '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
$html .= theme_mb2nl_gfonts();
$html .= $OUTPUT->standard_head_html();
$html .= theme_mb2nl_builder_style();
$html .= theme_mb2nl_acsb_style();
$html .= theme_mb2nl_style();

// Custom JS to hide any block or card containing "Events key" text to prevent title rendering.
$html .= '<script>
document.addEventListener("DOMContentLoaded", function() {
    var walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, null, false);
    var nodesToHide = [];
    while(walker.nextNode()) {
        if(walker.currentNode.nodeValue.trim() === "Events key") {
            nodesToHide.push(walker.currentNode.parentNode);
        }
    }
    nodesToHide.forEach(function(node) {
        var container = node.closest(".block, .card, .toggle-block, .calendar_filters, [data-region=\"event-filters\"]");
        if (container) {
            container.style.setProperty("display", "none", "important");
            container.classList.add("hidden-events-key");
        } else {
            node.style.setProperty("display", "none", "important");
        }
    });

    // Check standard blocks column
    var blocksColumn = document.querySelector(\'[data-region="blocks-column"]\');
    if (blocksColumn) {
        var visibleBlocks = Array.from(blocksColumn.querySelectorAll(".block")).filter(function(block) {
            return block.style.display !== "none" && !block.classList.contains("hidden-events-key");
        });
        if (visibleBlocks.length === 0) {
            blocksColumn.style.setProperty("display", "none", "important");
            var regionMain = document.getElementById("region-main");
            if (regionMain) {
                regionMain.classList.remove("col-xl-9", "col-lg-9", "col-md-9", "col-9");
                regionMain.classList.add("col-12");
            }
            document.body.classList.remove("has-blocks");
        }
    }

    // Check custom theme sidebar column
    var sidebarCol = document.querySelector(".sidebar-col");
    if (sidebarCol) {
        var visibleElements = Array.from(sidebarCol.children).filter(function(child) {
            if (child.style.display === "none" || child.classList.contains("hidden-events-key")) {
                return false;
            }
            var blocks = child.querySelectorAll(".block, .card, .toggle-block");
            if (blocks.length > 0) {
                var visibleBlocks = Array.from(blocks).filter(function(b) {
                    return b.style.display !== "none" && !b.classList.contains("hidden-events-key");
                });
                return visibleBlocks.length > 0;
            }
            return true;
        });

        if (visibleElements.length === 0) {
            sidebarCol.style.setProperty("display", "none", "important");
            var contentCol = document.querySelector(".content-col");
            if (contentCol) {
                contentCol.classList.remove("col-lg-9");
                contentCol.classList.add("col-lg-12");
            }
        }
    }
});
</script>';

$html .= '</head>';

echo $html;
