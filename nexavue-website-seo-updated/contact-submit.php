<?php
declare(strict_types=1);

function nexavue_contact_error(int $status, string $title, string $message): void
{
	http_response_code($status);
	header('Content-Type: text/html; charset=UTF-8');
	header('Cache-Control: no-store');
	?>
	<!doctype html>
	<html lang="en">
	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<meta name="robots" content="noindex, nofollow">
		<title><?php echo htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?> | NexaVue</title>
		<style>
			body { margin: 0; padding: 48px 20px; color: #1e293b; background: #f8fafc; font: 16px/1.6 Arial, sans-serif; }
			main { max-width: 640px; margin: 8vh auto; padding: 36px; border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; }
			h1 { margin-top: 0; }
			a { color: #0f766e; }
		</style>
	</head>
	<body>
		<main>
			<h1><?php echo htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></h1>
			<p><?php echo htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></p>
			<p><a href="/contact/">Return to the contact page</a> or email <a href="mailto:sales@nexavuetechnologies.com">sales@nexavuetechnologies.com</a>.</p>
		</main>
	</body>
	</html>
	<?php
	exit;
}

function nexavue_contact_post_value(string $key): string
{
	$value = $_POST[$key] ?? '';

	return is_string($value) ? trim($value) : '';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
	header('Allow: POST');
	nexavue_contact_error(405, 'Method not allowed', 'Please submit the contact form to send an inquiry.');
}

if (nexavue_contact_post_value('company_website') !== '') {
	nexavue_contact_error(400, 'Unable to submit inquiry', 'Please return to the contact page and try again.');
}

$name = trim((string) preg_replace('/[\x00-\x1F\x7F]/', ' ', nexavue_contact_post_value('name')));
$email = nexavue_contact_post_value('email');
$subject = trim((string) preg_replace('/[\r\n\x00-\x1F\x7F]/', ' ', nexavue_contact_post_value('subject')));
$message = str_replace(array("\r\n", "\r"), "\n", nexavue_contact_post_value('message'));
$message = trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $message));

if (
	$name === ''
	|| strlen($name) > 480
	|| strlen($email) > 254
	|| filter_var($email, FILTER_VALIDATE_EMAIL) === false
	|| $subject === ''
	|| strlen($subject) > 600
	|| $message === ''
	|| strlen($message) > 20000
) {
	nexavue_contact_error(422, 'Check your inquiry details', 'Please provide a name, valid email address, subject, and message, then try again.');
}

$ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
if (!is_string($ip_address) || $ip_address === '') {
	error_log('NexaVue contact form: remote address was unavailable.');
	nexavue_contact_error(503, 'Unable to submit inquiry', 'Please email sales@nexavuetechnologies.com and our team will help you.');
}

$rate_limit_path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'nexavue-contact-rate-limit.json';
$rate_limit_file = fopen($rate_limit_path, 'c+');
if ($rate_limit_file === false) {
	error_log('NexaVue contact form: could not open the rate-limit file.');
	nexavue_contact_error(503, 'Unable to submit inquiry', 'Please try again later or email sales@nexavuetechnologies.com.');
}

if (!flock($rate_limit_file, LOCK_EX)) {
	fclose($rate_limit_file);
	error_log('NexaVue contact form: could not lock the rate-limit file.');
	nexavue_contact_error(503, 'Unable to submit inquiry', 'Please try again later or email sales@nexavuetechnologies.com.');
}

$rate_limit_contents = stream_get_contents($rate_limit_file);
if ($rate_limit_contents === false) {
	flock($rate_limit_file, LOCK_UN);
	fclose($rate_limit_file);
	error_log('NexaVue contact form: could not read the rate-limit file.');
	nexavue_contact_error(503, 'Unable to submit inquiry', 'Please try again later or email sales@nexavuetechnologies.com.');
}

$rate_limit_data = $rate_limit_contents === '' ? array() : json_decode($rate_limit_contents, true);
if (!is_array($rate_limit_data)) {
	flock($rate_limit_file, LOCK_UN);
	fclose($rate_limit_file);
	error_log('NexaVue contact form: the rate-limit file contains invalid data.');
	nexavue_contact_error(503, 'Unable to submit inquiry', 'Please try again later or email sales@nexavuetechnologies.com.');
}

$now = time();
$ip_key = hash('sha256', $ip_address);
$last_submission = $rate_limit_data[$ip_key] ?? 0;
if (is_int($last_submission) && $last_submission > $now - 60) {
	flock($rate_limit_file, LOCK_UN);
	fclose($rate_limit_file);
	nexavue_contact_error(429, 'Please wait before submitting again', 'For security, please wait one minute before sending another inquiry.');
}

$rate_limit_data = array_filter(
	$rate_limit_data,
	static function ($timestamp) use ($now): bool {
		return is_int($timestamp) && $timestamp > $now - 600;
	}
);
$rate_limit_data[$ip_key] = $now;
$encoded_rate_limit_data = json_encode($rate_limit_data);
$rate_limit_saved = $encoded_rate_limit_data !== false
	&& ftruncate($rate_limit_file, 0)
	&& rewind($rate_limit_file)
	&& fwrite($rate_limit_file, $encoded_rate_limit_data) === strlen($encoded_rate_limit_data)
	&& fflush($rate_limit_file);
