<?php
defined('MOODLE_INTERNAL') || die();

$tasks = [
    [
        'classname' => 'auth_tan\task\cleanup_task',
        'blocking' => 0,
        'minute' => '0',
        'hour' => '2', // Läuft jede Nacht um 2:00 Uhr
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ]
];