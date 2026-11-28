# Contact form deployment requirements

The contact form is a static HTML page that posts to `contact-submit.php`. The handler sends the inquiry notification to `sales@nexavuetechnologies.com`, sends a confirmation to the requester, and redirects to `thank-you.php` after the sales notification is accepted.

## Linux server requirements

- PHP 7.4 or newer must be enabled for both `contact-submit.php` and `thank-you.php` through the site's Nginx/PHP-FPM configuration. Do not serve these files as plain text.
- PHP sessions must work for the PHP-FPM user.
- PHP's `mail()` function and the local sendmail-compatible mail transport must be configured for outbound email. The PHP-FPM user must be able to write to the system temporary directory for the inquiry rate limiter.
- Configure and verify the domain's SPF and DKIM records and check the server mail logs. `mail()` accepting a message means it was accepted by the local mail transport; it does not guarantee delivery to the recipient's inbox.
- The form allows one inquiry per client IP per minute. If the site is behind a reverse proxy, configure Nginx to set the actual client IP before enabling the form.

Deploy `contact.html`, `contact-submit.php`, and `thank-you.php` to the same web root. Then submit a test inquiry with an address you can access and verify both email deliveries and the personalized thank-you page. If the server does not have an outbound mail transport, the form will show an error instead of reporting a false success; configure a mail service before using it.

## Fixing an Nginx 405 response

An Nginx-branded `405 Not Allowed` page means the request is being handled as a static-file POST instead of being passed to PHP-FPM. Check which PHP-FPM socket exists:

```bash
ls -l /run/php/php*-fpm.sock
```

In the active Nginx `server` block for this site, make sure PHP requests are passed to that socket. Replace `php8.1-fpm.sock` below with the exact socket name from the command:

```nginx
location ~ \.php$ {
    try_files $uri =404;
    include snippets/fastcgi-php.conf;
    fastcgi_pass unix:/run/php/php8.1-fpm.sock;
}
```

If the server block already has a PHP `location` that returns 404 or 405, replace that block instead of adding a duplicate. Then validate and reload Nginx:

```bash
sudo nginx -t
sudo systemctl reload nginx
```

If no PHP-FPM socket exists, install and start PHP-FPM before enabling the form. Do not test by opening `contact-submit.php` directly; submit the Contact form using POST.
