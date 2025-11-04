<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->foreignId('role_id')->constrained()->onDelete('cascade')->after('phone');
            $table->foreignId('localisation_id')->nullable()->constrained()->onDelete('set null')->after('role_id');
            $table->string('avatar')->nullable()->after('localisation_id');
            $table->boolean('is_active')->default(true)->after('avatar');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->dropForeign(['localisation_id']);
            $table->dropColumn(['phone', 'role_id', 'localisation_id', 'avatar', 'is_active']);
        });
    }
};
