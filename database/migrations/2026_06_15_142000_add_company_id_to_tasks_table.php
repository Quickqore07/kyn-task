<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('assign_to')->constrained()->nullOnDelete();
            $table->json('social_media')->nullable()->after('company_id');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->json('company_access')->nullable()->after('parent_id');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('company_id');
            $table->dropColumn('social_media');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('company_access');
        });
    }
};
