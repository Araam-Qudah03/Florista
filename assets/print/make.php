<?php

/**
 * The shop's website QR for printing and sharing: site-qr.svg and site-qr.png. It only opens the site (no table, no
 * tracking). Run from the project folder: php assets/print/make.php [address]
 */
require __DIR__.'/../../site/vendor/autoload.php';

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

$url = $argv[1] ?? 'https://florista.baianati.com';
$base = ['eccLevel' => EccLevel::Q, 'addQuietzone' => true, 'quietzoneSize' => 4, 'outputBase64' => false];

$svg = (new QRCode(new QROptions($base + ['outputType' => QROutputInterface::MARKUP_SVG, 'connectPaths' => true, 'svgAddXmlHeader' => true])))->render($url);
file_put_contents(__DIR__.'/site-qr.svg', $svg);

$png = (new QRCode(new QROptions($base + ['outputType' => QROutputInterface::GDIMAGE_PNG, 'scale' => 40])))->render($url);
file_put_contents(__DIR__.'/site-qr.png', $png);

echo 'opens: '.(new QRCode)->readFromFile(__DIR__.'/site-qr.png').PHP_EOL;
