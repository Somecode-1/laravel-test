<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('organizations', 'address')) {
            return;
        }

        Schema::table('organizations', function (Blueprint $table): void {
            $table->text('address')->nullable()->after('name');
            $table->string('category')->nullable()->after('address');
            $table->string('phone')->nullable()->after('category');
            $table->string('working_hours')->nullable()->after('phone');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('organizations', 'address')) {
            return;
        }

        Schema::table('organizations', function (Blueprint $table): void {
            $table->dropColumn([
                'address',
                'category',
                'phone',
                'working_hours',
            ]);
        });
    }
};
