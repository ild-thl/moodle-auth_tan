<?php
namespace auth_tan\task;

defined('MOODLE_INTERNAL') || die();

class cleanup_task extends \core\task\scheduled_task {

    public function get_name() {
        return get_string('taskcleanup', 'auth_tan');
    }

    public function execute() {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/user/lib.php');

        $rawconfig = get_config('auth_tan', 'cleanup_inactivity');
        $inactivityseconds = ($rawconfig === false) ? (90 * DAYSECS) : (int)$rawconfig;

        if ($inactivityseconds <= 0) {
            mtrace('auth_tan cleanup: Disabled (cleanup_inactivity <= 0).');
            return;
        }

        $cutofftime = time() - $inactivityseconds;
        $sessions = $DB->get_records('auth_tan_sessions');

        if (empty($sessions)) {
            mtrace('auth_tan cleanup: No TAN sessions found.');
            return;
        }

        $deletedusers = 0;
        $cleanedsessions = 0;

        foreach ($sessions as $session) {
            $user = $DB->get_record('user', ['id' => $session->userid]);

            // User existiert nicht mehr oder wurde bereits gelöscht -> Session bereinigen.
            if (!$user || !empty($user->deleted)) {
                $DB->delete_records('auth_tan_sessions', ['id' => $session->id]);
                $cleanedsessions++;
                continue;
            }

            // Sicherheits-Check: Reguläre / upgegradete Accounts niemals löschen!
            if ($user->auth !== 'tan') {
                if ((int)$user->confirmed === 1) {
                    $DB->delete_records('auth_tan_sessions', ['id' => $session->id]);
                    $cleanedsessions++;
                }
                continue;
            }

            // Maßgeblich ist der letzte Zugriff; falls nie eingeloggt (0), zählt das Erstellungsdatum.
            $lastactivity = !empty($user->lastaccess) ? (int)$user->lastaccess : (int)$session->timecreated;

            if ($lastactivity < $cutofftime) {
                delete_user($user);
                $DB->delete_records('auth_tan_sessions', ['id' => $session->id]);
                $deletedusers++;
                $cleanedsessions++;
            }
        }

        mtrace("auth_tan cleanup: Removed {$deletedusers} inactive TAN users and {$cleanedsessions} session records.");
    }
}