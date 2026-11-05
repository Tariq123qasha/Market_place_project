<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BranchDocument;
use Illuminate\Database\Seeder;

class BranchDocumentSeeder extends Seeder
{
    public function run(): void
    {
        $branches = Branch::where('status', 'active')->get();

        if ($branches->isEmpty()) {
            $this->command->warn('⏭️ No active branches — skipping documents');
            return;
        }

        // ✅ ENUM values from schema:
        // 'commercial_register', 'tax_certificate', 'national_id', 'bank_statement', 'other'
        $documentTypes = [
            [
                'type'        => 'commercial_register',
                'title'       => 'السجل التجاري',
                'file_type'   => 'pdf',
                'is_required' => true,
            ],
            [
                'type'        => 'tax_certificate',
                'title'       => 'شهادة الضريبة',
                'file_type'   => 'pdf',
                'is_required' => true,
            ],
            [
                'type'        => 'national_id',
                'title'       => 'الهوية الوطنية',
                'file_type'   => 'pdf',
                'is_required' => true,
            ],
            [
                'type'        => 'bank_statement',
                'title'       => 'كشف حساب بنكي',
                'file_type'   => 'pdf',
                'is_required' => false,
            ],
        ];

        $created = 0;
        $skipped = 0;

        foreach ($branches as $branch) {
            foreach ($documentTypes as $doc) {
                // Skip if document already exists for this branch
                $exists = BranchDocument::where('branch_id', $branch->id)
                    ->where('type', $doc['type'])
                    ->exists();

                if ($exists) {
                    $skipped++;
                    continue;
                }

                $fileUrl = 'https://placehold.co/800x1000/4f46e5/ffffff?text='
                    . urlencode($doc['title']) . '+' . $branch->id;

                BranchDocument::create([
                    'branch_id'      => $branch->id,
                    'type'           => $doc['type'],
                    'title'          => $doc['title'],
                    'file_url'       => $fileUrl,
                    'file_type'      => $doc['file_type'],
                    'file_size'      => rand(150000, 800000),
                    'status'         => 'approved',
                    'reviewed_by'    => $branch->approved_by,
                    'reviewed_at'    => now(),
                    'expires_at'     => now()->addYear(),
                    'is_required'    => $doc['is_required'],
                ]);

                $created++;
            }
        }

        $this->command->info("✅ Branch documents: {$created} created, {$skipped} skipped, "
            . BranchDocument::count() . ' total');
    }
}