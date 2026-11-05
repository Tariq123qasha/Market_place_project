<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->addIndex('carts', 'carts_session_id_idx', ['session_id']);
        $this->addIndex('carts', 'carts_user_id_idx', ['user_id']);
        $this->addIndex('wishlists', 'wishlists_customer_default_idx', ['customer_id', 'is_default']);
        $this->addIndex('conversations', 'conversations_customer_idx', ['customer_id']);
        $this->addIndex('delivery_tasks', 'delivery_tasks_status_agent_idx', ['status', 'agent_id']);
        $this->addIndex('products', 'products_featured_status_idx', ['is_featured', 'status']);
        $this->addIndex('products', 'products_status_branch_idx', ['status', 'branch_id']);
    }

    public function down(): void {}

    protected function addIndex(string $table, string $name, array $columns): void
    {
        if (! Schema::hasTable($table)) return;
        $existing = collect(DB::select("SHOW INDEX FROM `{$table}`"))->pluck('Key_name')->unique();
        if ($existing->contains($name)) return;

        Schema::table($table, function (Blueprint $t) use ($columns, $name) {
            $t->index($columns, $name);
        });
    }
};