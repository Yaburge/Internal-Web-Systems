<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('logs', function (Blueprint $table) {
            // Increase from varchar(100) to text — audit action strings easily exceed 100 chars
            $table->text('action')->nullable()->change();
            // Also ensure ip_address supports IPv6 full length
            $table->string('ip_address', 45)->nullable()->change();
            // Increase user_agent to store full browser string
            $table->string('user_agent', 500)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('logs', function (Blueprint $table) {
            $table->string('action', 100)->nullable()->change();
            $table->string('ip_address', 45)->nullable()->change();
            $table->string('user_agent', 200)->nullable()->change();
        });
    }
};
