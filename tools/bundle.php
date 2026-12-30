<?php
declare(strict_types=1);
/*
 * Collects what a web host needs in build/release/subsman and packs it as build/release/subsman.zip.
 * It lists what goes in. New files in the repository stay out until someone adds them here.
 */

const FILES = ['LICENSE', 'THIRD-PARTY-NOTICES.md', 'config.example.php', 'composer.json', 'composer.lock', 'public/api/index.php', 'public/api/.htaccess', 'public/.htaccess'];
const FOLDERS = ['bin', 'sql', 'src'];
const FORBIDDEN = '~(^|/)(\.[^/]+|config\.local\.php|[^/]+\.(sqlite3?|db|log)(-\w+)?)$~';

function stop(string $message): never
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

/** @return list<string> Paths of all files below the folder, relative to it. */
function filesIn(string $folder): array
{
    $files = [];
    /** @var SplFileInfo $file */
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS)) as $file) {
        $files[] = str_replace('\\', '/', substr($file->getPathname(), strlen($folder) + 1));
    }
    sort($files);
    return $files;
}

function copyFile(string $from, string $to): void
{
    if (!is_dir(dirname($to))) { mkdir(dirname($to), 0777, true); }
    if (!copy($from, $to)) { stop("Nicht kopiert: $from"); }
}

function removeFolder(string $folder): void
{
    if (!is_dir($folder)) { return; }
    /** @var SplFileInfo $file */
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $file) {
        $file->isDir() && !$file->isLink() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }
    rmdir($folder);
}

function run(string $command): void
{
    echo "> $command\n";
    passthru($command, $code);
    if ($code !== 0) { stop("Abgebrochen, der Befehl endete mit Code $code."); }
}

function zip(string $folder, string $archive): void
{
    $zip = new ZipArchive();
    if ($zip->open($archive, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) { stop("Nicht beschreibbar: $archive"); }
    foreach (filesIn($folder) as $file) { $zip->addFile("$folder/$file", $file); }
    if (!$zip->close()) { stop("Nicht geschrieben: $archive"); }
}

$root = dirname(__DIR__);
$release = $root . '/build/release';
$target = $release . '/subsman';
$archive = $release . '/subsman.zip';
if (!is_dir($root . '/frontend/node_modules')) { stop('Zuerst npm --prefix frontend ci ausführen.'); }
// Someone may have set up an installation in there, it must not vanish with the next bundle.
foreach (['config.local.php', 'data'] as $own) {
    if (file_exists("$target/$own")) { stop("$target/$own gehört zu einer Installation. Bitte zuerst sichern oder verschieben."); }
}
removeFolder($target);
if (is_file($archive)) { unlink($archive); }

foreach (FILES as $file) { copyFile("$root/$file", "$target/$file"); }
foreach (FOLDERS as $folder) {
    foreach (filesIn("$root/$folder") as $file) { copyFile("$root/$folder/$file", "$target/$folder/$file"); }
}
copyFile($root . '/docs/hosting.md', $target . '/ANLEITUNG.md');

// Composer sets COMPOSER_BINARY for its scripts, so "composer bundle" uses the same Composer.
$composer = getenv('COMPOSER_BINARY');
$composer = $composer ? escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($composer) : 'composer';
run("$composer install --no-dev --no-interaction --prefer-dist --no-plugins --no-scripts --optimize-autoloader --working-dir=" . escapeshellarg($target));
unlink($target . '/composer.json');
unlink($target . '/composer.lock');
run('npm --prefix ' . escapeshellarg($root . '/frontend') . ' run build -- --outDir ' . escapeshellarg($target . '/public'));

$files = filesIn($target);
$wrong = array_filter($files, static fn(string $file): bool => !str_starts_with($file, 'vendor/') && !in_array($file, FILES, true) && preg_match(FORBIDDEN, $file) === 1);
if ($wrong) { stop("Gehört nicht ins Bundle:\n" . implode("\n", $wrong)); }

$size = array_sum(array_map(static fn(string $file): int => (int) filesize("$target/$file"), $files));
printf("\n%d Dateien, %.1f MB in %s\n", count($files), $size / 1_000_000, $target);
if (!class_exists(ZipArchive::class)) {
    echo "Kein Zip erstellt, PHP fehlt die Erweiterung zip. Der Ordner reicht zum Hochladen.\n";
    exit;
}
zip($target, $archive);
printf("%.1f MB in %s\n", filesize($archive) / 1_000_000, $archive);
