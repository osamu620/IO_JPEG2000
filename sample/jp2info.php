<?php
/*
  JPEG 2000 (jp2, j2k) summary tool
  (c) 2026/11/27- yoya@awm.jp
*/

if (is_readable('vendor/autoload.php')) {
    require 'vendor/autoload.php';
} else {
    require_once 'IO/JPEG2000.php';
}

if ($argc < 2) {
    fprintf(STDERR, "Usage: php jp2info.php <jp2_or_j2k_file>\n");
    exit(1);
}

$jp2 = new IO_JPEG2000();
$jp2->parse(file_get_contents($argv[1]));

foreach ($jp2->getInfo() as $name => $value) {
    if ($name === 'Components') {
        foreach ($value as $i => $c) {
            echo "Component[$i]: depth:{$c['Depth']}".($c['Signed'] ? ' signed' : '')." subsampling:{$c['XRsiz']}x{$c['YRsiz']}".PHP_EOL;
        }
    } elseif ($name === 'Comments') {
        foreach ($value as $comment) {
            echo "Comment: $comment".PHP_EOL;
        }
    } else {
        echo "$name: $value".PHP_EOL;
    }
}
$warnings = $jp2->warnings;
$codestream = $jp2->getCodestream();
if (! is_null($codestream)) {
    $warnings = array_merge($warnings, $codestream->warnings);
}
foreach ($warnings as $warning) {
    echo "Warning: $warning".PHP_EOL;
}

exit(0);
