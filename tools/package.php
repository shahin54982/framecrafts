<?php
$root = dirname(__DIR__);
$source = $root . '/frame-crafts-core';
$entry = file_get_contents($source . '/frame-crafts-core.php');
if (!preg_match('/Version:\s*([0-9.]+)/', $entry, $version)) { throw new RuntimeException('Version header missing'); }
$slug = 'it-home-business-toolkit';
$target = $root . '/' . $slug . '-' . $version[1] . '.zip';
$zip = new ZipArchive();
if ($zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) { throw new RuntimeException('Unable to open release ZIP'); }
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS));
foreach ($files as $file) {
    if (!$file->isFile()) { continue; }
    $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($source) + 1));
    if ($relative === 'frame-crafts-core.php') { $relative = $slug . '.php'; }
    $zip->addFile($file->getPathname(), $slug . '/' . $relative);
}
$zip->close();
$verify = new ZipArchive(); $verify->open($target);
if ($verify->locateName($slug . '/' . $slug . '.php') === false) { throw new RuntimeException('Plugin header missing from archive'); }
echo 'Release: ' . $target . PHP_EOL . 'Files: ' . $verify->numFiles . PHP_EOL . 'Bytes: ' . filesize($target) . PHP_EOL . 'SHA256: ' . hash_file('sha256', $target) . PHP_EOL;
$verify->close();
