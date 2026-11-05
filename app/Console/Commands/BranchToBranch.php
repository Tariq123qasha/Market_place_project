<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class BranchToBranch extends Command
{
    protected $signature = 'project:branch-to-branch
                            {--dry-run    : معاينة فقط بدون تنفيذ}
                            {--force      : تخطي التأكيد}
                            {--skip-db    : تخطي قاعدة البيانات}
                            {--skip-files : تخطي الملفات}
                            {--only=all   : all|app|database|bootstrap|resources|routes}';

    protected $description = 'تحويل Branch → Branch في app, database, bootstrap, resources, routes + قاعدة البيانات';

    /**
     * الترتيب إلزامي: الأطول أولاً (branches قبل branch)
     */
    private array $replacements = [
        'branches' => 'branches',
        'Branches' => 'Branches',
        'BRANCHES' => 'BRANCHES',
        'Branch'  => 'Branch',
        'BRANCH'  => 'BRANCH',
        'branch'  => 'branch',
    ];

    /**
     * استثناءات داخل هذه المجلدات فقط
     */
    private array $excludedPaths = [
        'bootstrap/cache',
    ];

    /**
     * امتدادات الملفات التي نُعدّل محتواها
     */
    private array $editableExtensions = [
        'php', 'blade.php', 'js', 'ts', 'vue', 'jsx', 'tsx',
        'css', 'scss', 'json', 'yaml', 'yml', 'env', 'md',
        'html', 'xml', 'sql',
    ];

    private string $driver;
    private array $stats = [
        'files_renamed'      => 0,
        'files_updated'      => 0,
        'directories_renamed'=> 0,
        'tables_renamed'     => 0,
        'columns_renamed'    => 0,
        'errors'             => [],
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $force  = (bool) $this->option('force');

        $this->newLine();
        $this->info('╔══════════════════════════════════════════════╗');
        $this->info('║   Branch → Branch (مشروع مُحدَّد النطاق)      ║');
        $this->info('╚══════════════════════════════════════════════╝');
        $this->line('📂 النطاق: app, database, bootstrap, resources, routes');
        $this->newLine();

        if ($dryRun) {
            $this->warn('🔍 DRY-RUN — لن يتم تغيير أي شيء');
            $this->newLine();
        }

        if (!$dryRun && !$force) {
            if (!$this->confirm('⚠️  هل أخذت نسخة احتياطية؟ المتابعة؟')) {
                return self::FAILURE;
            }
        }

        // ============ 1. قاعدة البيانات ============
        if (!$this->option('skip-db')) {
            $this->info('📦 [1/2] قاعدة البيانات');
            $this->driver = DB::connection()->getDriverName();
            $this->line("   └── Driver: {$this->driver}");

            if (!$dryRun) $this->disableForeignKeys();

            try {
                if (in_array($this->driver, ['mysql', 'pgsql']) && !$dryRun) {
                    $this->dropAllBranchForeignKeys();
                }
                $this->renameDatabaseColumns($dryRun);
                $this->renameDatabaseTables($dryRun);
            } catch (\Throwable $e) {
                $this->error("❌ DB: {$e->getMessage()}");
                $this->stats['errors'][] = "DB: {$e->getMessage()}";
            } finally {
                if (!$dryRun) $this->enableForeignKeys();
            }
            $this->newLine();
        }

        // ============ 2. الملفات ============
        if (!$this->option('skip-files')) {
            $this->info('📁 [2/2] الملفات والمجلدات');

            foreach ($this->getTargetDirectories() as $target) {
                $this->line("   └── {$target}");
                $this->processDirectory($target, $dryRun);
            }
            $this->newLine();
        }

        // ============ 3. الملخص ============
        $this->info('📊 الملخص');
        $this->table(
            ['البند', 'العدد'],
            [
                ['📁 ملفات أُعيدت تسميتها',   $this->stats['files_renamed']],
                ['📂 مجلدات أُعيدت تسميتها',  $this->stats['directories_renamed']],
                ['✏️  ملفات عُدّل محتواها',   $this->stats['files_updated']],
                ['🗂️ جداول أُعيدت تسميتها',   $this->stats['tables_renamed']],
                ['📊 أعمدة أُعيدت تسميتها',   $this->stats['columns_renamed']],
            ]
        );

        if (!empty($this->stats['errors'])) {
            $this->newLine();
            $this->error('❌ أخطاء:');
            foreach ($this->stats['errors'] as $err) {
                $this->line("   • {$err}");
            }
        }

        $this->newLine();
        if ($dryRun) {
            $this->warn('🛑 DRY-RUN انتهى. لم يتم أي تغيير.');
        } else {
            $this->info('🎉 اكتمل التحويل!');
            $this->newLine();
            $this->line('👉 نفّذ:');
            $this->line('   composer dump-autoload');
            $this->line('   php artisan optimize:clear');
        }

        return empty($this->stats['errors']) ? self::SUCCESS : self::FAILURE;
    }

    // ================================================================
    //                       المجلدات المستهدفة
    // ================================================================

    private function getTargetDirectories(): array
    {
        $only = $this->option('only');

        return match ($only) {
            'app'       => [app_path()],
            'database'  => [database_path()],
            'bootstrap' => [base_path('bootstrap')],
            'resources' => [resource_path()],
            'routes'    => [base_path('routes')],
            default     => [
                app_path(),
                database_path(),
                base_path('bootstrap'),
                resource_path(),
                base_path('routes'),
            ],
        };
    }

    // ================================================================
    //                       قاعدة البيانات
    // ================================================================

    private function getAllTables(): array
    {
        return match ($this->driver) {
            'mysql'  => array_map(
                fn($r) => array_values((array) $r)[0],
                DB::select('SHOW TABLES')
            ),
            'sqlite' => array_column(
                DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'"),
                'name'
            ),
            'pgsql'  => array_column(
                DB::select("SELECT tablename FROM pg_tables WHERE schemaname='public'"),
                'tablename'
            ),
            default  => [],
        };
    }

    private function getTableColumns(string $table): array
    {
        return match ($this->driver) {
            'mysql'  => array_map(
                fn($c) => ['name' => $c->Field],
                DB::select("SHOW COLUMNS FROM `{$table}`")
            ),
            'sqlite' => array_map(
                fn($c) => ['name' => $c->name],
                DB::select("PRAGMA table_info(`{$table}`)")
            ),
            'pgsql'  => array_map(
                fn($c) => ['name' => $c->column_name],
                DB::select(
                    "SELECT column_name FROM information_schema.columns WHERE table_name = ?",
                    [$table]
                )
            ),
            default  => [],
        };
    }

    private function renameDatabaseColumns(bool $dryRun): void
    {
        foreach ($this->getAllTables() as $table) {
            foreach ($this->getTableColumns($table) as $col) {
                if (!str_contains(strtolower($col['name']), 'branch')) continue;

                $newName = $this->replaceCaseAware($col['name']);
                if ($newName === $col['name']) continue;

                if ($dryRun) {
                    $this->line("   🔍 عمود: {$table}.{$col['name']} → {$newName}");
                    continue;
                }

                try {
                    Schema::table($table, function ($t) use ($col, $newName) {
                        $t->renameColumn($col['name'], $newName);
                    });
                    $this->line("   ✅ {$table}.{$col['name']} → {$newName}");
                    $this->stats['columns_renamed']++;
                } catch (\Throwable $e) {
                    $this->stats['errors'][] = "Column {$table}.{$col['name']}: {$e->getMessage()}";
                }
            }
        }
    }

    private function renameDatabaseTables(bool $dryRun): void
    {
        foreach ($this->getAllTables() as $table) {
            $lower = strtolower($table);
            if ($lower !== 'branches' && !str_starts_with($lower, 'branch_')) continue;

            $newName = $this->replaceCaseAware($table);
            if ($newName === $table) continue;

            if ($dryRun) {
                $this->line("   🔍 جدول: {$table} → {$newName}");
                continue;
            }

            try {
                Schema::rename($table, $newName);
                $this->line("   ✅ {$table} → {$newName}");
                $this->stats['tables_renamed']++;
            } catch (\Throwable $e) {
                $this->stats['errors'][] = "Table {$table}: {$e->getMessage()}";
            }
        }
    }

    private function dropAllBranchForeignKeys(): void
    {
        if ($this->driver !== 'mysql') return;

        $fks = DB::select("
            SELECT TABLE_NAME, CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND LOWER(COLUMN_NAME) LIKE '%branch%'
              AND REFERENCED_TABLE_NAME IS NOT NULL
        ");

        foreach ($fks as $fk) {
            try {
                DB::statement("ALTER TABLE `{$fk->TABLE_NAME}` DROP FOREIGN KEY `{$fk->CONSTRAINT_NAME}`");
                $this->line("   🔓 FK: {$fk->TABLE_NAME}.{$fk->CONSTRAINT_NAME}");
            } catch (\Throwable $e) {
                // ignore
            }
        }
    }

    private function disableForeignKeys(): void
    {
        match ($this->driver) {
            'mysql'  => DB::statement('SET FOREIGN_KEY_CHECKS=0'),
            'sqlite' => DB::statement('PRAGMA foreign_keys = OFF'),
            'pgsql'  => DB::statement('SET session_replication_role = replica'),
            default  => null,
        };
    }

    private function enableForeignKeys(): void
    {
        match ($this->driver) {
            'mysql'  => DB::statement('SET FOREIGN_KEY_CHECKS=1'),
            'sqlite' => DB::statement('PRAGMA foreign_keys = ON'),
            'pgsql'  => DB::statement('SET session_replication_role = DEFAULT'),
            default  => null,
        };
    }

    // ================================================================
    //                       الملفات
    // ================================================================

    private function processDirectory(string $path, bool $dryRun): void
    {
        if (!File::isDirectory($path)) return;

        // 1. إعادة تسمية الملفات (عمق تنازلي)
        $allFiles = collect(File::allFiles($path))
            ->sortByDesc(fn($f) => strlen($f->getPathname()))
            ->values();

        foreach ($allFiles as $file) {
            if ($this->isExcluded($file->getPathname())) continue;

            $oldName = $file->getFilename();
            $newName = $this->replaceCaseAware($oldName);
            if ($newName === $oldName) continue;

            $newPath = $file->getPath() . DIRECTORY_SEPARATOR . $newName;

            if ($dryRun) {
                $this->line("   🔍 ملف: " . $file->getRelativePathname() . " → {$newName}");
                continue;
            }

            if (File::exists($newPath)) {
                $this->warn("   ⚠️  موجود: {$newPath}");
                continue;
            }

            try {
                File::move($file->getPathname(), $newPath);
                $this->line("   ✅ ملف: " . $file->getRelativePathname() . " → {$newName}");
                $this->stats['files_renamed']++;
            } catch (\Throwable $e) {
                $this->stats['errors'][] = "Rename {$oldName}: {$e->getMessage()}";
            }
        }

        // 2. إعادة تسمية المجلدات (عمق تنازلي — الأعمق أولاً)
        $allDirs = collect(File::directories($path))
            ->sortByDesc(fn($d) => substr_count($d, DIRECTORY_SEPARATOR))
            ->values();

        foreach ($allDirs as $dir) {
            if ($this->isExcluded($dir)) continue;

            $oldName = basename($dir);
            $newName = $this->replaceCaseAware($oldName);
            if ($newName === $oldName) continue;

            $newPath = dirname($dir) . DIRECTORY_SEPARATOR . $newName;

            if ($dryRun) {
                $this->line("   🔍 مجلد: {$oldName} → {$newName}");
                continue;
            }

            if (File::exists($newPath)) continue;

            try {
                File::moveDirectory($dir, $newPath);
                $this->line("   ✅ مجلد: {$oldName} → {$newName}");
                $this->stats['directories_renamed']++;
            } catch (\Throwable $e) {
                $this->stats['errors'][] = "Rename dir {$oldName}: {$e->getMessage()}";
            }
        }

        // 3. تحديث المحتوى
        foreach (File::allFiles($path) as $file) {
            if ($this->isExcluded($file->getPathname())) continue;
            if (!$this->isEditable($file->getFilename())) continue;

            $this->updateFileContent($file->getPathname(), $dryRun);
        }
    }

    private function updateFileContent(string $filePath, bool $dryRun): void
    {
        try {
            $original = File::get($filePath);
        } catch (\Throwable $e) {
            return;
        }

        if (!str_contains(strtolower($original), 'branch')) return;

        $updated = $this->replaceContentCaseAware($original);
        if ($updated === $original) return;

        if ($dryRun) {
            $this->line("   🔍 محتوى: " . str_replace(base_path() . '/', '', $filePath));
            return;
        }

        try {
            File::put($filePath, $updated);
            $this->line("   ✏️  محتوى: " . str_replace(base_path() . '/', '', $filePath));
            $this->stats['files_updated']++;
        } catch (\Throwable $e) {
            $this->stats['errors'][] = "Content {$filePath}: {$e->getMessage()}";
        }
    }

    // ================================================================
    //                       دوال مساعدة
    // ================================================================

    private function replaceCaseAware(string $text): string
    {
        foreach ($this->replacements as $from => $to) {
            $text = str_replace($from, $to, $text);
        }
        return $text;
    }

    private function replaceContentCaseAware(string $content): string
    {
        // 1. استبدال عام (الأطول أولاً)
        foreach ($this->replacements as $from => $to) {
            $content = str_replace($from, $to, $content);
        }

        // 2. استبدالات Laravel/PHP دقيقة
        $specific = [
            '$this->branch'      => '$this->branch',
            '$this->branches'     => '$this->branches',
            '->branch()'         => '->branch()',
            '->branches()'        => '->branches()',
            '->branch->'         => '->branch->',
            '->branches->'        => '->branches->',
            '->branch;'          => '->branch;',
            'function branch('   => 'function branch(',
            'function branches('  => 'function branches(',
            "'branch_id'"        => "'branch_id'",
            '"branch_id"'        => '"branch_id"',
            '/branch/'           => '/branch/',
            '/branches/'          => '/branches/',
            "'branch'"           => "'branch'",
            '"branch"'           => '"branch"',
        ];

        foreach ($specific as $from => $to) {
            $content = str_replace($from, $to, $content);
        }

        return $content;
    }

    private function isExcluded(string $path): bool
    {
        $relative = str_replace(base_path() . DIRECTORY_SEPARATOR, '', $path);
        $relative = str_replace('\\', '/', $relative);

        foreach ($this->excludedPaths as $excluded) {
            $exNorm = str_replace('\\', '/', $excluded);
            if ($relative === $exNorm) return true;
            if (str_starts_with($relative, $exNorm . '/')) return true;
        }
        return false;
    }

    private function isEditable(string $filename): bool
    {
        foreach ($this->editableExtensions as $ext) {
            if (str_ends_with($filename, '.' . $ext)) return true;
        }
        return false;
    }
}