flock($rate_limit_file, LOCK_UN);
fclose($rate_limit_file);

if (!$rate_limit_saved) {
	error_log('NexaVue contact form: could not update the rate-limit file.');
	nexavue_contact_error(503, 'Unable to submit inquiry', 'Please try again later or email sales@nexavuetechnologies.com.');
}

// SMTP settings live in mail-config.php OUTSIDE the website folder (one level above it),
// so the password is never downloadable. Override the location with NEXAVUE_MAIL_CONFIG.
$mail_config_path = getenv('NEXAVUE_MAIL_CONFIG') ?: dirname(__DIR__) . DIRECTORY_SEPARATOR . 'mail-config.php';
$mail_config = is_file($mail_config_path) ? require $mail_config_path : null;
if (
	!is_array($mail_config)
	|| empty($mail_config['host'])
	|| empty($mail_config['username'])
	|| !isset($mail_config['password'])
	|| $mail_config['password'] === ''
) {
	error_log('NexaVue contact form: SMTP settings are missing. Expected them in ' . $mail_config_path);
	nexavue_contact_error(503, 'Email service unavailable', 'Please email sales@nexavuetechnologies.com directly while we resolve this issue.');
}

require __DIR__ . '/lib/PHPMailer/Exception.php';
require __DIR__ . '/lib/PHPMailer/PHPMailer.php';
require __DIR__ . '/lib/PHPMailer/SMTP.php';

if (!session_start()) {
	error_log('NexaVue contact form: could not start a session for the confirmation page.');
	nexavue_contact_error(503, 'Unable to submit inquiry', 'Please try again later or email sales@nexavuetechnologies.com.');
}

$sales_email = 'sales@nexavuetechnologies.com';
// Who receives the inquiry notification. Set 'notify_to' in mail-config.php to override (e.g. while testing).
$notify_email = (string) ($mail_config['notify_to'] ?? $sales_email);
$sender = (string) ($mail_config['from'] ?? $mail_config['username']);
$site_url = 'https://www.nexavuetechnologies.com';

