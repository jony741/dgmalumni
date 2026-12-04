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
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('father_name')->nullable();
            $table->string('address')->nullable();
            $table->string('last_class', 50);
            $table->string('batch', 30);
            $table->string('phone', 20)->unique();
            $table->string('whatsapp', 20)->nullable();
            $table->string('profession')->nullable();
            $table->string('location', 100)->nullable();
            $table->string('photo_path')->nullable();
            $table->text('memory')->nullable();
            $table->boolean('volunteer')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
