<?php
declare(strict_types=1);

if (!session_start()) {
	http_response_code(500);
	exit('Unable to load the inquiry confirmation page.');
}

$name = $_SESSION['nexavue_contact_name'] ?? '';
$confirmation_sent = $_SESSION['nexavue_contact_confirmation_sent'] ?? false;
unset($_SESSION['nexavue_contact_name'], $_SESSION['nexavue_contact_confirmation_sent']);
session_write_close();

if (!is_string($name) || $name === '') {
	header('Location: /contact.html', true, 303);
	exit;
}

$safe_name = htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$confirmation_sent = $confirmation_sent === true;
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<title>Thank You for Your Inquiry | NexaVue Technologies</title>
	<link rel="icon" type="image/x-icon" href="/assets/favicon.ico">
	<script src="https://cdn.tailwindcss.com"></script>
	<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
	<style>
		body { font-family: Inter, "Segoe UI", Arial, sans-serif; color: #1e293b; }
		h1, h2 { font-family: "Plus Jakarta Sans", Inter, "Segoe UI", Arial, sans-serif; }
	</style>
</head>
<body class="min-h-screen bg-slate-50">
	<header class="border-b border-slate-200 bg-white">
		<div class="mx-auto flex h-20 max-w-6xl items-center justify-between px-6">
			<a href="/index.html" class="text-2xl font-extrabold tracking-tighter text-slate-800" aria-label="NexaVue home">
				NEXA<span class="text-teal-700">VUE</span>
			</a>
			<a href="/contact.html" class="font-semibold text-teal-700 hover:text-teal-800">Contact</a>
		</div>
	</header>
	<main class="px-6 py-20">
		<section class="mx-auto max-w-2xl rounded-2xl border border-slate-100 bg-white p-8 text-center shadow-xl sm:p-12">
			<div class="mx-auto mb-6 flex h-16 w-16 items-center justify-center rounded-full bg-teal-50 text-3xl font-bold text-teal-700" aria-hidden="true">&#10003;</div>
			<p class="mb-3 text-sm font-bold uppercase tracking-widest text-teal-700">Inquiry received</p>
			<h1 class="mb-5 text-3xl font-extrabold tracking-tight sm:text-4xl">Thank you, <?php echo $safe_name; ?>.</h1>
			<p class="text-lg leading-relaxed text-slate-600">Our sales team will contact you within the next 24 hours.</p>
			<?php if (!$confirmation_sent) : ?>
				<p class="mt-5 text-sm text-slate-600">We could not send a confirmation email to your address. Our team has received your inquiry; please check your email address or contact <a class="font-semibold text-teal-700 underline" href="mailto:sales@nexavuetechnologies.com">sales@nexavuetechnologies.com</a>.</p>
			<?php else : ?>
				<p class="mt-3 text-sm text-slate-500">A confirmation email has been sent to the address you provided.</p>
			<?php endif; ?>
			<a href="/index.html" class="mt-8 inline-block rounded-full bg-teal-700 px-8 py-3 font-bold text-white transition hover:bg-teal-800">Back to Home</a>
		</section>
	</main>
</body>
</html>
