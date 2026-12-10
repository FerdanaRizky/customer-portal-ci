<?php

use CodeIgniter\\Boot;

define('FCPATH', __DIR__ . DIRECTORY_SEPARATOR);
define('COMPOSER_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php');

chdir(FCPATH);

// This must run before Composer: aaPanel may restrict open_basedir to public/,
// which otherwise prevents the setup wizard from loading at all.
require FCPATH . 'setup-preflight.php';

if (! is_file(COMPOSER_PATH) || ! is_readable(COMPOSER_PATH)) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Composer dependency is missing or unreadable. Verify that the aaPanel package was fully extracted and that PHP-FPM can read the vendor/ directory.');
}

require_once COMPOSER_PATH;
require FCPATH . '../app/Config/Paths.php';
$paths = new Config\\Paths();

require $paths->systemDirectory . '/Boot.php';

exit(Boot::bootWeb($paths));
