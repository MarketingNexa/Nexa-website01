<?php
// Copy this file to mail-config.php (same folder) and fill in the password.
// mail-config.php must stay OUTSIDE the website folder and must never be committed to Git.
//   Local PC : C:\Users\ADMIN\source\repos\Nexa-website01\mail-config.php
//   Server   : the folder ABOVE the website root, e.g. /var/www/mail-config.php
//              when the site is in /var/www/nexavue-website-seo-updated/
return array(
	'host'       => 'smtpout.secureserver.net', // GoDaddy SMTP
	'port'       => 465,
	'encryption' => 'ssl',                       // 'ssl' for port 465, 'tls' for port 587
	'username'   => 'sales@nexavuetechnologies.com',
	'password'   => 'sales@',                          // the sales@ mailbox password
	'from'       => 'sales@nexavuetechnologies.com',
);
