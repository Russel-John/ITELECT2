<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->string('password')->nullable()->after('email');
            $table->string('api_token_hash', 64)->nullable()->unique()->after('password');
            $table->timestamp('last_login_at')->nullable()->after('api_token_hash');
        });
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropUnique(['api_token_hash']);
            $table->dropColumn(['password', 'api_token_hash', 'last_login_at']);
        });
    }
};
