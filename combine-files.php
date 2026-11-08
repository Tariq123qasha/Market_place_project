<?php
declare(strict_types=1);

$categories = [
    'Services'      => __DIR__ . '/app/Services',
    'Models'        => __DIR__ . '/app/Models',
    'Notifications' => __DIR__ . '/app/Notifications',
    'Controllers'   => __DIR__ . '/app/Http/Controllers',
    'Jobs'          => __DIR__ . '/app/Jobs',
    'Exceptions'    => __DIR__ . '/app/Exceptions',
    'Console'       => __DIR__ . '/app/Console',
    'Enums'         => __DIR__ . '/app/Enums',
    'Listeners'     => __DIR__ . '/app/Listeners',
    'Events'        => __DIR__ . '/app/Events',
    'Providers'     => __DIR__ . '/app/Providers',
    // ← الإضافات الجديدة
    'Settings'      => __DIR__ . '/settings',
    'Routes'        => __DIR__ . '/routes',
    'Seeders'       => __DIR__ . '/database/seeders',
    'Factories'     => __DIR__ . '/database/factories',
];

$outputDir = __DIR__ . '/combined_files';
$maxLines  = 2600;
$extension = 'php';

$OPEN_TAG  = '<' . '?' . 'php';
$CLOSE_TAG = '?' . '>';

if (!is_dir($outputDir)) {
    mkdir($outputDir, 0755, true);
}

$totalBatches  = 0;
$totalFiles    = 0;
$totalLines    = 0;
$globalSkipped = [];
$perCategory   = [];

foreach ($categories as $name => $dir) {
    echo "\n--- " . $name . " ---\n";

    if (!is_dir($dir)) {
        echo "Skip missing dir: " . $dir . "\n";
        continue;
    }

    $files = [];
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($it as $f) {
        if (!$f->isFile() || $f->getExtension() !== 'php') {
            continue;
        }
        $files[] = [
            'path'  => $f->getPathname(),
            'lines' => count(file($f->getPathname(), FILE_IGNORE_NEW_LINES)),
        ];
    }

    if (empty($files)) {
        echo "No files.\n";
        continue;
    }

    usort($files, function ($a, $b) {
        return $b['lines'] - $a['lines'];
    });

    $bins    = [];
    $skipped = [];

    foreach ($files as $file) {
        if ($file['lines'] > $maxLines) {
            $skipped[] = $file;
            continue;
        }
        $placed = false;
        foreach ($bins as $i => $bin) {
            if ($bin['lines'] + $file['lines'] <= $maxLines) {
                $bins[$i]['files'][] = $file;
                $bins[$i]['lines']  += $file['lines'];
                $placed = true;
                break;
            }
        }
        if (!$placed) {
            $bins[] = ['files' => [$file], 'lines' => $file['lines']];
        }
    }

    $catDir = $outputDir . '/' . $name;
    if (!is_dir($catDir)) {
        mkdir($catDir, 0755, true);
    }

    $catBatches = 0;
    $catFiles   = 0;
    $catLines   = 0;

    foreach ($bins as $idx => $bin) {
        $num     = str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT);
        $outFile = $catDir . '/' . $name . '_' . $num . '.' . $extension;

        $out  = $OPEN_TAG . "\n";
        $out .= "/**\n";
        $out .= " * " . $name . " - Batch " . $num . "\n";
        $out .= " * Source lines: " . $bin['lines'] . " / " . $maxLines . "\n";
        $out .= " * Files count : " . count($bin['files']) . "\n";
        $out .= " * Files:\n";
        foreach ($bin['files'] as $f) {
            $rel  = str_replace(__DIR__ . '/', '', $f['path']);
            $out .= " *   - " . $rel . " (" . $f['lines'] . " lines)\n";
        }
        $out .= " */\n";

        foreach ($bin['files'] as $i => $f) {
            $rel = str_replace(__DIR__ . '/', '', $f['path']);

            $out .= $CLOSE_TAG;
            $out .= $OPEN_TAG . " /* ===== FILE " . ($i + 1) . ": " . $rel . " ===== */ " . $CLOSE_TAG;

            $out .= file_get_contents($f['path']);
        }

        $out .= "\n";

        file_put_contents($outFile, $out);

        $physical = substr_count($out, "\n");
        printf("  [OK] %-28s | source: %4d | actual: %4d | files: %d\n",
            basename($outFile), $bin['lines'], $physical, count($bin['files']));

        $catBatches++;
        $catFiles  += count($bin['files']);
        $catLines  += $bin['lines'];
    }

    if (!empty($skipped)) {
        echo "  Skipped (exceed " . $maxLines . " lines):\n";
        foreach ($skipped as $f) {
            $rel = str_replace(__DIR__ . '/', '', $f['path']);
            echo "    - " . $rel . " (" . $f['lines'] . " lines)\n";
            $globalSkipped[] = $rel . " (" . $f['lines'] . " lines)";
        }
    }

    $perCategory[$name] = [
        'batches' => $catBatches,
        'files'   => $catFiles,
        'lines'   => $catLines,
    ];

    $totalBatches += $catBatches;
    $totalFiles   += $catFiles;
    $totalLines   += $catLines;
}

echo "\n\n========== FINAL REPORT ==========\n";
printf("%-16s | %8s | %6s | %10s\n", 'Category', 'Batches', 'Files', 'SrcLines');
echo str_repeat('-', 50) . "\n";
foreach ($perCategory as $cat => $s) {
    printf("%-16s | %8d | %6d | %10d\n", $cat, $s['batches'], $s['files'], $s['lines']);
}
echo str_repeat('-', 50) . "\n";
printf("%-16s | %8d | %6d | %10d\n", 'TOTAL', $totalBatches, $totalFiles, $totalLines);
echo "\nOutput folder: " . $outputDir . "\n";

if (!empty($globalSkipped)) {
    echo "\nWARNING - Skipped files (exceed " . $maxLines . " lines):\n";
    foreach ($globalSkipped as $s) {
        echo "  - " . $s . "\n";
    }
} else {
    echo "\nAll files processed successfully.\n";
}