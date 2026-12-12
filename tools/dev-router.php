<?php
// Máy chủ thử nghiệm cục bộ: php -S localhost:8080 tools/dev-router.php  (mô phỏng .htaccess)
$root = dirname(__DIR__);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/(includes|lib|pages|storage|data|tools|docs)(/|$)#', $path) || preg_match('#^/config(\.example)?\.php$#', $path)) { http_response_code(403); exit('Forbidden'); }
$file = $root . $path;
if ($path !== '/' && is_file($file)) {
    if (substr($file, -4) === '.php') { chdir(dirname($file)); require $file; return true; }
    return false;
}
chdir($root);
require $root . '/index.php';
