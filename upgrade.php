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
 * Self-service account upgrade for TAN guest users.
 *
 * @package    auth_tan
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->libdir . '/moodlelib.php');
require_once('classes/form/upgrade_form.php');

require_login();

// Nur TAN-Nutzer dürfen diesen Schritt ausführen.
if ($USER->auth !== 'tan') {
    redirect(
        new moodle_url('/'),
        get_string('upgradealreadyregular', 'auth_tan'),
        null,
        \core\output\notification::NOTIFY_INFO
    );
}

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/auth/tan/upgrade.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('upgradetitle', 'auth_tan'));
$PAGE->set_heading($SITE->fullname);

$mform = new \auth_tan\form\upgrade_form();

if ($mform->is_cancelled()) {
    $courseid = get_config('auth_tan', 'targetcourseid') ?: 1;
    redirect(new moodle_url('/course/view.php', ['id' => $courseid]));

} else if ($data = $mform->get_data()) {
    global $DB, $CFG, $SESSION;

    $rawpassword = '';
    if (!empty($data->password)) {
        $rawpassword = $data->password;
    } else if (!empty($_POST['password'])) {
        $rawpassword = $_POST['password'];
    }

    if (empty($rawpassword) || !is_string($rawpassword)) {
        echo $OUTPUT->header();
        echo $OUTPUT->notification(get_string('upgradeinvalidpassword', 'auth_tan'), \core\output\notification::NOTIFY_ERROR);
        $mform->display();
        echo $OUTPUT->footer();
        exit;
    }

    $cleanemail = core_text::strtolower(trim($data->email));

    if (!empty($data->emailasusername)) {
        $finalusername = $cleanemail;
    } else {
        $finalusername = core_text::strtolower(clean_param($data->customusername, PARAM_USERNAME));
    }

    if (empty($finalusername)) {
        echo $OUTPUT->header();
        echo $OUTPUT->notification(get_string('upgradeinvalidusername', 'auth_tan'), \core\output\notification::NOTIFY_ERROR);
        $mform->display();
        echo $OUTPUT->footer();
        exit;
    }

    // 1. Prüfen, ob die E-Mail bereits vergeben ist.
    if (empty($CFG->allowaccountssameemail) &&
        $DB->record_exists_select('user', 'LOWER(email) = ? AND id != ? AND deleted = 0', [$cleanemail, $USER->id])) {
        echo $OUTPUT->header();
        echo $OUTPUT->notification(get_string('upgradeemailexists', 'auth_tan'), \core\output\notification::NOTIFY_ERROR);
        $mform->display();
        echo $OUTPUT->footer();
        exit;
    }

    // 2. Prüfen, ob der Benutzername bereits vergeben ist.
    if ($DB->record_exists_select('user', 'LOWER(username) = ? AND id != ? AND deleted = 0', [$finalusername, $USER->id])) {
        echo $OUTPUT->header();
        echo $OUTPUT->notification(get_string('upgradeusernameexists', 'auth_tan'), \core\output\notification::NOTIFY_ERROR);
        $mform->display();
        echo $OUTPUT->footer();
        exit;
    }

    // 3. Passwort gegen Moodle-Passwortrichtlinie prüfen.
    $errmsg = '';
    if (!check_password_policy($rawpassword, $errmsg)) {
        echo $OUTPUT->header();
        echo $OUTPUT->notification($errmsg ?: get_string('upgradeinvalidpassword', 'auth_tan'), \core\output\notification::NOTIFY_ERROR);
        $mform->display();
        echo $OUTPUT->footer();
        exit;
    }

    // Benutzerdaten aus der DB laden und auf unbestätigten E-Mail-Account umstellen.
    $user = $DB->get_record('user', ['id' => $USER->id], '*', MUST_EXIST);
    $secret = random_string(15);
    $localhostid = (int)$CFG->mnet_localhost_id;

    $user->username = $finalusername;
    $user->firstname = clean_param($data->firstname, PARAM_NOTAGS);
    $user->lastname = clean_param($data->lastname, PARAM_NOTAGS);
    $user->email = $cleanemail;
    $user->auth = 'email';
    $user->confirmed = 0;
    $user->secret = $secret;
    $user->mnethostid = $localhostid;

    user_update_user($user, false);

    // Sicherstellen, dass auth, confirmed, secret und mnethostid exakt in der DB stehen.
    $DB->update_record('user', (object)[
        'id' => $user->id,
        'auth' => 'email',
        'confirmed' => 0,
        'secret' => $secret,
        'mnethostid' => $localhostid,
    ]);

    // Frischen Datensatz laden und Passwort setzen.
    $updateduser = $DB->get_record('user', ['id' => $user->id], '*', MUST_EXIST);
    update_internal_user_password($updateduser, $rawpassword);

    // Nach Passwort-Update erneut laden, damit send_confirmation_email den aktuellen Stand nutzt.
    $updateduser = $DB->get_record('user', ['id' => $user->id], '*', MUST_EXIST);

    // TAN-Session bleibt vorerst bestehen, solange confirmed = 0 ist.
    // Nach erfolgter Bestätigung (confirmed = 1) wird sie in index.php gelöscht/blockiert.

    // Standard-Bestätigungs-E-Mail von Moodle versenden.
    $mailsent = send_confirmation_email($updateduser);

    // Laufende Ghost-Session beenden, da der Account bis zur Bestätigung unbestätigt ist.
    require_logout();

    // Zwischengespeicherte TAN aus der Sitzung entfernen.
    unset($SESSION->auth_tan_current_tan);

    echo $OUTPUT->header();
    echo $OUTPUT->box_start('generalbox');
    if ($mailsent) {
        echo $OUTPUT->heading(get_string('upgradetitle', 'auth_tan'));
        echo $OUTPUT->notification(
            get_string('upgradeemailsent', 'auth_tan', s($cleanemail)),
            \core\output\notification::NOTIFY_INFO
        );
    } else {
        echo $OUTPUT->notification(
            get_string('upgradeemailfailed', 'auth_tan'),
            \core\output\notification::NOTIFY_ERROR
        );
    }
    echo "<p><a href='" . new moodle_url('/login/index.php') . "' class='btn btn-primary'>" . get_string('login') . "</a></p>";
    echo $OUTPUT->box_end();
    echo $OUTPUT->footer();
    exit;
}

// Formular anzeigen (inkl. Hinweis auf die E-Mail-Bestätigung).
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('upgradetitle', 'auth_tan'));
echo "<p>" . get_string('upgradedesc', 'auth_tan') . "</p>";
echo $OUTPUT->notification(
    get_string('upgradeemailnotice', 'auth_tan'),
    \core\output\notification::NOTIFY_INFO
);

$mform->display();

echo $OUTPUT->footer();