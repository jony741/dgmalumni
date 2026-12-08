<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->ulid('public_id')->nullable()->after('id');
            $table->string('payment_status', 20)->default('unpaid')->index()->after('volunteer');
            $table->timestamp('paid_at')->nullable()->after('payment_status');
        });

        // Give existing rows a public id before making it required.
        DB::table('registrations')->whereNull('public_id')->orderBy('id')->each(
            fn ($row) => DB::table('registrations')->where('id', $row->id)->update(['public_id' => (string) Str::ulid()])
        );

        Schema::table('registrations', function (Blueprint $table) {
            $table->ulid('public_id')->nullable(false)->unique()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropUnique(['public_id']);
            $table->dropIndex(['payment_status']);
            $table->dropColumn(['public_id', 'payment_status', 'paid_at']);
        });
    }
};
