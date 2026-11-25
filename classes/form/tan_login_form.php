<?php
defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir.'/formslib.php');

class auth_tan_login_form extends moodleform {
    public function definition() {
        global $CFG;
        $mform = $this->_form;

        // Verstecktes Feld für den Zielkurs aus der URL (?courseid=...)
        $mform->addElement('hidden', 'courseid', 0);
        $mform->setType('courseid', PARAM_INT);

        // Sektion 1: Bestehende TAN eingeben
        $mform->addElement('header', 'existingheader', get_string('existingtan', 'auth_tan'));
        $mform->addElement('text', 'taninput', get_string('entertan', 'auth_tan'), ['size' => 30]);
        $mform->setType('taninput', PARAM_TEXT);

        $buttonarray = [];
        $buttonarray[] = $mform->createElement('submit', 'submitbutton', get_string('login'));
        $mform->addGroup($buttonarray, 'buttonar', '', [' '], false);

        // Sektion 2: Neue TAN generieren
        $mform->addElement('header', 'newheader', get_string('newtanheader', 'auth_tan'));
        $mform->addElement('static', 'newdesc', '', get_string('newtandescent', 'auth_tan'));

        // reCAPTCHA nur anzeigen, wenn in Moodle globale Schlüssel hinterlegt sind
        if (!empty($CFG->recaptchapublickey) && !empty($CFG->recaptchaprivatekey)) {
            $mform->addElement('recaptcha', 'recaptcha_element', get_string('recaptcha', 'auth'), ['https' => $CFG->loginhttps]);
            $mform->addRule('recaptcha_element', get_string('missingrecaptchachallengefield', 'error'), 'required', null, 'client');
        }

        $buttonarray2 = [];
        $buttonarray2[] = $mform->createElement('submit', 'generatebutton', get_string('generatenewtan', 'auth_tan'));
        $mform->addGroup($buttonarray2, 'buttonar2', '', [' '], false);
    }
}