<?php
/*
  JPEG 2000 extract tool (codestream, ICC profile)
  (c) 2026/11/27- yoya@awm.jp
*/

if (is_readable('vendor/autoload.php')) {
    require 'vendor/autoload.php';
} else {
    require_once 'IO/JPEG2000.php';
}

$options = getopt("f:ci");

if ((isset($options['f']) === false) || (is_readable($options['f']) === false) ||
    (isset($options['c']) === isset($options['i']))) {
    fprintf(STDERR, "Usage: php jp2extract.php -f <jp2_file> (-c | -i) > <output_file>\n");
    fprintf(STDERR, "    -c: codestream (j2k), -i: ICC profile\n");
    exit(1);
}

$jp2 = new IO_JPEG2000();
$jp2->parse(file_get_contents($options['f']));

if (isset($options['c'])) {
    $codestream = $jp2->getCodestream();
    if (is_null($codestream)) {
        fprintf(STDERR, "Error: no codestream\n");
        exit(1);
    }
    echo $codestream->build();
} else {
    $icc = $jp2->getICCProfile();
    if (is_null($icc)) {
        fprintf(STDERR, "Error: no ICC profile\n");
        exit(1);
    }
    echo $icc;
}

exit(0);
