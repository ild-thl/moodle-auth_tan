<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'TAN Gast-Login';

// Login & TAN-Generierung
$string['existingtan'] = 'Mit bestehender TAN anmelden';
$string['entertan'] = 'Ihre TAN eingeben';
$string['newtanheader'] = 'Neuen Gast-Zugang anlegen';
$string['newtandescent'] = 'Sie haben noch keine TAN? Generieren Sie hier einen neuen, anonymen Zugang, um Ihren Fortschritt zu speichern.';
$string['generatenewtan'] = 'Neue TAN generieren';
$string['tancreatedtitle'] = 'Ihr anonymer Zugang wurde erstellt!';
$string['tancreateddesc'] = 'Bitte schreiben Sie sich folgende TAN gut auf. Sie benötigen sie zwingend, um später an diesen Account und Ihren Fortschritt zurückzukehren:';
$string['gotocourse'] = 'Direkt zum Kurs';
$string['accountalreadyconfirmed'] = 'Dieser Account wurde bereits bestätigt. Bitte loggen Sie sich regulär mit Ihren Zugangsdaten ein.';

// Fehler & Rate Limiting
$string['invaliddtan'] = 'Die eingegebene TAN ist ungültig oder existiert nicht.';
$string['ratelimiterror'] = 'Zu viele Anfragen von Ihrer IP-Adresse. Bitte versuchen Sie es in einigen Minuten erneut{$a}.';
$string['generate_max_attempts'] = 'Max. TAN-Generierungen pro IP';
$string['generate_max_attempts_desc'] = 'Maximale Anzahl neu erstellter TANs pro IP-Adresse innerhalb des Zeitfensters.';
$string['generate_window_seconds'] = 'Zeitfenster TAN-Generierung (Sekunden)';
$string['generate_window_seconds_desc'] = 'Zeitraum in Sekunden für das Limit bei der TAN-Generierung (z. B. 900 für 15 Minuten).';
$string['login_max_attempts'] = 'Max. TAN-Login-Versuche pro IP';
$string['login_max_attempts_desc'] = 'Maximale Anzahl an TAN-Login-Versuchen pro IP-Adresse innerhalb des Zeitfensters.';
$string['login_window_seconds'] = 'Zeitfenster TAN-Login (Sekunden)';
$string['login_window_seconds_desc'] = 'Zeitraum in Sekunden für das Limit bei TAN-Login-Versuchen (z. B. 900 für 15 Minuten).';
$string['loginratelimiterror'] = 'Zu viele Login-Versuche von Ihrer IP-Adresse. Bitte versuchen Sie es in einigen Minuten erneut{$a}.';
$string['ratelimitregisterlink'] = ' oder erstellen Sie hier einen eigenen Zugang';


// Geplanter Task (Cronjob)
$string['taskcleanup'] = 'Alte TAN-Sitzungen und Ghost-User bereinigen';

// Account-Umwandlung (TAN-Account in regulären Account konvertieren)
$string['upgradeheader'] = 'Account in dauerhaften Zugang umwandeln';
$string['upgradeaccount'] = 'Account jetzt umwandeln';
$string['upgradetitle'] = 'Gast-Account umwandeln';
$string['upgradedesc'] = 'Möchten Sie Ihren anonymen Gast-Account behalten? Hinterlegen Sie hier Ihre E-Mail-Adresse und ein Passwort, um diesen Account in einen regulären Moodle-Zugang umzuwandeln.';
$string['emailasusername'] = 'E-Mail-Adresse als Benutzernamen verwenden';
$string['upgradeemailnotice'] = 'Nach dem Absenden erhalten Sie eine Bestätigungs-E-Mail an Ihre angegebene Adresse. Erst nach Klick auf den Bestätigungslink ist Ihr Account vollständig aktiviert.';
$string['upgradeemailsent'] = 'Bestätigungs-E-Mail erforderlich: Wir haben eine Bestätigungs-E-Mail an <strong>{$a}</strong> gesendet. Bitte bestätigen Sie den Link in der E-Mail, bevor Sie sich regulär anmelden.';
$string['upgradeemailfailed'] = 'Der Account wurde für die E-Mail-Bestätigung vorbereitet, aber die E-Mail konnte nicht versendet werden. Bitte prüfen Sie die Mail-Konfiguration von Moodle.';
$string['upgradeinvalidpassword'] = 'Bitte geben Sie ein gültiges Passwort ein.';
$string['upgradeemailexists'] = 'Diese E-Mail-Adresse wird bereits von einem anderen Account verwendet.';
$string['upgradeusernameexists'] = 'Dieser Benutzername ist bereits vergeben.';
$string['upgradealreadyregular'] = 'Dieser Account ist bereits ein regulärer Account.';
$string['upgradeinvalidusername'] = 'Bitte geben Sie einen gültigen Benutzernamen ein.';

// Ergänzungen für die TAN-Erinnerungsseite und Account-Umwandlung.

$string['remindertitle'] = 'TAN notieren oder Account registrieren';
$string['reminderdesc'] = 'Notieren Sie sich Ihre TAN, um sich später erneut einloggen zu können, oder wandeln Sie Ihren Gastzugang direkt in ein festes Benutzerkonto um.';
$string['remindernotaninsession'] = 'Ihre TAN ist in dieser Sitzung nicht mehr zwischengespeichert. Sie können trotzdem direkt ein festes Konto registrieren oder mit dem Kurs fortfahren.';
$string['reminderupgradebtn'] = 'Jetzt dauerhaft registrieren';

//Plugin-Einstellungen
$string['targetcourseid'] = 'Ziel-Kurs-ID (Fallback)';
$string['targetcourseid_desc'] = 'Fallback-Kurs-ID, zu der Gäste automatisch weitergeleitet und eingeschrieben werden, wenn kein <code>courseid</code>-Parameter in der URL angegeben ist (z. B. <code>3</code>). Für einen direkten Kurslink verwenden Sie das Muster <code>/auth/tan/index.php?courseid=&lt;ID&gt;</code> (entsprechend der Kurs-ID aus <code>course/view.php?id=...</code>). In dem jeweiligen Kurs muss die TAN-Einschreibung aktiv sein.';
$string['cleanup_inactivity'] = 'Inaktive TAN-Zugänge löschen nach';
$string['cleanup_inactivity_desc'] = 'Zeitraum ohne Aktivität, nach dem ungenutzte TAN-Gastzugänge automatisch gelöscht werden (0 = deaktiviert).';