<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat', function (Blueprint $table) {
            $table->integer('id')->autoIncrement();
            $table->integer('sender_id');
            $table->foreign('sender_id')->references('id')->on('users')->cascadeOnDelete();
            $table->text('message')->nullable();
            $table->integer('receiver_id')->nullable();
            $table->foreign('receiver_id')->references('id')->on('users')->nullOnDelete();
            $table->tinyInteger('group_status')->default(1)->comment('1=direct, 2=group');
            $table->integer('groupchat_id')->nullable();
            $table->foreign('groupchat_id')->references('id')->on('groupchat')->cascadeOnDelete();
            $table->timestamps();
            $table->index(['sender_id', 'receiver_id']);
            $table->index('groupchat_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat');
    }
};
