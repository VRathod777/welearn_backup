<?php

/**
 * Adding learning program link in sidebar
 * @param navigation_node $nav navigation node
 */
function local_custom_report_extend_navigation(navigation_node $nav) {
    global $CFG, $PAGE, $COURSE,$USER, $DB;

    // Check if users is logged in to extend navigation.
    if (!isloggedin()) {
        return;
    }

    // Do not modify the custom menu items on admin settings/search pages to prevent DB pollution.
    if (defined('ADMIN_INTERNAL') || strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false) {
        return;
    }
 
    // training video
    $nodes = explode("\n", $CFG->custommenuitems);
    $pluginnode = array_shift($nodes);

    $newitems = array();

    if (is_siteadmin($USER)) {
        $node = get_string('training_video', 'local_custom_report');
        $node .= "|";
        $node .= $CFG->wwwroot.'/local/staticpage/view.php?page=beforeyoustart';
        $newitems[] = $node;
    }

    $checkIfManger = "SELECT d.userid FROM {user_info_data} d WHERE d.fieldid = 6 
    AND d.data = ? limit 1";
    $dataR = $DB->get_record_sql($checkIfManger, [$USER->email]);

    if ($dataR) {
        $node = get_string('report_heading12', 'local_custom_report');
        $node .= "|";
        $node .= $CFG->wwwroot . '/local/custom_report/manager.php';
        $newitems[] = $node;
    }

    // Temporarily hide report links from the top navbar (set to true to restore them).
    $show_reports_in_navbar = false;

    if ($show_reports_in_navbar && is_siteadmin($USER)) {   
        $node = get_string('report_heading', 'local_custom_report');
        $node .= "|";
        $node .= $CFG->wwwroot.'/local/custom_report/index.php';
        $newitems[] = $node;

        // Course Usage Report
        $node = get_string('report_heading_usage', 'local_custom_report');
        $node .= "|";
        $node .= $CFG->wwwroot.'/local/custom_report/course_usage.php';
        $newitems[] = $node;
    }

    // If we have new items to insert, prepend them along with the pluginnode.
    if (!empty($newitems)) {
        foreach (array_reverse($newitems) as $item) {
            array_unshift($nodes, $item);
        }
    }

    // Always put the pluginnode back at the very beginning of the menu.
    if ($pluginnode !== null) {
        array_unshift($nodes, $pluginnode);
    }

    $CFG->custommenuitems = implode("\n", $nodes);
}