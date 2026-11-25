<?php
require_once('../../config.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->dirroot . '/enrol/locallib.php');
require_once('classes/form/tan_login_form.php');

$courseid = optional_param('courseid', 0, PARAM_INT);

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/auth/tan/index.php', $courseid > 0 ? ['courseid' => $courseid] : []));
$PAGE->set_pagelayout('login');
$PAGE->set_title(get_string('pluginname', 'auth_tan'));
$PAGE->set_heading($SITE->fullname);

/**
 * Prüft, ob in der URL ein unvollständiger oder fehlerhafter courseid-Parameter steckt
 * (z. B. ?cour oder ?courseid= oder ?courseid=abc).
 */
function auth_tan_has_malformed_course_param(): bool {
    $querystring = $_SERVER['QUERY_STRING'] ?? '';
    if ($querystring === '') {
        return false;
    }

    parse_str($querystring, $params);

    if (array_key_exists('courseid', $params)) {
        $val = (string)$params['courseid'];
        if ($val === '' || !ctype_digit($val) || (int)$val <= 0) {
            return true;
        }
    }

    foreach (array_keys($params) as $key) {
        $lowerkey = core_text::strtolower((string)$key);
        if (strpos($lowerkey, 'cour') === 0 && $lowerkey !== 'courseid') {
            return true;
        }
    }

    return false;
}

/**
 * Prüft das Rate Limit für die TAN-Generierung (IP + konfigurierbares Zeitfenster).
 */
function auth_tan_check_generate_rate_limit(): bool {
    global $DB;

    $maxattempts = max(1, (int)(get_config('auth_tan', 'generate_max_attempts') ?: 3));
    $windowseconds = max(1, (int)(get_config('auth_tan', 'generate_window_seconds') ?: 900));

    $clientip = getremoteaddr();
    $timewindow = time() - $windowseconds;

    $recentattempts = $DB->count_records_select(
        'auth_tan_sessions',
        'ip = ? AND timecreated > ?',
        [$clientip, $timewindow]
    );

    return $recentattempts < $maxattempts;
}

/**
 * Prüft, ob die aktuelle IP das Rate Limit für TAN-Logins überschritten hat.
 */
function auth_tan_check_login_rate_limit(): bool {
    $maxattempts = max(1, (int)(get_config('auth_tan', 'login_max_attempts') ?: 10));
    $windowseconds = max(1, (int)(get_config('auth_tan', 'login_window_seconds') ?: 900));

    $clientip = getremoteaddr();
    $cachekey = 'ip_' . md5($clientip);
    $now = time();
    $cutoff = $now - $windowseconds;

    $cache = \cache::make('auth_tan', 'loginattempts');
    $timestamps = $cache->get($cachekey);
    if (!is_array($timestamps)) {
        $timestamps = [];
    }

    // Nur Einträge innerhalb des aktiven Zeitfensters behalten.
    $timestamps = array_values(array_filter(
        $timestamps,
        static fn($ts) => is_int($ts) || ctype_digit((string)$ts) ? ((int)$ts > $cutoff) : false
    ));

    return count($timestamps) < $maxattempts;
}

/**
 * Registriert einen TAN-Login-Versuch für die aktuelle IP im Zeitfenster.
 */
function auth_tan_record_login_attempt(): void {
    $windowseconds = max(1, (int)(get_config('auth_tan', 'login_window_seconds') ?: 900));

    $clientip = getremoteaddr();
    $cachekey = 'ip_' . md5($clientip);
    $now = time();
    $cutoff = $now - $windowseconds;

    $cache = \cache::make('auth_tan', 'loginattempts');
    $timestamps = $cache->get($cachekey);
    if (!is_array($timestamps)) {
        $timestamps = [];
    }

    $timestamps = array_values(array_filter(
        $timestamps,
        static fn($ts) => is_int($ts) || ctype_digit((string)$ts) ? ((int)$ts > $cutoff) : false
    ));
    $timestamps[] = $now;

    $cache->set($cachekey, $timestamps);
}

/**
 * Erzeugt die Rate-Limit-Fehlermeldung mit optionalem Link zur regulären Registrierung.
 */
function auth_tan_get_rate_limit_message(string $stringkey): string {
    global $CFG;

    $registerpart = '';
    if (!empty($CFG->registerauth)) {
        $signupurl = new moodle_url('/login/signup.php');
        $registerpart = html_writer::link(
            $signupurl,
            get_string('ratelimitregisterlink', 'auth_tan')
        );
    }

    return get_string($stringkey, 'auth_tan', $registerpart);
}

/**
 * Ermittelt den Zielkurs und schreibt den User über enrol_tan ein.
 * Bei angegebener $requestedcourseid muss enrol_tan dort aktiv sein (kein stiller Fallback).
 */
function auth_tan_resolve_and_enrol(int $userid, int $requestedcourseid = 0): int {
    global $DB;

    $enrolplugin = enrol_get_plugin('tan');

    // 1. Konkrete courseid wurde übergeben -> muss existieren und enrol_tan aktiv haben.
    if ($requestedcourseid > 0) {
        if ($requestedcourseid != SITEID
            && $DB->record_exists('course', ['id' => $requestedcourseid])
            && $enrolplugin
            && $enrolplugin->enrol_tan_user($requestedcourseid, $userid)) {
            return $requestedcourseid;
        }

        \core\notification::error('Die TAN-Einschreibung ist für diesen Kurs nicht verfügbar.');
        return 1;
    }

    // 2. Keine courseid übergeben -> Fallback auf konfigurierte targetcourseid.
    $fallbackcourseid = (int)(get_config('auth_tan', 'targetcourseid') ?: 1);
    if ($fallbackcourseid > 1
        && $DB->record_exists('course', ['id' => $fallbackcourseid])
        && $enrolplugin
        && $enrolplugin->enrol_tan_user($fallbackcourseid, $userid)) {
        return $fallbackcourseid;
    }

    return 1;
}

// 1. Fehlerhafte URL-Parameter (z. B. ?cour) sofort blockieren.
if (auth_tan_has_malformed_course_param()) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification('Ungültiger oder unvollständiger Kurs-Parameter in der URL.', 'error');
    echo $OUTPUT->footer();
    exit;
}

