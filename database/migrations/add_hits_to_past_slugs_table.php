<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * For a table created before 1.1: the visits of each address.
 */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn($this->table(), 'hits')) {
            return;
        }

        Schema::table($this->table(), function (Blueprint $table): void {
            $table->timestamp('last_hit_at')->nullable();
            $table->unsignedInteger('hits')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table($this->table(), function (Blueprint $table): void {
            $table->dropColumn(['last_hit_at', 'hits']);
        });
    }

    private function table(): string
    {
        $configured = function_exists('config') ? config('slug-history.table', 'past_slugs') : null;

        return is_string($configured) && $configured !== '' ? $configured : 'past_slugs';
    }
};
