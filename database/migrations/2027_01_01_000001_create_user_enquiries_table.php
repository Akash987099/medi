<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_enquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('email', 191)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('subject', 160)->nullable();
            $table->text('message');
            $table->string('status', 20)->default('new');
            $table->timestamps();
            $table->index(['user_id', 'id']);
            $table->index(['user_id', 'status', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_enquiries');
    }
};
