<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Offline (cash / personal wallet) payments share the payments table with bKash ones.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('method', 20)->default('bkash_gateway')->index()->after('currency');
            $table->foreignId('collector_id')->nullable()->after('method')->constrained()->nullOnDelete();
            $table->foreignId('recorded_by_id')->nullable()->after('collector_id')->constrained('users')->nullOnDelete();
            $table->string('receipt_no', 50)->nullable()->after('trx_id');
            $table->string('note')->nullable()->after('failure_reason');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('collector_id');
            $table->dropConstrainedForeignId('recorded_by_id');
            $table->dropIndex(['method']);
            $table->dropColumn(['method', 'receipt_no', 'note']);
        });
    }
};
