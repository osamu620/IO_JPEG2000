<?php
/*
  JPEG 2000 (jp2, j2k) dump tool
  (c) 2026/11/27- yoya@awm.jp
*/

if (is_readable('vendor/autoload.php')) {
    require 'vendor/autoload.php';
} else {
    require_once 'IO/JPEG2000.php';
}

$options = getopt("f:hv");

if ((isset($options['f']) === false) || (is_readable($options['f']) === false)) {
    fprintf(STDERR, "Usage: php jp2dump.php -f <jp2_or_j2k_file> [-h] [-v]\n");
    fprintf(STDERR, "    -h: hexdump box contents and marker segments, -v: print xml box\n");
    exit(1);
}

$jp2 = new IO_JPEG2000();
$jp2->parse(file_get_contents($options['f']));

$opts = array();
if (isset($options['h'])) {
    $opts['hexdump'] = true;
}
if (isset($options['v'])) {
    $opts['verbose'] = true;
}
$jp2->dump($opts);

exit(0);
