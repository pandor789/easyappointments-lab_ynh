<?php defined('BASEPATH') or exit('No direct script access allowed');

// YunoHost loopback fallback. The administrator's verified profile takes precedence.
$config['useragent'] = 'Gestionnaire de RDV';
$config['protocol'] = 'smtp';
$config['mailtype'] = 'html';
$config['smtp_host'] = '127.0.0.1';
$config['smtp_port'] = 25;
$config['smtp_auth'] = false;
$config['smtp_crypto'] = '';
$config['smtp_debug'] = 0;
$config['from_address'] = '';
$config['reply_to'] = '';
$config['crlf'] = "\r\n";
$config['newline'] = "\r\n";
