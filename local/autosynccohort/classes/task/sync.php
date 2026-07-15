<?php
namespace local_autosynccohort\task;

defined('MOODLE_INTERNAL') || die();

use core\task\scheduled_task;
use context_system;

/**
 * Scheduled task: sync users into cohorts based on profile fields.
 */
class sync extends scheduled_task {

    /**
     * Name shown in scheduled tasks UI.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('autosynctask', 'local_autosynccohort');
    }

    /**
     * Execute the task.
     */
    public function execute() {
        global $DB, $CFG;

        require_once($CFG->dirroot . '/cohort/lib.php');
        $syscontext = context_system::instance();

        // Get all non-deleted users except guest (id=1).
        $sql = "SELECT id FROM {user} WHERE deleted = 0 AND id <> 1";
        $users = $DB->get_records_sql($sql);

        if (empty($users)) {
            return;
        }

        // Pre-cache user_info_field mapping.
        $profilefields = $DB->get_records_menu('user_info_field', null, '', 'id,shortname');

        foreach ($users as $user) {

            // Company
            $company = $this->get_profile_field_value($user->id, 'Company', $profilefields);
            if (!empty($company)) {
                $this->ensure_user_in_cohort($user->id, trim($company), $syscontext);
            }

            // Department
            $department = $this->get_profile_field_value($user->id, 'Department', $profilefields);
            if (!empty($department)) {
                $this->ensure_user_in_cohort($user->id, trim($department), $syscontext);
            }

            // User Type (fix shortname & case-insensitive)
            // Replace 'User Type' with actual shortname from your Moodle setup
            $usertype = $this->get_profile_field_value($user->id, 'usertype', $profilefields);
            if (!empty($usertype)) {
                $this->ensure_user_in_cohort($user->id, trim($usertype), $syscontext);
            }
        }
    }

    /**
     * Ensure a user is a member of cohort named exactly $cohortname.
     * Case-insensitive name match. Auto-create disabled.
     */
    private function ensure_user_in_cohort(int $userid, string $cohortname, $syscontext) {
        global $DB;

        $cohortname = trim($cohortname);
        if ($cohortname === '') {
            return;
        }

        
        $idnumber = 'autosync_' . md5($cohortname);

        // Case-insensitive lookup by name or idnumber
        $cohort = $DB->get_record_sql("
            SELECT *
              FROM {cohort}
             WHERE LOWER(name) = :name
                OR idnumber = :idnumber
             LIMIT 1
        ", ['name' => strtolower($cohortname), 'idnumber' => $idnumber]);

        if (!$cohort) {
            return;
        }

        if (!$DB->record_exists('cohort_members', ['cohortid' => $cohort->id, 'userid' => $userid])) {
            cohort_add_member($cohort->id, $userid);
        }
    }

    /**
     * Get custom profile field value by shortname.
     */
    private function get_profile_field_value(int $userid, string $shortname, array $profilefields = []) {
        global $DB;

        $fieldid = null;
        if (!empty($profilefields)) {
            foreach ($profilefields as $id => $sname) {
                if ($sname === $shortname) {
                    $fieldid = (int)$id;
                    break;
                }
            }
        }

        if ($fieldid) {
            $rec = $DB->get_record('user_info_data', ['userid' => $userid, 'fieldid' => $fieldid], 'data');
            return $rec ? trim($rec->data) : null;
        }

        $sql = "SELECT uid.data
                  FROM {user_info_data} uid
                  JOIN {user_info_field} uif ON uif.id = uid.fieldid
                 WHERE uid.userid = :uid AND uif.shortname = :shortname
                 LIMIT 1";
        return $DB->get_field_sql($sql, ['uid' => $userid, 'shortname' => $shortname]);
    }
}
