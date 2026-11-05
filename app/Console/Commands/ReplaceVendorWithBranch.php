<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ReplaceVendorWithBranch extends Command
{
    protected $signature = 'clean:bak
                            {--dry-run : عرض الملفات فقط بدون حذف}';

    protected $description = 'حذف ملفات .bak داخل app و resources';

    protected array $folders = ['app', 'resources'];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $count = 0;

        foreach ($this->folders as $folder) {
            $path = base_path($folder);

            if (! File::exists($path)) {
                continue;
            }

            foreach (File::allFiles($path) as $file) {
                if ($file->getExtension() !== 'bak') {
                    continue;
                }

                $count++;
                $this->line(($dryRun ? 'سيتم حذف: ' : 'حذف: ') . $folder . '/' . $file->getRelativePathname());

                if (! $dryRun) {
                    File::delete($file->getPathname());
                }
            }
        }

        $this->info($dryRun
            ? "dry-run: عدد ملفات .bak = {$count}"
            : "تم حذف {$count} ملف .bak");

        return self::SUCCESS;
    }
}