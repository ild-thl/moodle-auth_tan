<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'TAN Guest Login';

// Login & TAN Generation
$string['existingtan'] = 'Login with existing TAN';
$string['entertan'] = 'Enter your TAN';
$string['newtanheader'] = 'Create new guest access';
$string['newtandescent'] = 'Don\'t have a TAN yet? Generate a new anonymous access here to save your progress.';
$string['generatenewtan'] = 'Generate new TAN';
$string['tancreatedtitle'] = 'Your anonymous access has been created!';
$string['tancreateddesc'] = 'Please write down your TAN carefully. You will need it to return to this account and your progress later:';
$string['gotocourse'] = 'Go directly to course';
$string['accountalreadyconfirmed'] = 'This account has already been confirmed. Please log in regularly with your credentials.';

// Errors & Rate Limiting
$string['invaliddtan'] = 'The entered TAN is invalid or does not exist.';
$string['ratelimiterror'] = 'Too many requests from your IP address. Please try again in a few minutes{$a}.';$string['generate_max_attempts'] = 'Max TAN generations per IP';
$string['generate_max_attempts_desc'] = 'Maximum number of newly generated TANs per IP address within the time window.';
$string['generate_window_seconds'] = 'TAN generation window (seconds)';
$string['generate_window_seconds_desc'] = 'Time window in seconds for TAN generation rate limiting (e.g., 900 for 15 minutes).';
$string['login_max_attempts'] = 'Max TAN login attempts per IP';
$string['login_max_attempts_desc'] = 'Maximum number of TAN login attempts per IP address within the time window.';
$string['login_window_seconds'] = 'TAN login window (seconds)';
$string['login_window_seconds_desc'] = 'Time window in seconds for TAN login rate limiting (e.g., 900 for 15 minutes).';
$string['loginratelimiterror'] = 'Too many login attempts from your IP address. Please try again in a few minutes{$a}.';
$string['ratelimitregisterlink'] = ' or create your own account here';


// Scheduled Task
$string['taskcleanup'] = 'Clean up old TAN sessions and ghost users';

// Account Upgrade (Convert TAN Account to Regular Account)
$string['upgradeheader'] = 'Convert account to permanent access';
$string['upgradeaccount'] = 'Convert account now';
$string['upgradetitle'] = 'Convert Guest Account';
$string['upgradedesc'] = 'Would you like to keep your anonymous guest account? Enter your email address and a password below to convert this into a regular account.';
$string['emailasusername'] = 'Use email address as username';
$string['upgradeemailnotice'] = 'After submitting, a confirmation email will be sent to your address. Your account will only be fully activated after you click the confirmation link.';
$string['upgradeemailsent'] = 'Confirmation email required: We have sent a confirmation email to <strong>{$a}</strong>. Please click the link in the email before logging in with your regular credentials.';
$string['upgradeemailfailed'] = 'The account was prepared for email confirmation, but the email could not be sent. Please check Moodle\'s outgoing mail configuration.';
$string['upgradeinvalidpassword'] = 'Please enter a valid password.';
$string['upgradeemailexists'] = 'This email address is already used by another account.';
$string['upgradeusernameexists'] = 'This username is already taken.';
$string['upgradealreadyregular'] = 'This account is already a regular account.';
$string['upgradeinvalidusername'] = 'Please enter a valid username.';

// Additions for the TAN reminder page and account upgrade.

$string['remindertitle'] = 'Note your TAN or register an account';
$string['reminderdesc'] = 'Save your TAN to sign in again later, or upgrade your guest access to a permanent account.';
$string['remindernotaninsession'] = 'Your TAN is no longer cached in this session. You can still register a permanent account or continue to the course.';
$string['reminderupgradebtn'] = 'Register permanently now';

// Plugin Settings
$string['targetcourseid'] = 'Target course ID (fallback)';
$string['targetcourseid_desc'] = 'Fallback course ID to which guests are automatically redirected and enrolled when no <code>courseid</code> parameter is passed in the URL (e.g., <code>3</code>). To link directly to a specific course, use <code>/auth/tan/index.php?courseid=&lt;ID&gt;</code> (matching the course ID from <code>course/view.php?id=...</code>). TAN enrolment must be enabled in the target course.';
$string['cleanup_inactivity'] = 'Delete inactive TAN accounts after';
$string['cleanup_inactivity_desc'] = 'Period of inactivity after which unused TAN guest accounts are automatically deleted (0 = disabled).';