// 2. Bereits eingeloggte Nutzer (z. B. Admin oder reguläre Accounts) überspringen den TAN-Prozess.
if (isloggedin() && !isguestuser()) {
    $targetcourseid = auth_tan_resolve_and_enrol($USER->id, $courseid);
    redirect(new moodle_url('/course/view.php', ['id' => $targetcourseid]));
}

$mform = new auth_tan_login_form(null, ['courseid' => $courseid]);
$mform->set_data(['courseid' => $courseid]);

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/login/index.php'));
} else if ($data = $mform->get_data()) {
    global $SESSION;

    $submittedcourseid = !empty($data->courseid) ? (int)$data->courseid : $courseid;

    // A) Neue TAN generieren
    if (!empty($data->generatebutton)) {
        if (!auth_tan_check_generate_rate_limit()) {
            \core\notification::error(auth_tan_get_rate_limit_message('ratelimiterror'));
            redirect(new moodle_url('/auth/tan/index.php', $submittedcourseid > 0 ? ['courseid' => $submittedcourseid] : []));
        }

        $tanplain = 'TM-' . strtoupper(bin2hex(random_bytes(3)));
        $tanhash = hash('sha256', $tanplain);

        $newuser = new stdClass();
        $newuser->username = core_text::strtolower('tan_user_' . random_string(8));
        $newuser->email = $newuser->username . '@anonymous.local';
        $newuser->firstname = 'Guest';
        $newuser->lastname = 'TAN ' . $tanplain;
        $newuser->auth = 'tan';
        $newuser->confirmed = 1;
        $newuser->timemodified = time();
        $newuser->mnethostid = $CFG->mnet_localhost_id;

        $userid = user_create_user($newuser, false, false);
        $user = $DB->get_record('user', ['id' => $userid], '*', MUST_EXIST);

        $record = new stdClass();
        $record->tanhash = $tanhash;
        $record->userid = $userid;
        $record->ip = getremoteaddr();
        $record->timecreated = time();
        $DB->insert_record('auth_tan_sessions', $record);

        complete_user_login($user);
        $SESSION->auth_tan_current_tan = $tanplain;

        $targetcourseid = auth_tan_resolve_and_enrol($USER->id, $submittedcourseid);
        $courseurl = new moodle_url('/course/view.php', ['id' => $targetcourseid]);

        echo $OUTPUT->header();
        echo $OUTPUT->box_start('generalbox text-center');
        echo "<h3>" . get_string('tancreatedtitle', 'auth_tan') . "</h3>";
        echo "<p>" . get_string('tancreateddesc', 'auth_tan') . "</p>";
        echo "<div style='font-size: 28px; font-weight: bold; margin: 20px 0; padding: 15px; background: #eef2f5; border: 2px dashed #0f6cbf; display: inline-block; border-radius: 8px;'>"
            . s($tanplain)
            . "</div>";
        echo "<p><a href='" . $courseurl->out(false) . "' class='btn btn-primary btn-lg'>"
            . get_string('gotocourse', 'auth_tan')
            . "</a></p>";
        echo $OUTPUT->box_end();
        echo $OUTPUT->footer();
        exit;
    } else if (!empty($data->taninput)) {
        // B) Login mit bestehender TAN
        if (!auth_tan_check_login_rate_limit()) {
            \core\notification::error(auth_tan_get_rate_limit_message('loginratelimiterror'));
            redirect(new moodle_url('/auth/tan/index.php', $submittedcourseid > 0 ? ['courseid' => $submittedcourseid] : []));
        }

        auth_tan_record_login_attempt();

        $tanplain = trim($data->taninput);
        $tanhash = hash('sha256', $tanplain);

        $sessionrecord = $DB->get_record('auth_tan_sessions', ['tanhash' => $tanhash]);
        if ($sessionrecord) {
            $user = $DB->get_record('user', ['id' => $sessionrecord->userid, 'deleted' => 0, 'suspended' => 0]);

            if ($user) {
                // Sobald der Account bestätigt wurde, TAN-Session löschen und TAN-Login sperren.
                if ((int)$user->confirmed === 1 && $user->auth !== 'tan') {
                    $DB->delete_records('auth_tan_sessions', ['id' => $sessionrecord->id]);
                    \core\notification::error(get_string('accountalreadyconfirmed', 'auth_tan'));
                } else {
                    complete_user_login($user);
                    $SESSION->auth_tan_current_tan = $tanplain;

                    $targetcourseid = auth_tan_resolve_and_enrol($USER->id, $submittedcourseid);
                    redirect(new moodle_url('/course/view.php', ['id' => $targetcourseid]));
                }
            } else {
                \core\notification::error(get_string('invaliddtan', 'auth_tan'));
            }
        } else {
            \core\notification::error(get_string('invaliddtan', 'auth_tan'));
        }
    }
}

echo $OUTPUT->header();
$mform->display();
echo $OUTPUT->footer();