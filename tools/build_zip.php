<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
date_default_timezone_set('Asia/Jakarta');
$root = str_replace('\\','/',dirname(__DIR__));
$outputDir = dirname($root) . '/seputarfranchise_deploy';
if (!is_dir($outputDir)) mkdir($outputDir,0755,true);
$output = $argv[1] ?? $outputDir . '/seputarfranchise_com_standalone_' . date('Y-m-d') . '.zip';
$zip = new ZipArchive();
if ($zip->open($output,ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) exit("Gagal membuat paket portal.\n");
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS)) as $file) {
    $rel = str_replace('\\','/',substr($file->getPathname(),strlen($root)+1));
    if (in_array($rel,['config.local.php','preview.php'],true) || str_starts_with($rel,'worker-berita/') || str_starts_with($rel,'.git/') || str_starts_with($rel,'docs/') || $rel === '.gitignore' || preg_match('~\.(md|log|zip)$~i',$rel)) continue;
    if (str_starts_with($rel,'assets/uploads/') && $rel !== 'assets/uploads/.htaccess') continue;
    $zip->addFile($file->getPathname(),$rel);
}
$zip->close();
echo "Paket portal mandiri: $output\n";
