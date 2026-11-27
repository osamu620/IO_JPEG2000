<?php
/*
  JPEG 2000 comment tool (COM marker)
  (c) 2026/11/27- yoya@awm.jp
*/

if (is_readable('vendor/autoload.php')) {
    require 'vendor/autoload.php';
} else {
    require_once 'IO/JPEG2000.php';
}

$options = getopt("f:a:d");

if ((isset($options['f']) === false) || (is_readable($options['f']) === false)) {
    fprintf(STDERR, "Usage: php jp2comment.php -f <jp2_or_j2k_file> [-d] [-a <text>] [> <output_file>]\n");
    fprintf(STDERR, "    no option: list comments, -d: delete comments, -a: add a comment\n");
    exit(1);
}

$jp2 = new IO_JPEG2000();
$jp2->parse(file_get_contents($options['f']));
$codestream = $jp2->getCodestream();
if (is_null($codestream)) {
    fprintf(STDERR, "Error: no codestream\n");
    exit(1);
}

if ((! isset($options['d'])) && (! isset($options['a']))) {
    foreach ($codestream->getComments() as $comment) {
        echo $comment.PHP_EOL;
    }
    exit(0);
}
if (isset($options['d'])) {
    $codestream->removeComments();
}
if (isset($options['a'])) {
    $codestream->addComment($options['a']);
}
echo $jp2->build();

exit(0);
