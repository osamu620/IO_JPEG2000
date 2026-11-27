<?php
/*
  JPEG 2000 wrap tool (j2k codestream => jp2)
  (c) 2026/11/27- yoya@awm.jp
*/

if (is_readable('vendor/autoload.php')) {
    require 'vendor/autoload.php';
} else {
    require_once 'IO/JPEG2000.php';
}

$options = getopt("f:i:a");

if ((isset($options['f']) === false) || (is_readable($options['f']) === false)) {
    fprintf(STDERR, "Usage: php jp2wrap.php -f <j2k_file> [-i <icc_file>] [-a] > <jp2_file>\n");
    fprintf(STDERR, "    -i: embed ICC profile (default: sRGB, or greyscale for 1 or 2 components)\n");
    fprintf(STDERR, "    -a: the last component is alpha\n");
    exit(1);
}

$opts = array();
if (isset($options['i'])) {
    $opts['icc'] = file_get_contents($options['i']);
}
if (isset($options['a'])) {
    $opts['alpha'] = true;
}
echo IO_JPEG2000::buildJP2FromCodestream(file_get_contents($options['f']), $opts);

exit(0);
