<?php
require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/tablelib.php');

require_login();
$context = context_system::instance();
require_capability('moodle/site:config', $context);

// Get filter values from user input
$entity = trim(optional_param('entity', '', PARAM_TEXT));
$department = trim(optional_param('department', '', PARAM_TEXT));
$sbu = trim(optional_param('sbu', '', PARAM_TEXT));
$trainingname = trim(optional_param('trainingname', '', PARAM_TEXT));
$status = trim(optional_param('status', '', PARAM_ALPHA));
$suspended = trim(optional_param('suspended', '', PARAM_ALPHA));
$startdatefrom = trim(optional_param('startdatefrom', '', PARAM_TEXT));
$startdateto = trim(optional_param('startdateto', '', PARAM_TEXT));
$completiondatefrom = trim(optional_param('completiondatefrom', '', PARAM_TEXT));
$completiondateto = trim(optional_param('completiondateto', '', PARAM_TEXT));

// Construct the WHERE clause for the filters
$where = "WHERE u.id != 2";
$params = [];

if (!empty($entity)) {
    $where .= " AND u.id IN(SELECT d1.userid from {user_info_data} d1 
JOIN {user_info_field} f1 ON d1.fieldid = f1.id  where shortname = 'Entity' AND data LIKE :entity)";
    $params['entity'] = '%' . $entity . '%';
}
if (!empty($department)) {
    $where .= " AND u.id IN(SELECT d1.userid from {user_info_data} d1 
JOIN {user_info_field} f1 ON d1.fieldid = f1.id  where shortname = 'Department' AND data LIKE :department)";
    $params['department'] = '%' . $department . '%';
}
if (!empty($sbu)) {
    $where .= " AND u.id IN(SELECT d1.userid from {user_info_data} d1 
JOIN {user_info_field} f1 ON d1.fieldid = f1.id  where shortname = 'SBU' AND data LIKE :sbu)";
    $params['sbu'] = '%' . $sbu . '%';
}
if (!empty($trainingname)) {
    $where .= " AND c.fullname LIKE :trainingname";
    $params['trainingname'] = '%' . $trainingname . '%';
}
if (!empty($status)) {
    if ($status == 'completed') {
        $where .= " AND p.progress = 100";
    } elseif ($status == 'inprogress') {
        $where .= " AND p.progress > 0 AND p.progress < 100";
    } else {
        $where .= " AND p.progress = 0";
    }
}
if (!empty($suspended)) {
    if ($suspended == 'yes') {
        $where .= " AND u.suspended = 1";
    } elseif ($suspended == 'no') {
        $where .= " AND u.suspended = 0";
    }
}

if (!empty($startdatefrom)) {
    $startdatefromtimestamp = strtotime($startdatefrom);
    if ($startdatefromtimestamp !== false) {
        $where .= " AND ue.timecreated >= :startdatefrom";
        $params['startdatefrom'] = $startdatefromtimestamp;
    } else {
        throw new moodle_exception('invaliddate', 'error', '', $startdatefrom);
    }
}

if (!empty($startdateto)) {
    $startdatetotimestamp = strtotime($startdateto);
    if ($startdatetotimestamp !== false) {
        $where .= " AND ue.timecreated <= :startdateto";
        $params['startdateto'] = $startdatetotimestamp;
    } else {
        throw new moodle_exception('invaliddate', 'error', '', $startdateto);
    }
}

if (!empty($completiondatefrom)) {
    $completiondatefromtimestamp = strtotime($completiondatefrom);
    if ($completiondatefromtimestamp !== false) {
        $where .= " AND p.completiontime >= :completiondatefrom";
        $params['completiondatefrom'] = $completiondatefromtimestamp;
    } else {
        throw new moodle_exception('invaliddate', 'error', '', $completiondatefrom);
    }
}

if (!empty($completiondateto)) {
    $completiondatetotimestamp = strtotime($completiondateto);
    if ($completiondatetotimestamp !== false) {
        $where .= " AND p.completiontime <= :completiondateto";
        $params['completiondateto'] = $completiondatetotimestamp;
    } else {
        throw new moodle_exception('invaliddate', 'error', '', $completiondateto);
    }
}

