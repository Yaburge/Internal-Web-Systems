<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('groupchat', function (Blueprint $table) {
            $table->integer('id')->autoIncrement();
            $table->string('groupname');
            $table->timestamps();
        });

        \DB::table('groupchat')->insert(['id' => 1, 'groupname' => 'All Staff', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('groupchat');
    }
};
