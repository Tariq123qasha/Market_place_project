<?php

namespace App\Enums;

enum UserType: string
{
    case SUPER_ADMIN   = 'super_admin';
    case ADMIN         = 'admin';
    case BRANCH        = 'branch';
    case CUSTOMER      = 'customer';
    case SUPPORT       = 'support';
    case DELIVERY_AGENT = 'delivery_agent';

    /**
     * الاسم العربي للعرض
     */
    public function label(): string
    {
        return match($this) {
            self::SUPER_ADMIN    => 'مدير النظام',
            self::ADMIN          => 'مدير',
            self::BRANCH         => 'فرع',
            self::CUSTOMER       => 'عميل',
            self::SUPPORT        => 'دعم فني',
            self::DELIVERY_AGENT => 'مندوب توصيل',
        };
    }

    /**
     * لون الشارة (Badge Color)
     */
    public function color(): string
    {
        return match($this) {
            self::SUPER_ADMIN    => 'red',
            self::ADMIN          => 'orange',
            self::BRANCH         => 'green',
            self::CUSTOMER       => 'blue',
            self::SUPPORT        => 'purple',
            self::DELIVERY_AGENT => 'yellow',
        };
    }

    /**
     * أيقونة FontAwesome
     */
    public function icon(): string
    {
        return match($this) {
            self::SUPER_ADMIN    => 'fa-crown',
            self::ADMIN          => 'fa-user-shield',
            self::BRANCH         => 'fa-store',
            self::CUSTOMER       => 'fa-user',
            self::SUPPORT        => 'fa-headset',
            self::DELIVERY_AGENT => 'fa-motorcycle',
        };
    }

    /**
     * قائمة القيم (Values)
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * قائمة (value => label) لعناصر Select
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $type) => [$type->value => $type->label()])
            ->toArray();
    }

    /**
     * قائمة كاملة مع التفاصيل
     */
    public static function detailed(): array
    {
        return collect(self::cases())->map(fn (self $type) => [
            'value' => $type->value,
            'label' => $type->label(),
            'color' => $type->color(),
            'icon'  => $type->icon(),
        ])->toArray();
    }

    /**
     * المستخدمون الداخليون (Staff)
     */
    public static function internalTypes(): array
    {
        return [
            self::SUPER_ADMIN,
            self::ADMIN,
            self::BRANCH,
            self::SUPPORT,
            self::DELIVERY_AGENT,
        ];
    }

    public static function externalTypes(): array
    {
        return [
            self::CUSTOMER,
        ];
    }

    /**
     * دوال مساعدة للتحقق من النوع
     */
    public function isSuperAdmin(): bool
    {
        return $this === self::SUPER_ADMIN;
    }

    public function isAdmin(): bool
    {
        return $this === self::ADMIN;
    }

    public function isBranch(): bool
    {
        return $this === self::BRANCH;
    }

    public function isCustomer(): bool
    {
        return $this === self::CUSTOMER;
    }

    public function isSupport(): bool
    {
        return $this === self::SUPPORT;
    }

    public function isDeliveryAgent(): bool
    {
        return $this === self::DELIVERY_AGENT;
    }

    /**
     * هل هذا المستخدم داخلي (موظف)؟
     */
    public function isStaff(): bool
    {
        return in_array($this, self::internalTypes(), true);
    }

    /**
     * هل هذا المستخدم خارجي (عميل)؟
     */
    public function isExternal(): bool
    {
        return in_array($this, self::externalTypes(), true);
    }

    /**
     * هل يحتاج 2FA إلزامي؟
     */
    public function requiresTwoFactor(): bool
    {
        return match($this) {
            self::SUPER_ADMIN, self::ADMIN => true,
            self::BRANCH, self::SUPPORT, self::DELIVERY_AGENT => true,
            self::CUSTOMER => false,
        };
    }

    /**
     * هل يمكنه الوصول للوحة التحكم الإدارية؟
     */
    public function canAccessAdminPanel(): bool
    {
        return match($this) {
            self::SUPER_ADMIN, self::ADMIN, self::SUPPORT => true,
            self::BRANCH, self::DELIVERY_AGENT, self::CUSTOMER => false,
        };
    }

    /**
     * البادئة الخاصة بالمسار (Route Prefix)
     */
    public function panelPrefix(): string
    {
        return match($this) {
            self::SUPER_ADMIN, self::ADMIN, self::SUPPORT => 'admin',
            self::BRANCH         => 'branch',
            self::DELIVERY_AGENT => 'agent',
            self::CUSTOMER       => '/',
        };
    }

    /**
     * القيمة الافتراضية
     */
    public static function default(): self
    {
        return self::CUSTOMER;
    }

    /**
     * التحويل الآمن من قيمة نصية
     */
    public static function safeFrom(?string $value): self
    {
        return self::tryFrom($value ?? '') ?? self::default();
    }
}