// Check if CSV export is requested
$download = optional_param('download', '', PARAM_ALPHA);
if ($download === 'csv') {
    $sql = "
        SELECT concat(u.id,'_',c.id) as uid1, u.username, u.firstname, u.lastname, u.email, c.fullname AS coursefullname, p.progress, 
                ue.timecreated AS enrollmentdate, u.city, p.completiontime, u.id as userid, u.suspended
        FROM {user} u
        JOIN {edwreports_course_progress} p ON u.id = p.userid
        JOIN {course} c ON p.courseid = c.id
        JOIN {user_enrolments} ue ON ue.userid = u.id
        JOIN {enrol} e ON e.id = ue.enrolid AND e.courseid = c.id
        LEFT JOIN {user_info_data} uid ON uid.userid = u.id
        LEFT JOIN {user_info_field} uif ON uif.id = uid.fieldid 
        $where
        GROUP BY u.id, c.id
        ORDER BY u.username";

    // Debug SQL - Uncomment to debug query
    // echo $sql;
    // pr($params);
    // die;

    $records = $DB->get_records_sql($sql, $params);

    $csvheaders = array(
        get_string('username', 'local_custom_report'),
        get_string('firstname', 'local_custom_report'),
        get_string('lastname', 'local_custom_report'),
        get_string('email', 'local_custom_report'),
        get_string('managername', 'local_custom_report'),
        // get_string('manageremployeeid', 'local_custom_report'), // Manager Employee ID - Currently not included
        get_string('manageremailid', 'local_custom_report'),
        get_string('entity', 'local_custom_report'),
        get_string('department', 'local_custom_report'),
        // get_string('sbu', 'local_custom_report'), // SBU - Currently not included in CSV header
        get_string('trainingname', 'local_custom_report'),
        get_string('enrollmentdate', 'local_custom_report'),
        get_string('completiondate', 'local_custom_report'),
        get_string('location', 'local_custom_report'),
        get_string('status', 'local_custom_report'),
        get_string('suspended', 'local_custom_report')
    );

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename=course_progress_report.csv');

    $output = fopen('php://output', 'w');
    fputcsv($output, $csvheaders);

    foreach ($records as $record) {
        if ($record->progress == 100) {
            $status = get_string('status_completed', 'local_custom_report');
        } elseif ($record->progress > 0) {
            $status = get_string('status_inprogress', 'local_custom_report');
        } else {
            $status = get_string('status_notstarted', 'local_custom_report');
        }

        $row1 = [
            'Manager' => '',
            'Reporting_manager' => '',
            'Reporting_manager_Email_ID' => '',
            'Entity' => '',
            'Department' => '',
            'SBU' => '',
        ];

        $inner_record = $DB->get_records_sql("SELECT 
            uif.shortname, uid.data FROM {user} u LEFT JOIN {user_info_data} uid ON uid.userid = u.id
        LEFT JOIN {user_info_field} uif ON uif.id = uid.fieldid WHERE u.id = ?", [$record->userid]);

        foreach ($inner_record as $recoinner) {
            $row1[$recoinner->shortname] = $recoinner->data;
        }

        if ($record->progress == 100) {
            $completion_date = userdate($record->completiontime);
        } else {
            $completion_date = '-';
        }

        // Determine suspended status
        $suspended_status = ($record->suspended == 1) ? get_string('yes') : get_string('no');

        $row = array(
            $record->username,
            $record->firstname,
            $record->lastname,
            $record->email,
            // $row1['Manager'], // Manager - Currently not included
            $row1['Reporting_manager'],
            $row1['Reporting_manager_Email_ID'],
            $row1['Entity'],
            $row1['Department'],
            // $row1['SBU'], // SBU - Currently not included in CSV data
            $record->coursefullname,
            userdate($record->enrollmentdate),
            $completion_date,
            $record->city,
            $status,
            $suspended_status
        );

        fputcsv($output, $row);
    }

    fclose($output);
    exit;
}

$entity = trim(optional_param('entity', '', PARAM_TEXT));
$department = trim(optional_param('department', '', PARAM_TEXT));
$sbu = trim(optional_param('sbu', '', PARAM_TEXT));
$trainingname = trim(optional_param('trainingname', '', PARAM_TEXT));
$status = trim(optional_param('status', '', PARAM_ALPHA));
$suspended = trim(optional_param('suspended', '', PARAM_ALPHA));

$PAGE->set_url('/local/custom_report/index.php', [
    'entity' => $entity,
    'department' => $department,
    'sbu' => $sbu,
    'trainingname' => $trainingname,
    'status' => $status,
    'suspended' => $suspended,
    'startdatefrom' => $startdatefrom,
    'startdateto' => $startdateto,
    'completiondatefrom' => $completiondatefrom,
    'completiondateto' => $completiondateto,
]);
$PAGE->set_context($context);
$PAGE->set_title(get_string('report_title', 'local_custom_report'));
$PAGE->set_heading(get_string('report_heading', 'local_custom_report'));
$PAGE->set_pagelayout('admin');

$PAGE->navbar->add(get_string('report_title', 'local_custom_report'), new moodle_url('/local/custom_report/index.php'));

$totalrecords = $DB->count_records_sql("
    SELECT COUNT(*)
    FROM (
        SELECT u.id, c.id as cid
        FROM {user} u
        JOIN {edwreports_course_progress} p ON u.id = p.userid
        JOIN {course} c ON p.courseid = c.id
        JOIN {user_enrolments} ue ON ue.userid = u.id
        JOIN {enrol} e ON e.id = ue.enrolid AND e.courseid = c.id 
        LEFT JOIN {user_info_data} uid ON uid.userid = u.id
        LEFT JOIN {user_info_field} uif ON uif.id = uid.fieldid 
        $where
        GROUP BY u.id, c.id
    ) AS grouped_records
", $params);

// Alternative query for status-wise counts - Currently not used
// $sql = "
//     SELECT 
//         SUM(CASE WHEN p.progress = 100 THEN 1 ELSE 0 END) AS completed_count,
//         SUM(CASE WHEN p.progress > 0 AND p.progress < 100 THEN 1 ELSE 0 END) AS inprogress_count,
//         SUM(CASE WHEN p.progress = 0 THEN 1 ELSE 0 END) AS notstarted_count
//     FROM {user} u
//     JOIN {edwreports_course_progress} p ON u.id = p.userid
//     JOIN {course} c ON p.courseid = c.id
//     JOIN {user_enrolments} ue ON ue.userid = u.id
//     JOIN {enrol} e ON e.id = ue.enrolid AND e.courseid = c.id 
//     LEFT JOIN {user_info_data} uid ON uid.userid = u.id
//     LEFT JOIN {user_info_field} uif ON uif.id = uid.fieldid 
//     $where
//     GROUP BY u.id, c.id
// ";
// $status_counts = $DB->get_record_sql($sql, $params);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('report_heading', 'local_custom_report') . ' (' . $totalrecords . ')');

echo '<div style="width: 60%; height: 300px; margin: auto;">
    <canvas id="statusChart"></canvas>
</div>';

echo '<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>';
echo "<br><hr>";

echo '<form method="GET" action="" class="container">';
echo '<div class="row">';
echo '<div class="form-group col-md-6 mb-3">';
echo '<label>' . get_string('entity', 'local_custom_report') . '</label>';
echo '<input type="text" name="entity" value="' . s($entity) . '" class="form-control">';
echo '</div>';
echo '<div class="form-group col-md-6 mb-3">';
echo '<label>' . get_string('department', 'local_custom_report') . '</label>';
echo '<input type="text" name="department" value="' . s($department) . '" class="form-control">';
echo '</div>';
echo '</div>';

echo '<div class="row">';

// SBU Filter - Currently not displayed in form
// echo '<div class="form-group col-md-6 mb-3">';
// echo '<label>' . get_string('sbu', 'local_custom_report') . '</label>';
// echo '<input type="text" name="sbu" value="' . s($sbu) . '" class="form-control">';
// echo '</div>';

echo '<div class="form-group col-md-6 mb-3">';
echo '<label>' . get_string('status', 'local_custom_report') . '</label>';
echo '<select name="status" class="form-control">';
echo '<option value="">' . get_string('all', 'local_custom_report') . '</option>';
echo '<option value="completed"' . ($status == 'completed' ? ' selected' : '') . '>' . get_string('status_completed', 'local_custom_report') . '</option>';
echo '<option value="inprogress"' . ($status == 'inprogress' ? ' selected' : '') . '>' . get_string('status_inprogress', 'local_custom_report') . '</option>';
echo '<option value="notstarted"' . ($status == 'notstarted' ? ' selected' : '') . '>' . get_string('status_notstarted', 'local_custom_report') . '</option>';
echo '</select>';
echo '</div>';
echo '<div class="form-group col-md-6 mb-3">';
echo '<label>' . get_string('suspended', 'local_custom_report') . '</label>';
echo '<select name="suspended" class="form-control">';
echo '<option value="">' . get_string('all', 'local_custom_report') . '</option>';
echo '<option value="yes"' . ($suspended == 'yes' ? ' selected' : '') . '>' . get_string('yes') . '</option>';
echo '<option value="no"' . ($suspended == 'no' ? ' selected' : '') . '>' . get_string('no') . '</option>';
echo '</select>';
echo '</div>';
echo '</div>';

echo '<div class="row">';
echo '<div class="form-group col-md-6 mb-3">';
echo '<label>' . get_string('trainingname', 'local_custom_report') . '</label>';
echo '<input type="text" name="trainingname" value="' . s($trainingname) . '" class="form-control">';
echo '</div>';
echo '</div>';

echo '<div class="row">';
echo '<div class="form-group col-md-6 mb-3">';
echo '<label>' . get_string('startdatefrom', 'local_custom_report') . '</label>';
echo '<input type="date" name="startdatefrom" value="' . s($startdatefrom) . '" class="form-control">';
echo '</div>';
echo '<div class="form-group col-md-6 mb-3">';
echo '<label>' . get_string('startdateto', 'local_custom_report') . '</label>';
echo '<input type="date" name="startdateto" value="' . s($startdateto) . '" class="form-control">';
echo '</div>';
echo '</div>';

echo '<div class="row">';
echo '<div class="form-group col-md-6 mb-3">';
echo '<label>' . get_string('completiondatefrom', 'local_custom_report') . '</label>';
echo '<input type="date" name="completiondatefrom" value="' . s($completiondatefrom) . '" class="form-control">';
echo '</div>';
echo '<div class="form-group col-md-6 mb-3">';
echo '<label>' . get_string('completiondateto', 'local_custom_report') . '</label>';
echo '<input type="date" name="completiondateto" value="' . s($completiondateto) . '" class="form-control">';
echo '</div>';
echo '</div>';

echo '<div class="row">';
echo '<div class="form-group col-md-6 mb-3 d-flex align-items-end">';
echo '<input type="submit" value="' . get_string('filter', 'local_custom_report') . '" class="btn btn-primary mr-2">';
echo '<a href="' . $CFG->wwwroot . '/local/custom_report/index.php" class="btn btn-secondary">' . get_string('reset') . '</a>';
echo '</div>';
echo '</div>';
echo '</form>';

echo '<br>';

$exporturl = new moodle_url('/local/custom_report/index.php', array(
    'download' => 'csv',
    'entity' => $entity,
    'department' => $department,
    // 'sbu' => $sbu, // SBU parameter - Currently not included in export URL
    'trainingname' => $trainingname,
    'status' => $status,
    'suspended' => $suspended,
    'startdatefrom' => $startdatefrom,
    'startdateto' => $startdateto,
    'completiondatefrom' => $completiondatefrom,
    'completiondateto' => $completiondateto,
));
echo html_writer::link($exporturl, get_string('exportcsv', 'local_custom_report'), array('class' => 'btn btn-primary csv_export_custom'));
echo '<br>';

$table = new flexible_table('course-progress-table');
$table->define_columns(array(
    'username',
    'firstname',
    'lastname',
    'email',
    'managername',
    // 'manageremployeeid', // Manager Employee ID - Currently not displayed in table
    'manageremailid',
    'Entity',
    'Department',
    // 'SBU', // SBU - Currently not displayed in table
    'coursefullname',
    'enrollmentdate',
    'completiontime',
    'city',
    'progress',
    'suspended'
));
$table->define_headers(array(
    get_string('username', 'local_custom_report'),
    get_string('firstname', 'local_custom_report'),
    get_string('lastname', 'local_custom_report'),
    get_string('email', 'local_custom_report'),
    get_string('managername', 'local_custom_report'),
    // get_string('manageremployeeid', 'local_custom_report'), // Manager Employee ID - Currently not displayed
    get_string('manageremailid', 'local_custom_report'),
    get_string('entity', 'local_custom_report'),
    get_string('department', 'local_custom_report'),
    // get_string('sbu', 'local_custom_report'), // SBU - Currently not displayed
    get_string('trainingname', 'local_custom_report'),
    get_string('enrollmentdate', 'local_custom_report'),
    get_string('completiondate', 'local_custom_report'),
    get_string('location', 'local_custom_report'),
    get_string('status', 'local_custom_report'),
    get_string('suspended', 'local_custom_report')
));
$table->define_baseurl($PAGE->url);
$table->sortable(true, 'username', SORT_ASC);
$table->no_sorting('status');
$table->no_sorting('managername');
// $table->no_sorting('manageremployeeid'); // Currently not in use
$table->no_sorting('manageremailid');
$table->no_sorting('Entity');
$table->no_sorting('Department');
// $table->no_sorting('SBU'); // Currently not in use
$table->no_sorting('suspended');

$baseurl = new moodle_url('/local/custom_report/index.php', array(
    'entity' => $entity,
    'department' => $department,
    // 'sbu' => $sbu, // SBU - Currently not included in base URL
    'trainingname' => $trainingname,
    'status' => $status,
    'suspended' => $suspended,
    'startdatefrom' => $startdatefrom,
    'startdateto' => $startdateto,
    'completiondatefrom' => $completiondatefrom,
    'completiondateto' => $completiondateto,
));

$table->define_baseurl($baseurl);
$table->collapsible(true);
$table->set_attribute('class', 'generaltable');
$table->set_attribute('id', 'course-progress-table');

$perpage = 10;
$page = optional_param('page', 0, PARAM_INT);
$start = $page * $perpage;

$table->setup();

$sort = $table->get_sql_sort();
if (!$sort) {
    $sort = 'u.username ASC';
}

// Alternative SQL query format - Currently not used
// $sql = "
//     SELECT 
//         CONCAT(u.id, '_', c.id) AS uid,
//         u.username, 
//         u.firstname, 
//         u.lastname, 
//         u.email, 
//         c.fullname AS coursefullname, 
//         p.progress, 
//         ue.timecreated AS enrollmentdate, 
//         u.city, 
//         p.completiontime,
//         u.id as userid
//     FROM {user} u
//     JOIN {edwreports_course_progress} p ON u.id = p.userid
//     JOIN {course} c ON p.courseid = c.id
//     JOIN {user_enrolments} ue ON ue.userid = u.id
//     JOIN {enrol} e ON e.id = ue.enrolid AND e.courseid = c.id  
//     LEFT JOIN {user_info_data} uid ON uid.userid = u.id
//     LEFT JOIN {user_info_field} uif ON uif.id = uid.fieldid
//     $where 
//     GROUP BY u.id, c.id
//     ORDER BY $sort
//     LIMIT $start, $perpage";

$sql = "
    SELECT concat(u.id,'_',c.id) as uid1, u.username, u.firstname, u.lastname, u.email, c.fullname AS coursefullname, p.progress, 
            ue.timecreated AS enrollmentdate, u.city, p.completiontime, u.id as userid, u.suspended
    FROM {user} u
    JOIN {edwreports_course_progress} p ON u.id = p.userid
    JOIN {course} c ON p.courseid = c.id
    JOIN {user_enrolments} ue ON ue.userid = u.id
    JOIN {enrol} e ON e.id = ue.enrolid AND e.courseid = c.id
    LEFT JOIN {user_info_data} uid ON uid.userid = u.id
    LEFT JOIN {user_info_field} uif ON uif.id = uid.fieldid 
    $where
    GROUP BY u.id, c.id
    ORDER BY $sort
    LIMIT $start, $perpage";

// Debug SQL and Parameters - Uncomment to debug
// pr($sql);
// pr($params); 
// die;

$records = $DB->get_records_sql($sql, $params);
$notstartedcount = $completedcount = $inporgresscount = 0;

$sql5 = "
SELECT concat(u.id,'_',c.id) as uid1, u.username, p.progress, 
        ue.timecreated AS enrollmentdate, u.city, p.completiontime, u.id as userid
FROM {user} u
JOIN {edwreports_course_progress} p ON u.id = p.userid
JOIN {course} c ON p.courseid = c.id
JOIN {user_enrolments} ue ON ue.userid = u.id
JOIN {enrol} e ON e.id = ue.enrolid AND e.courseid = c.id
LEFT JOIN {user_info_data} uid ON uid.userid = u.id
LEFT JOIN {user_info_field} uif ON uif.id = uid.fieldid 
$where
GROUP BY u.id, c.id"; 
$records5 = $DB->get_records_sql($sql5, $params);

foreach ($records5 as $record) {
    if ($record->progress == 100) {
         $completedcount++;
    } elseif ($record->progress > 0) {
        $inporgresscount++;
    } else {
        $notstartedcount++;
    }
}

foreach ($records as $record) {
    if ($record->progress == 100) {
        $status = get_string('status_completed', 'local_custom_report');
    } elseif ($record->progress > 0) {
        $status = get_string('status_inprogress', 'local_custom_report');
    } else {
        $status = get_string('status_notstarted', 'local_custom_report');
    }

    // Alternative status determination - Currently not used
    // $status = $record->progress === 100 ? get_string('status_completed', 'local_custom_report') : ($record->progress > 0 ? get_string('status_inprogress', 'local_custom_report') : get_string('status_notstarted', 'local_custom_report'));

    $row1 = [
        'Manager' => '',
        'Reporting_manager' => '',
        'Reporting_manager_Email_ID' => '',
        'Entity' => '',
        'Department' => '',
        // 'SBU' => '', // SBU - Currently not used in display
    ];

    $inner_record = $DB->get_records_sql("SELECT 
	 uif.shortname, uid.data FROM {user} u LEFT JOIN {user_info_data} uid ON uid.userid = u.id
    LEFT JOIN {user_info_field} uif ON uif.id = uid.fieldid WHERE u.id = ?", [$record->userid]);

    foreach ($inner_record as $recoinner) {
        $row1[$recoinner->shortname] = $recoinner->data;
    }

    $completion_date = ($record->progress == 100) ? userdate($record->completiontime) : '-';

    // Determine suspended status - Yes/No format
    $suspended_status = ($record->suspended == 1) ? get_string('yes') : get_string('no');

    $row = array(
        '<a href="' . $CFG->wwwroot . '/user/profile.php?id=' . $record->userid . '">' . $record->username . '</a>',
        $record->firstname,
        $record->lastname,
        $record->email,
        // $row1['Manager'], // Manager - Currently not displayed
        $row1['Reporting_manager'],
        $row1['Reporting_manager_Email_ID'],
        $row1['Entity'],
        $row1['Department'],
                // $row1['SBU'], // SBU - Currently not displayed
        $record->coursefullname,
        userdate($record->enrollmentdate),
        $completion_date,
        $record->city,
        $status,
        $suspended_status
    );

    $table->add_data($row);
}

echo '<script>
var ctx = document.getElementById("statusChart").getContext("2d");
var statusChart = new Chart(ctx, {
    type: "bar",
    data: {
        labels: ["' . get_string('status_completed', 'local_custom_report') . '", "' . get_string('status_inprogress', 'local_custom_report') . '", "' . get_string('status_notstarted', 'local_custom_report') . '"],
        datasets: [{
            data: [' . $completedcount . ', ' . $inporgresscount . ', ' . $notstartedcount . '],
            backgroundColor: [
                "rgba(75, 192, 192, 0.5)",
                "rgba(54, 162, 235, 0.5)",
                "rgba(255, 99, 132, 0.5)"
            ],
            borderColor: [
                "rgba(75, 192, 192, 1)",
                "rgba(54, 162, 235, 1)",
                "rgba(255, 99, 132, 1)"
            ],
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false,
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        let label = context.chart.data.labels[context.dataIndex] || "";
                        if (label) {
                            label += ": ";
                        }
                        if (context.parsed.y !== null) {
                            label += context.parsed.y;
                        }
                        return label;
                    }
                }
            }
        },
        scales: {
            x: {
                ticks: {
                    font: {
                        size: 12
                    }
                }
            },
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1, 
                    font: {
                        size: 12
                    }
                }
            }
        }
    }
});
</script>';

$table->print_html();

echo $OUTPUT->paging_bar($totalrecords, $page, $perpage, $PAGE->url);

echo $OUTPUT->footer();

// print_r($PAGE->activityname->course_content_footer,$records);

// echo ="<div class=""><alert>'Suspended User has been create',$user</alert><div>"