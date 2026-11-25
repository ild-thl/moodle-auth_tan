<?php
defined('MOODLE_INTERNAL') || die();

function xmldb_auth_tan_uninstall() {
    global $DB;
    $dbman = $DB->get_manager();
    
    // Unsere benutzerdefinierte Tabelle automatisch löschen
    $table = new xmldb_table('auth_tan_sessions');
    if ($dbman->table_exists($table)) {
        $dbman->drop_table($table);
    }
    
    return true;
}