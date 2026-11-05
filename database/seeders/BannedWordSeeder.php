<?php

namespace Database\Seeders;

use App\Models\BannedWord;
use Illuminate\Database\Seeder;

class BannedWordSeeder extends Seeder
{
    public function run(): void
    {
        $words = [
            // Arabic — block severity
            ['word' => 'كلمة_محظورة_1', 'language' => 'ar', 'severity' => 'block'],
            // Real words for filtering — replace with actual list
            ['word' => 'غبي',    'language' => 'ar', 'severity' => 'medium'],
            ['word' => 'أحمق',   'language' => 'ar', 'severity' => 'medium'],
            ['word' => 'كلب',    'language' => 'ar', 'severity' => 'low'],
            ['word' => 'حقير',   'language' => 'ar', 'severity' => 'high'],
            ['word' => 'تافه',   'language' => 'ar', 'severity' => 'low'],

            // English
            ['word' => 'idiot',   'language' => 'en', 'severity' => 'medium'],
            ['word' => 'stupid',  'language' => 'en', 'severity' => 'medium'],
            ['word' => 'hate',    'language' => 'en', 'severity' => 'low'],
            ['word' => 'scam',    'language' => 'en', 'severity' => 'high'],
            ['word' => 'fraud',   'language' => 'en', 'severity' => 'high'],
        ];

        foreach ($words as $data) {
            BannedWord::firstOrCreate(
                ['word' => $data['word'], 'language' => $data['language']],
                [
                    'severity'  => $data['severity'],
                    'is_active' => true,
                ]
            );
        }

        \Illuminate\Support\Facades\Cache::forget('banned_words');

        $this->command->info('✅ Banned words: ' . BannedWord::count());
    }
}