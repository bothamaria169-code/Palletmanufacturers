<?php
declare(strict_types=1);

/** Google Merchant Center product feed: /feed/google.xml (see .htaccess) or /feed.php */
require_once __DIR__ . '/includes/boot.php';

header('Content-Type: application/xml; charset=UTF-8');
header('X-Robots-Tag: noindex');
header('Cache-Control: public, max-age=3600');
echo googleFeedXml();
