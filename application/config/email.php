<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Email Configuration
|--------------------------------------------------------------------------
| Never hard-code real SMTP credentials in coursework submissions.
| Put real values in your server environment or local .env setup.
*/

$config['protocol']     = getenv('SMTP_PROTOCOL') ?: 'smtp';
$config['smtp_host']    = getenv('SMTP_HOST') ?: 'ssl://smtp.gmail.com';
$config['smtp_port']    = getenv('SMTP_PORT') ?: 465;
$config['smtp_user']    = getenv('SMTP_USER') ?: '';
$config['smtp_pass']    = getenv('SMTP_PASS') ?: '';

$config['mailtype']     = 'html';
$config['charset']      = 'utf-8';
$config['newline']      = "\r\n";
$config['crlf']         = "\r\n";
$config['smtp_timeout'] = 30;
$config['wordwrap']     = TRUE;