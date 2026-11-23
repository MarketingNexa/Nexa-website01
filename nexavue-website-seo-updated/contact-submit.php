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
			<p><a href="/contact.html">Return to the contact page</a> or email <a href="mailto:sales@nexavuetechnologies.com">sales@nexavuetechnologies.com</a>.</p>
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

if (!function_exists('mail')) {
	error_log('NexaVue contact form: PHP mail() is unavailable.');
	nexavue_contact_error(503, 'Email service unavailable', 'Please email sales@nexavuetechnologies.com directly while we resolve this issue.');
}

if (!session_start()) {
	error_log('NexaVue contact form: could not start a session for the confirmation page.');
	nexavue_contact_error(503, 'Unable to submit inquiry', 'Please try again later or email sales@nexavuetechnologies.com.');
}

$sales_email = 'sales@nexavuetechnologies.com';
$sender = 'sales@nexavuetechnologies.com';
$sales_headers = implode(
	"\r\n",
	array(
		'From: NexaVue Website <' . $sender . '>',
		'Reply-To: ' . $email,
		'MIME-Version: 1.0',
		'Content-Type: text/plain; charset=UTF-8',
	)
);
$customer_headers = implode(
	"\r\n",
	array(
		'From: NexaVue Technologies <' . $sender . '>',
		'Reply-To: ' . $sales_email,
		'MIME-Version: 1.0',
		'Content-Type: text/plain; charset=UTF-8',
	)
);
$sales_body = "Inquiry registered by {$name}, kindly contact as soon as possible.\n\n"
	. "Name: {$name}\n"
	. "Email: {$email}\n"
	. "Subject: {$subject}\n\n"
	. "Message:\n{$message}\n";
$customer_body = "Thank you for contacting NexaVue. Our sales team will contact you within the next 24 hours.\n";
$mail_parameters = '-f' . $sender;

if (!@mail($sales_email, 'New website inquiry', $sales_body, $sales_headers, $mail_parameters)) {
	error_log('NexaVue contact form: sales notification could not be accepted by the mail transport.');
	nexavue_contact_error(503, 'Unable to submit inquiry', 'Your inquiry could not be delivered. Please email sales@nexavuetechnologies.com directly.');
}

$customer_email_sent = @mail($email, 'Thank you for contacting NexaVue', $customer_body, $customer_headers, $mail_parameters);
if (!$customer_email_sent) {
	error_log('NexaVue contact form: customer confirmation could not be accepted by the mail transport.');
}

$_SESSION['nexavue_contact_name'] = $name;
$_SESSION['nexavue_contact_confirmation_sent'] = $customer_email_sent;
session_write_close();

header('Location: /thank-you.php', true, 303);
exit;
