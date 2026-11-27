<?php
/*
  JPEG 2000 colour space tool (set ICC profile or enumerated colour space)
  (c) 2026/11/27- yoya@awm.jp
*/

if (is_readable('vendor/autoload.php')) {
    require 'vendor/autoload.php';
} else {
    require_once 'IO/JPEG2000.php';
}

$options = getopt("f:i:e:");

if ((isset($options['f']) === false) || (is_readable($options['f']) === false) ||
    (isset($options['i']) === isset($options['e']))) {
    fprintf(STDERR, "Usage: php jp2colr.php -f <jp2_file> (-i <icc_file> | -e <enumcs>) > <jp2_file>\n");
    fprintf(STDERR, "    -i: ICC profile, -e: enumerated colour space (16: sRGB, 17: greyscale, 18: sYCC)\n");
    exit(1);
}

$jp2 = new IO_JPEG2000();
$jp2->parse(file_get_contents($options['f']));
if (isset($options['i'])) {
    $jp2->setICCProfile(file_get_contents($options['i']));
} else {
    $jp2->setEnumColourSpace((int) $options['e']);
}
echo $jp2->build();

exit(0);
