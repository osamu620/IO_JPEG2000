<?php
/*
 * regression tests (no dependency)
 * usage: php tests/run.php
 *   IO_Bit is loaded from vendor/ (composer install) or include_path.
 */

$root = dirname(dirname(__FILE__));
if (is_readable($root.'/vendor/autoload.php')) {
    require_once $root.'/vendor/autoload.php';
}
set_include_path($root.PATH_SEPARATOR.get_include_path());
require_once 'IO/JPEG2000.php';

$failed = 0;
$passed = 0;

function check($name, $expect, $actual) {
    global $failed, $passed;
    if ($expect === $actual) {
        $passed++;
        return;
    }
    $failed++;
    echo "FAIL: $name".PHP_EOL;
    echo "  expect: ".var_export($expect, true).PHP_EOL;
    echo "  actual: ".var_export($actual, true).PHP_EOL;
}

function marker($code, $payload) {
    return pack('nn', $code, strlen($payload) + 2).$payload;
}
function box($type, $content, $xl = false) {
    if ($xl) {
        return pack('N', 1).$type.pack('NN', 0, strlen($content) + 16).$content;
    }
    return pack('N', strlen($content) + 8).$type.$content;
}
// minimal codestream: $csiz components, 1 tile, 2 tile-parts ($psot false: Psot of the last tile-part is 0)
function codestream($csiz = 3, $psot = true) {
    $siz = pack('nNNNNNNNNn', 0, 64, 48, 0, 0, 64, 48, 0, 0, $csiz).str_repeat("\x07\x01\x01", $csiz);
    $cod = "\x01\x00\x00\x01\x01".  "\x01\x04\x04\x00\x01"."\x77\x88";  // precincts, LRCP, 1 layer, MCT, 1 level, 5-3
    $qcd = "\x40"."\x40\x48\x48\x50";  // no quantization, guard 2, 4 exponents
    $coc = (($csiz < 257) ? "\x01" : "\x01\x00")."\x00"."\x01\x04\x04\x00\x00";
    $data = "\xFF\x4F".marker(0xFF51, $siz).marker(0xFF52, $cod).marker(0xFF5C, $qcd).marker(0xFF53, $coc).
        marker(0xFF64, "\x00\x01comment");
    $tp1 = "\xFF\x93".'abcd';
    $tp2 = "\xFF\x93".'efghij';
    $data .= marker(0xFF90, pack('nNCC', 0, 12 + strlen($tp1), 0, 2)).$tp1;
    $data .= marker(0xFF90, pack('nNCC', 0, $psot ? 12 + strlen($tp2) : 0, 1, 2)).$tp2;
    return $data."\xFF\xD9";
}

/*
 * codestream
 */
$data = codestream();
$cs = new IO_JPEG2000_Codestream();
$cs->parse($data);
check('no warnings', array(), $cs->warnings);
check('main header markers', array('SOC', 'SIZ', 'COD', 'QCD', 'COC', 'COM'),
      array_map(function($m) { return $m['name']; }, $cs->mainHeader));
$siz = $cs->getMarker('SIZ')['fields'];
check('SIZ', array(64, 48, 3, 8), array($siz['Xsiz'], $siz['Ysiz'], $siz['Csiz'], ($siz['Components'][0]['Ssiz'] & 0x7F) + 1));
$cod = $cs->getMarker('COD')['fields'];
check('COD precincts', array(array('PPx' => 7, 'PPy' => 7), array('PPx' => 8, 'PPy' => 8)), $cod['PrecinctSizes']);
check('COD code-block', array(1, 4, 4, 1), array($cod['Levels'], $cod['xcb'], $cod['ycb'], $cod['Transformation']));
$qcd = $cs->getMarker('QCD')['fields'];
check('QCD', array(0, 2, array(8, 9, 9, 10)), array($qcd['Style'], $qcd['GuardBits'],
      array_map(function($s) { return $s['Exponent']; }, $qcd['StepSizes'])));
check('COM', array('comment'), $cs->getComments());
check('tile-parts', array('abcd', 'efghij'), array($cs->tileParts[0]['data'], $cs->tileParts[1]['data']));
check('EOC', true, $cs->eoc);
check('rebuild', $data, $cs->build());
// build from fields
foreach ($cs->mainHeader as $idx => $m) {
    $cs->mainHeader[$idx]['data'] = null;
}
check('rebuild from fields', $data, $cs->build());

// Psot recalculated after a tile-part header change
$cs->tileParts[0]['markers'] = array($cs->tileParts[0]['markers'][0],
    array('marker' => 0xFF64, 'name' => 'COM', 'offset' => null, 'data' => "\x00\x01xyz", 'fields' => null),
    $cs->tileParts[0]['markers'][1]);
$cs2 = new IO_JPEG2000_Codestream();
$cs2->parse($cs->build());
check('Psot recalculated', array(array(), 12 + 9 + 6, 'abcd'),
      array($cs2->warnings, $cs2->tileParts[0]['markers'][0]['fields']['Psot'], $cs2->tileParts[0]['data']));

