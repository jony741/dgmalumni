<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Append-only audit trail: who added or changed what, and when.
     */
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->nullableMorphs('causer');      // admin User, alumnus Registration, or null = system
            $table->string('causer_name')->nullable(); // snapshot, still readable if the causer is deleted
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('subject_label')->nullable(); // snapshot, e.g. "DGM-00042 · Karim"
            $table->foreignId('registration_id')->nullable()->index(); // groups a registration's own and its payments' history
            $table->string('event', 40)->index();
            $table->string('description');
            $table->json('changes')->nullable();   // {field: {old, new}}
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
