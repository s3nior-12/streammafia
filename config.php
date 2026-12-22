<?php
// Database settings are read from the hosting environment.
define('DB_HOST', getenv('DB_HOST') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: '');
define('DB_USER', getenv('DB_USER') ?: '');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8');

define('SITE_NAME', 'CineHub');
define('BASE_URL', rtrim(getenv('BASE_URL') ?: '', '/'));
define('TMDB_BASE', 'https://api.themoviedb.org/3');
define('TMDB_IMG', 'https://image.tmdb.org/t/p/');
define('SESSION_NAME', 'cinehub_sess');
define('CSRF_KEY', 'cinehub_csrf');