// comments
$cs->removeComments();
$cs->addComment('new');
$cs2->parse($cs->build());
check('comment replaced', array('new'), $cs2->getComments());

// Psot 0 (the last tile-part extends to EOC)
$data = codestream(3, false);
$cs->parse($data);
check('Psot 0', array(array(), 'efghij', true), array($cs->warnings, $cs->tileParts[1]['data'], $cs->eoc));
check('Psot 0 rebuild', $data, $cs->build());

// Csiz >= 257: component index is 2 bytes
$data = codestream(300);
$cs->parse($data);
check('Csiz 300 COC', array(array(), 256), array($cs->warnings, $cs->getMarker('COC')['fields']['Ccoc']));
check('Csiz 300 rebuild', $data, $cs->build());

// truncated
$cs->parse(substr(codestream(), 0, -5));
check('truncated warnings', true, count($cs->warnings) > 0);

/*
 * JP2 boxes
 */
$ihdr = box('ihdr', pack('NNnCCCC', 48, 64, 3, 7, 7, 0, 0));
$colr = box('colr', "\x01\x00\x00".pack('N', 16));
$res = box('res ', box('resc', pack('nnnncc', 3937, 1, 3937, 1, 0, 0)));
$jp2 = IO_JPEG2000::JP2_SIGNATURE.box('ftyp', 'jp2 '.pack('N', 0).'jp2 ').box('jp2h', $ihdr.$colr.$res).
    box('xml ', '<x/>').box('jp2c', codestream());
$j = new IO_JPEG2000();
$j->parse($jp2);
check('jp2 no warnings', array(), $j->warnings);
check('jp2 boxes', array('jP  ', 'ftyp', 'jp2h', 'xml ', 'jp2c'), array_map(function($b) { return $b->type; }, $j->boxes));
check('ihdr', array(48, 64, 3), array($j->find('jp2h/ihdr')->fields['HEIGHT'], $j->find('jp2h/ihdr')->fields['WIDTH'], $j->find('jp2h/ihdr')->fields['NC']));
$info = $j->getInfo();
check('info', array('JP2', 'sRGB', 64, 48, '100.00x100.00 dpi'),
      array($info['Format'], $info['ColourSpace'], $info['Width'], $info['Height'], $info['CaptureResolution']));
check('jp2 rebuild', $jp2, $j->build());
foreach ($j->find('jp2h')->boxes as $b) {
    if (! is_null($b->fields)) {
        $b->data = null;
    }
}
check('jp2 rebuild from fields', $jp2, $j->build());

// ICC profile
$icc = str_repeat("\x01", 128);
$j->setICCProfile($icc);
$j2 = new IO_JPEG2000();
$j2->parse($j->build());
check('ICC set', array($icc, 2), array($j2->getICCProfile(), $j2->find('jp2h/colr')->fields['METH']));
$j2->setEnumColourSpace(17);
$j2->parse($j2->build());
check('enum colour space', array(null, 17), array($j2->getICCProfile(), $j2->find('jp2h/colr')->fields['EnumCS']));

// XLBox and LBox 0
$jp2 = IO_JPEG2000::JP2_SIGNATURE.box('ftyp', 'jp2 '.pack('N', 0).'jp2 ', true).box('jp2h', $ihdr.$colr).
    pack('N', 0).'jp2c'.codestream();
$j->parse($jp2);
check('XLBox, LBox 0', array(array(), 16, true), array($j->warnings, $j->boxes[1]->headerLength, $j->boxes[3]->lboxZero));
check('XLBox, LBox 0 rebuild', $jp2, $j->build());

// truncated box
$j->parse(substr($jp2, 0, 45));
check('truncated box', true, count($j->warnings) > 0);

// wrap a codestream
$j->parse(IO_JPEG2000::buildJP2FromCodestream(codestream(4), array('alpha' => true)));
$info = $j->getInfo();
check('wrap', array(array(), 'sRGB', 'opacity', 4, 7), array($j->warnings, $info['ColourSpace'], $info['Alpha'],
      $j->find('jp2h/ihdr')->fields['NC'], $j->find('jp2h/ihdr')->fields['BPC']));
check('wrap codestream', codestream(4), $j->getCodestream()->build());

// not JPEG 2000
try {
    $j->parse('GIF89a');
    check('not JPEG 2000 throws', true, false);
} catch (IO_JPEG2000_Exception $e) {
    check('not JPEG 2000 throws', true, true);
}

/*
 * test files: parse -> build is byte exact
 */
foreach (glob($root.'/test/*.{jp2,j2k}', GLOB_BRACE) as $file) {
    $data = file_get_contents($file);
    $j = new IO_JPEG2000();
    $j->parse($data);
    check(basename($file).' warnings', array(), array_merge($j->warnings, $j->getCodestream()->warnings));
    check(basename($file).' rebuild', true, $j->build() === $data);
}

echo "passed: $passed, failed: $failed".PHP_EOL;
exit($failed ? 1 : 0);