function nexavue_h(string $value): string
{
	return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Sends a plain text + HTML email through the SMTP server from mail-config.php (PHPMailer).
 */
function nexavue_send_mail(array $config, string $to, string $subject, string $text, string $html, string $from_name, string $from, string $reply_to): bool
{
	$mail = new PHPMailer\PHPMailer\PHPMailer(true);
	try {
		$mail->isSMTP();
		$mail->Host = (string) $config['host'];
		$mail->Port = (int) ($config['port'] ?? 465);
		$mail->SMTPAuth = true;
		$mail->Username = (string) $config['username'];
		$mail->Password = (string) $config['password'];
		$mail->SMTPSecure = ($config['encryption'] ?? 'ssl') === 'tls'
			? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS
			: PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
		$mail->Timeout = 20;
		$mail->CharSet = PHPMailer\PHPMailer\PHPMailer::CHARSET_UTF8;

		$mail->setFrom($from, $from_name);
		$mail->addReplyTo($reply_to);
		$mail->addAddress($to);
		$mail->isHTML(true);
		$mail->Subject = $subject;
		$mail->Body = $html;
		$mail->AltBody = $text;

		return $mail->send();
	} catch (PHPMailer\PHPMailer\Exception $e) {
		error_log('NexaVue contact form: SMTP send to ' . $to . ' failed: ' . $mail->ErrorInfo);
		return false;
	}
}

function nexavue_email_layout(string $content_html): string
{
	return '<!doctype html><html><body style="margin:0;padding:0;background:#f1f5f9;">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:32px 12px;">'
		. '<tr><td align="center">'
		. '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">'
		. '<tr><td style="background:#0f766e;padding:24px 32px;font-size:24px;font-weight:800;color:#ffffff;letter-spacing:-0.5px;">NEXA<span style="color:#99f6e4;">VUE</span></td></tr>'
		. '<tr><td style="padding:32px;font-size:15px;line-height:1.6;">' . $content_html . '</td></tr>'
		. '<tr><td style="background:#f8fafc;padding:20px 32px;font-size:12px;color:#64748b;border-top:1px solid #e2e8f0;">'
		. 'NexaVue Technologies &middot; <a href="https://www.nexavuetechnologies.com" style="color:#0f766e;">www.nexavuetechnologies.com</a><br>'
		. '<a href="mailto:sales@nexavuetechnologies.com" style="color:#0f766e;">sales@nexavuetechnologies.com</a> &middot; +91 73918 09187'
		. '</td></tr></table></td></tr></table></body></html>';
}

date_default_timezone_set('Asia/Kolkata');
$submitted_at = date('d M Y, h:i A T');
$first_name = explode(' ', $name)[0];

// ---------- 1) Notification to the sales team ----------
$sales_subject = 'New demo request: ' . $subject . ' (' . $name . ')';
$sales_text = "New inquiry from the website contact form.\n\n"
	. "Name: {$name}\n"
	. "Email: {$email}\n"
	. "Subject: {$subject}\n"
	. "Received: {$submitted_at}\n\n"
	. "Message:\n{$message}\n\n"
	. "Reply to this email to respond to the client directly.\n";
$sales_html = nexavue_email_layout(
	'<h2 style="margin:0 0 16px;font-size:20px;">New demo request</h2>'
	. '<p style="margin:0 0 20px;">A visitor submitted the contact form. Please get in touch within 24 hours.</p>'
	. '<table role="presentation" cellpadding="8" cellspacing="0" style="width:100%;border-collapse:collapse;font-size:14px;">'
	. '<tr><td style="background:#f8fafc;font-weight:bold;width:110px;border:1px solid #e2e8f0;">Name</td><td style="border:1px solid #e2e8f0;">' . nexavue_h($name) . '</td></tr>'
	. '<tr><td style="background:#f8fafc;font-weight:bold;border:1px solid #e2e8f0;">Email</td><td style="border:1px solid #e2e8f0;"><a href="mailto:' . nexavue_h($email) . '" style="color:#0f766e;">' . nexavue_h($email) . '</a></td></tr>'
	. '<tr><td style="background:#f8fafc;font-weight:bold;border:1px solid #e2e8f0;">Subject</td><td style="border:1px solid #e2e8f0;">' . nexavue_h($subject) . '</td></tr>'
	. '<tr><td style="background:#f8fafc;font-weight:bold;border:1px solid #e2e8f0;">Received</td><td style="border:1px solid #e2e8f0;">' . nexavue_h($submitted_at) . '</td></tr>'
	. '</table>'
	. '<p style="margin:24px 0 8px;font-weight:bold;">Message</p>'
	. '<div style="background:#f8fafc;border-left:4px solid #0f766e;padding:14px 16px;white-space:pre-wrap;">' . nl2br(nexavue_h($message)) . '</div>'
	. '<p style="margin:24px 0 0;color:#64748b;font-size:13px;">Tip: just press Reply. It goes straight to the client.</p>'
);

if (!nexavue_send_mail($mail_config, $notify_email, $sales_subject, $sales_text, $sales_html, 'NexaVue Website', $sender, $email)) {
	error_log('NexaVue contact form: sales notification could not be accepted by the mail transport.');
	nexavue_contact_error(503, 'Unable to submit inquiry', 'Your inquiry could not be delivered. Please email sales@nexavuetechnologies.com directly.');
}

// ---------- 2) Thank-you email to the client ----------
$customer_subject = 'Thank you for contacting NexaVue Technologies';
$customer_text = "Hi {$first_name},\n\n"
	. "Thank you for reaching out to NexaVue Technologies. We have received your request and a member of our sales team will contact you within 24 hours (Monday to Saturday) to understand your requirements and schedule your demo.\n\n"
	. "Your request\n"
	. "Subject: {$subject}\n"
	. "Message: {$message}\n\n"
	. "Need something sooner? Reply to this email or call us on +91 73918 09187.\n\n"
	. "Meanwhile, explore our products: {$site_url}/products/\n\n"
	. "Warm regards,\nSales Team\nNexaVue Technologies\n{$site_url}\n";
$customer_html = nexavue_email_layout(
	'<h2 style="margin:0 0 16px;font-size:20px;">Thank you for contacting us, ' . nexavue_h($first_name) . '!</h2>'
	. '<p style="margin:0 0 16px;">We have received your request. A member of our sales team will contact you <strong>within 24 hours</strong> (Monday to Saturday) to understand your requirements and schedule your <strong>free demo</strong>.</p>'
	. '<p style="margin:24px 0 8px;font-weight:bold;">Your request</p>'
	. '<div style="background:#f8fafc;border-left:4px solid #0f766e;padding:14px 16px;font-size:14px;">'
	. '<strong>Subject:</strong> ' . nexavue_h($subject) . '<br><br>' . nl2br(nexavue_h($message))
	. '</div>'
	. '<p style="margin:24px 0 16px;">Need something sooner? Simply reply to this email or call us on <a href="tel:+917391809187" style="color:#0f766e;">+91 73918 09187</a>.</p>'
	. '<p style="margin:0 0 28px;"><a href="' . $site_url . '/products/" style="display:inline-block;background:#0f766e;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 26px;border-radius:999px;">Explore our products</a></p>'
	. '<p style="margin:0;">Warm regards,<br><strong>Sales Team</strong><br>NexaVue Technologies</p>'
);

$customer_email_sent = nexavue_send_mail($mail_config, $email, $customer_subject, $customer_text, $customer_html, 'NexaVue Technologies', $sender, $sales_email);
if (!$customer_email_sent) {
	error_log('NexaVue contact form: customer confirmation could not be accepted by the mail transport.');
}

$_SESSION['nexavue_contact_name'] = $name;
$_SESSION['nexavue_contact_confirmation_sent'] = $customer_email_sent;
session_write_close();

header('Location: /thank-you.php', true, 303);
exit;
