<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Optional details. All nullable: existing registrations simply stay empty.
     */
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->string('mother_name')->nullable()->after('father_name');
            $table->string('gender', 10)->nullable()->after('mother_name');
            $table->string('blood_group', 5)->nullable()->after('gender');
            $table->string('organization_name')->nullable()->after('profession');
            $table->string('organization_address')->nullable()->after('organization_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn(['mother_name', 'gender', 'blood_group', 'organization_name', 'organization_address']);
        });
    }
};
