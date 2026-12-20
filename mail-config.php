<?php
// Copy this file to the parent folder as mail-config.php and fill in the password.
// Keep mail-config.php OUTSIDE the website folder and never commit it to Git.
//   Local PC : the repository folder above nexavue-website-seo-updated
//   Server   : the folder ABOVE the website root, e.g. /var/www/mail-config.php
//              when the site is in /var/www/nexavue-website-seo-updated/
return array(
        'host'       => 'smtpout.secureserver.net', // GoDaddy SMTP
        'port'       => 465,
        'encryption' => 'ssl',                       // 'ssl' for port 465, 'tls' for port 587
        'username'   => 'sales@nexavuetechnologies.com',
        'password'   => 'Nexavue@2026',                  // the sales@ mailbox password
        'from'       => 'sales@nexavuetechnologies.com',
);