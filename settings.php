<?php
defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_configtext(
        'auth_tan/targetcourseid',
        get_string('targetcourseid', 'auth_tan'),
        get_string('targetcourseid_desc', 'auth_tan'),
        '2',
        PARAM_INT
    ));


// Max. neue TANs pro IP im Zeitfenster (Standard: 3).
$settings->add(new admin_setting_configtext(
    'auth_tan/generate_max_attempts',
    get_string('generate_max_attempts', 'auth_tan'),
    get_string('generate_max_attempts_desc', 'auth_tan'),
    3,
    PARAM_INT
));

// Zeitfenster für TAN-Generierung in Sekunden (Standard: 900 = 15 Minuten).
$settings->add(new admin_setting_configtext(
    'auth_tan/generate_window_seconds',
    get_string('generate_window_seconds', 'auth_tan'),
    get_string('generate_window_seconds_desc', 'auth_tan'),
    900,
    PARAM_INT
));

// Max. TAN-Login-Versuche pro IP im Zeitfenster (Standard: 10).
$settings->add(new admin_setting_configtext(
    'auth_tan/login_max_attempts',
    get_string('login_max_attempts', 'auth_tan'),
    get_string('login_max_attempts_desc', 'auth_tan'),
    10,
    PARAM_INT
));

// Zeitfenster für TAN-Login-Versuche in Sekunden (Standard: 900 = 15 Minuten).
$settings->add(new admin_setting_configtext(
    'auth_tan/login_window_seconds',
    get_string('login_window_seconds', 'auth_tan'),
    get_string('login_window_seconds_desc', 'auth_tan'),
    900,
    PARAM_INT
));

// Aufbewahrungsdauer inaktiver TAN-Zugänge (Standard: 2 Tage, intern in Sekunden gespeichert).
$settings->add(new admin_setting_configduration(
    'auth_tan/cleanup_inactivity',
    get_string('cleanup_inactivity', 'auth_tan'),
    get_string('cleanup_inactivity_desc', 'auth_tan'),
    2 * DAYSECS,
    DAYSECS
));

}

