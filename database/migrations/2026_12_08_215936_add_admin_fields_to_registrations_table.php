<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Offline registrations, admin bookkeeping and alumni login fields.
     */
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->string('reg_no', 20)->nullable()->unique()->after('public_id');
            $table->string('source', 10)->default('online')->index()->after('reg_no');
            $table->string('form_no', 30)->nullable()->unique()->after('source');
            $table->foreignId('collector_id')->nullable()->after('form_no')->constrained()->nullOnDelete();
            $table->foreignId('entered_by_id')->nullable()->after('collector_id')->constrained('users')->nullOnDelete();
            $table->timestamp('registered_at')->nullable()->index()->after('entered_by_id');
            $table->text('notes')->nullable()->after('memory');
            $table->boolean('show_phone_to_batch')->default(false)->after('volunteer');
            $table->string('password')->nullable();
            $table->text('password_encrypted')->nullable();
            $table->rememberToken();
            $table->timestamp('last_login_at')->nullable();
            $table->softDeletes();
            $table->string('phone', 20)->nullable()->change();
            $table->index('batch');
        });

        DB::table('registrations')->whereNull('registered_at')->update(['registered_at' => DB::raw('created_at')]);

        // Existing registrations get a registration number and a login password.
        DB::table('registrations')->whereNull('reg_no')->orderBy('id')->each(function ($row) {
            $password = (string) random_int(10_000_000, 99_999_999);

            DB::table('registrations')->where('id', $row->id)->update([
                'reg_no' => 'DGM-'.str_pad((string) $row->id, 5, '0', STR_PAD_LEFT),
                'password' => Hash::make($password),
                'password_encrypted' => Crypt::encryptString($password),
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('collector_id');
            $table->dropConstrainedForeignId('entered_by_id');
            $table->dropUnique(['reg_no']);
            $table->dropUnique(['form_no']);
            $table->dropIndex(['source']);
            $table->dropIndex(['registered_at']);
            $table->dropIndex(['batch']);
            $table->dropColumn([
                'reg_no', 'source', 'form_no', 'registered_at', 'notes', 'show_phone_to_batch',
                'password', 'password_encrypted', 'remember_token', 'last_login_at', 'deleted_at',
            ]);
        });
    }
};
