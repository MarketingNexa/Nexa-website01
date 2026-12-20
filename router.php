<?php
// Local preview with PHP. Mimics the nginx clean-URL rules (NGINX-PRETTY-URLS.conf).
// Start:  php -S localhost:8080 -t nexavue-website-seo-updated router.php
// Not deployed: lives outside the website folder.
$root = __DIR__ . '/nexavue-website-seo-updated';
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

if (strpos($path, '..') !== false || strpos($path, '/lib/') === 0) {
	http_response_code(403);
	exit('Forbidden');
}
if ($path === '/index.html') { header('Location: /', true, 301); exit; }
if (substr($path, -5) === '.html' && $path !== '/google2943aae5501ed935.html') {
	header('Location: ' . substr($path, 0, -5) . '/', true, 301);
	exit;
}
if ($path === '/thank-you/') { require $root . '/thank-you.php'; exit; }
if (is_file($root . $path)) {
	return false; // real file: static files are served, .php files are run
}

$page = $path === '/' ? '/index.html' : ($path === '/products/' ? '/products.html' : rtrim($path, '/') . '.html');
if (is_file($root . $page)) {
	header('Content-Type: text/html; charset=UTF-8');
	readfile($root . $page);
	exit;
}
http_response_code(404);
echo '404 Not Found: ' . htmlspecialchars($path);
