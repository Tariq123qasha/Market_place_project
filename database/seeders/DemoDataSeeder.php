<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Store;
use App\Models\SupportAgent;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    /**
     * ينشئ 30 مستخدم:
     *  - 1 super_admin
     *  - 1 admin
     *  - 1 support
     *  - 7 branch (+ 7 branches + 7 stores)
     *  - 15 customer
     *  - 5 delivery_agent (يُنشأون في DeliveryAgentSeeder)
     */
    public function run(): void
    {
        $this->createSuperAdmin();
        $this->createAdmins();
        $this->createSupportAgent();
        $this->createBranches();
        $this->createCustomers();

        $this->reportSummary();
    }

    // ══════════════════════════════════════════════════════════════
    // 1) Super Admin
    // ══════════════════════════════════════════════════════════════
    private function createSuperAdmin(): void
    {
        $user = $this->createUser([
            'email'      => 'admin@platform.com',
            'first_name' => 'مدير',
            'last_name'  => 'النظام',
            'phone'      => '+966500000001',
            'password'   => 'Admin@123456',
            'user_type'  => 'super_admin',
        ]);

        $user->syncRoles(['super_admin']);
    }

    // ══════════════════════════════════════════════════════════════
    // 2) Admin
    // ══════════════════════════════════════════════════════════════
    private function createAdmins(): void
    {
        $user = $this->createUser([
            'email'      => 'manager@platform.com',
            'first_name' => 'أحمد',
            'last_name'  => 'المدير',
            'phone'      => '+966500000002',
            'password'   => 'Admin@123456',
            'user_type'  => 'admin',
        ]);

        $user->syncRoles(['admin']);
    }

    // ══════════════════════════════════════════════════════════════
    // 3) Support Agent
    // ══════════════════════════════════════════════════════════════
    private function createSupportAgent(): void
{
    $user = $this->createUser([
        'email'      => 'support@platform.com',
        'first_name' => 'سارة',
        'last_name'  => 'الدعم',
        'phone'      => '+966500000003',
        'password'   => 'Support@123456',
        'user_type'  => 'support',
    ]);

    $user->syncRoles(['support']);

    SupportAgent::firstOrCreate(
        ['user_id' => $user->id],
        [
            'departments'    => ['orders', 'payments', 'shipping', 'products', 'technical', 'general'],
            //                                                                                ^^^^^^^^^^^
            //                                                                                فقط 6 قيم
            'status'         => 'online',
            'is_active'      => true,
            'last_active_at' => now(),
        ]
    );
}

    // ══════════════════════════════════════════════════════════════
    // 4) Branches (7) + Stores (7)
    // ══════════════════════════════════════════════════════════════
    private function createBranches(): void
    {
        $superAdminId = User::where('user_type', 'super_admin')->value('id');

        $branchesData = [
            [
                'email'       => 'branch1@platform.com',
                'first_name'  => 'سعد',
                'last_name'   => 'الإلكتروني',
                'phone'       => '+966510000001',
                'store_name'  => 'متجر الإلكترونيات الحديثة',
                'store_slug'  => 'modern-electronics',
                'city'        => 'الرياض',
                'plan'        => 'premium',
                'description' => 'أفضل الأجهزة الإلكترونية بأحدث الموديلات وأسعار منافسة',
            ],
            [
                'email'       => 'branch2@platform.com',
                'first_name'  => 'نورة',
                'last_name'   => 'الأزياء',
                'phone'       => '+966510000002',
                'store_name'  => 'متجر الأناقة للأزياء',
                'store_slug'  => 'elegant-fashion',
                'city'        => 'جدة',
                'plan'        => 'premium',
                'description' => 'أحدث صيحات الموضة والأزياء الراقية',
            ],
            [
                'email'       => 'branch3@platform.com',
                'first_name'  => 'خالد',
                'last_name'   => 'المنزل',
                'phone'       => '+966510000003',
                'store_name'  => 'متجر البيت الحديث',
                'store_slug'  => 'modern-home',
                'city'        => 'الدمام',
                'plan'        => 'premium',
                'description' => 'كل ما يحتاجه منزلك من أثاث وأجهزة',
            ],
            [
                'email'       => 'branch4@platform.com',
                'first_name'  => 'منى',
                'last_name'   => 'الرياضة',
                'phone'       => '+966510000004',
                'store_name'  => 'متجر الرياضة الاحترافي',
                'store_slug'  => 'pro-sports',
                'city'        => 'مكة المكرمة',
                'plan'        => 'basic',
                'description' => 'معدات رياضية احترافية',
            ],
            [
                'email'       => 'branch5@platform.com',
                'first_name'  => 'سلطان',
                'last_name'   => 'الألعاب',
                'phone'       => '+966510000005',
                'store_name'  => 'متجر الألعاب والترفيه',
                'store_slug'  => 'toys-entertainment',
                'city'        => 'المدينة المنورة',
                'plan'        => 'basic',
                'description' => 'ألعاب تعليمية وترفيهية',
            ],
            [
                'email'       => 'branch6@platform.com',
                'first_name'  => 'هند',
                'last_name'   => 'الجمال',
                'phone'       => '+966510000006',
                'store_name'  => 'متجر الجمال والعطور',
                'store_slug'  => 'beauty-perfumes',
                'city'        => 'الرياض',
                'plan'        => 'premium',
                'description' => 'عطور فاخرة ومستحضرات تجميل أصلية',
            ],
            [
                'email'       => 'branch7@platform.com',
                'first_name'  => 'ياسر',
                'last_name'   => 'الشامل',
                'phone'       => '+966510000007',
                'store_name'  => 'متجر كل شيء',
                'store_slug'  => 'everything-store',
                'city'        => 'الخبر',
                'plan'        => 'basic',
                'description' => 'كل ما تحتاجه في مكان واحد',
            ],
        ];

        foreach ($branchesData as $data) {
            // 1) User
            $user = $this->createUser([
                'email'      => $data['email'],
                'first_name' => $data['first_name'],
                'last_name'  => $data['last_name'],
                'phone'      => $data['phone'],
                'password'   => 'Branch@123456',
                'user_type'  => 'branch',
            ]);
            $user->syncRoles(['branch']);

            // 2) Branch
            $branch = Branch::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'status'          => 'active',
                    'plan'            => $data['plan'],
                    'commission_rate' => $data['plan'] === 'premium' ? 8.00 : 12.00,
                    'commission_type' => 'percentage',
                    'approved_at'     => now(),
                    'approved_by'     => $superAdminId,
                    'last_active_at'  => now(),
                ]
            );

            // 3) Store
            Store::firstOrCreate(
                ['branch_id' => $branch->id],
                [
                    'name'              => $data['store_name'],
                    'slug'              => $data['store_slug'],
                    'description'       => $data['description'],
                    'short_description' => "تسوّق من {$data['store_name']}",
                    'slogan'            => 'جودة تستحق الثقة',
                    'logo_url'          => 'https://placehold.co/200x200/4f46e5/ffffff?text='
                        . urlencode(mb_substr($data['store_name'], 0, 10)),
                    'cover_url'         => 'https://placehold.co/1200x400/6366f1/ffffff?text='
                        . urlencode($data['store_name']),
                    'email'             => $user->email,
                    'phone'             => $user->phone,
                    'whatsapp'          => $user->phone,
                    'country'           => 'السعودية',
                    'city'              => $data['city'],
                    'status'            => 'active',
                    'is_verified'       => true,
                    'is_featured'       => $data['plan'] === 'premium',
                    'default_shipping_days' => 3,
                    'free_shipping_minimum' => 200.00,
                ]
            );
        }
    }

    // ══════════════════════════════════════════════════════════════
    // 5) Customers (15)
    // ══════════════════════════════════════════════════════════════
    private function createCustomers(): void
    {
        $customersData = [
            ['محمد', 'العتيبي'],   ['أحمد', 'القحطاني'], ['عبدالله', 'الغامدي'],
            ['خالد', 'الزهراني'],  ['سلطان', 'الشمري'],   ['فهد', 'الحربي'],
            ['عمر', 'الدوسري'],    ['بندر', 'العنزي'],    ['ياسر', 'المطيري'],
            ['سعود', 'السبيعي'],   ['ناصر', 'الرشيدي'],   ['ماجد', 'البقمي'],
            ['طلال', 'الشهري'],    ['مشعل', 'البلوي'],    ['راشد', 'الحارثي'],
        ];

        // ✅ ENUM: standard, silver, gold, platinum
        $loyaltyTiers = ['standard', 'silver', 'gold', 'platinum'];
        $segments = ['new', 'regular', 'vip'];

        foreach ($customersData as $idx => [$first, $last]) {
            $num = str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT);

            $user = $this->createUser([
                'email'      => "customer{$num}@platform.com",
                'first_name' => $first,
                'last_name'  => $last,
                'phone'      => "+9665200000{$num}",
                'password'   => 'Customer@123456',
                'user_type'  => 'customer',
            ]);
            $user->syncRoles(['customer']);

            Customer::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'status'                => 'active',
                    'preferred_language'    => 'ar',
                    'preferred_currency'    => 'SAR',
                    'loyalty_points'        => rand(0, 500),
                    'loyalty_tier'          => $loyaltyTiers[$idx % count($loyaltyTiers)],
                    'customer_segment'      => $segments[$idx % count($segments)],
                    'total_orders'          => 0,
                    'total_spent'           => 0,
                    'newsletter_subscribed' => $idx % 3 === 0,
                    'marketing_emails'      => $idx % 4 === 0,
                    'sms_notifications'     => $idx % 2 === 0,
                ]
            );
        }
    }

    // ══════════════════════════════════════════════════════════════
    // Helper: Create User + Wallet
    // ══════════════════════════════════════════════════════════════
    private function createUser(array $data): User
    {
        $user = User::firstOrCreate(
            ['email' => $data['email']],
            [
                'uuid'               => (string) Str::uuid(),
                'first_name'         => $data['first_name'],
                'last_name'          => $data['last_name'],
                'phone'              => $data['phone'],
                'phone_country_code' => '+966',
                'password'           => Hash::make($data['password']),
                'user_type'          => $data['user_type'],
                'status'             => 'active',
                'email_verified_at'  => now(),
                'phone_verified_at'  => now(),
                'preferred_language' => 'ar',
                'preferred_currency' => 'SAR',
            ]
        );

        if (in_array($data['user_type'], ['customer', 'branch', 'delivery_agent'], true)) {
            Wallet::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'available_balance' => $data['user_type'] === 'customer' ? 1000.00 : 5000.00,
                    'pending_balance'   => 0,
                    'frozen_balance'    => 0,
                    'total_deposited'   => 0,
                    'total_withdrawn'   => 0,
                    'total_earned'      => 0,
                    'total_spent'       => 0,
                    'status'            => 'active',
                ]
            );
        }

        return $user;
    }

    // ══════════════════════════════════════════════════════════════
    // Report
    // ══════════════════════════════════════════════════════════════
    private function reportSummary(): void
    {
        $this->command->info('✅ DemoData:');
        $this->command->table(
            ['Role', 'Count'],
            [
                ['Super Admin',     User::where('user_type', 'super_admin')->count()],
                ['Admin',           User::where('user_type', 'admin')->count()],
                ['Support',         User::where('user_type', 'support')->count()],
                ['Branch',          User::where('user_type', 'branch')->count()],
                ['Customer',        User::where('user_type', 'customer')->count()],
                ['Delivery Agent',  User::where('user_type', 'delivery_agent')->count()],
                ['─── TOTAL ───',    User::count()],
                ['Branches',        Branch::count()],
                ['Stores',          Store::count()],
                ['Wallets',         Wallet::count()],
            ]
        );
    }
}