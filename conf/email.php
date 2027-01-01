<?php defined('BASEPATH') or exit('No direct script access allowed');

// Ynh_mail loads the app credential from outside the document root.
$config['useragent'] = 'Gestionnaire de RDV';
$config['protocol'] = 'smtp';
$config['mailtype'] = 'html';
$config['smtp_host'] = '127.0.0.1';
$config['smtp_port'] = 587;
$config['smtp_auth'] = true;
$config['smtp_crypto'] = 'tls';
$config['smtp_debug'] = 0;
$config['from_address'] = '';
$config['reply_to'] = '';
$config['crlf'] = "\r\n";
$config['newline'] = "\r\n";
