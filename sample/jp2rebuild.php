<?php
/*
  JPEG 2000 (jp2, j2k) rebuild tool (parse and build)
  (c) 2026/11/27- yoya@awm.jp
*/

if (is_readable('vendor/autoload.php')) {
    require 'vendor/autoload.php';
} else {
    require_once 'IO/JPEG2000.php';
}

if ($argc < 2) {
    fprintf(STDERR, "Usage: php jp2rebuild.php <jp2_or_j2k_file> > <output_file>\n");
    exit(1);
}

$jp2 = new IO_JPEG2000();
$jp2->parse(file_get_contents($argv[1]));
echo $jp2->build();

exit(0);
