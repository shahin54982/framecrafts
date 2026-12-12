<?php
$root = dirname(__DIR__);
$source = $root . '/frame-crafts-core';
$target = $root . '/frame-crafts-core-1.4.1.zip';
$zip = new ZipArchive();
if ($zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) { throw new RuntimeException('Unable to open release ZIP'); }
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS));
foreach ($files as $file) {
    if (!$file->isFile()) { continue; }
    $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($source) + 1));
    $zip->addFile($file->getPathname(), 'frame-crafts-core/' . $relative);
}
$zip->close();
$verify = new ZipArchive(); $verify->open($target);
if ($verify->locateName('frame-crafts-core/frame-crafts-core.php') === false) { throw new RuntimeException('Plugin header missing from archive'); }
echo 'Release: ' . $target . PHP_EOL . 'Files: ' . $verify->numFiles . PHP_EOL . 'Bytes: ' . filesize($target) . PHP_EOL . 'SHA256: ' . hash_file('sha256', $target) . PHP_EOL;
$verify->close();
