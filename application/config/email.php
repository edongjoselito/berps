<?php defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Email accounts, in the order they are tried. If the first one cannot send,
 * the next one takes over automatically (see libraries/MY_Email.php).
 * Change the order or add more accounts here.
 */
$emailAccounts = array(
    array(
        'smtp_host'   => 'smtp.hostinger.com',
        'smtp_user'   => 'sales@berps.online',
        'smtp_pass'   => '@Moth34board',
        'smtp_port'   => 465,
        'smtp_crypto' => 'ssl',
    ),
    array(
        // Not mail.softtechservices.net: that name points to Zoho webmail.
        'smtp_host'   => 'softtechservices.net',
        'smtp_user'   => 'berps@softtechservices.net',
        'smtp_pass'   => '@Moth34boards',
        'smtp_port'   => 465,
        'smtp_crypto' => 'ssl',
    ),
);

$config = $emailAccounts[0];
$config['smtp_fallbacks'] = array_slice($emailAccounts, 1);

$config['protocol']     = 'smtp';
$config['from_name']    = 'BERPS';
$config['smtp_timeout'] = 10;
$config['mailtype']     = 'html';
$config['charset']      = 'utf-8';
$config['newline']      = "\r\n";
$config['crlf']         = "\r\n";
$config['wordwrap']     = true;
