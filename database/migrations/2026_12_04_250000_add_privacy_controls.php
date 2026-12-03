<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Notes columns that are encrypted at rest from now on.
     *
     * @var array<string, string>
     */
    private const array ENCRYPTED = [
        'family_members' => 'notes',
        'family_contacts' => 'notes',
        'documents' => 'notes',
    ];

    /**
     * Household deletion with a grace period, member accounts that can be deleted without
     * losing the household's tasks and inbox, and encrypted notes.
     */
    public function up(): void
    {
        Schema::table('households', function (Blueprint $table) {
            $table->timestamp('deletion_scheduled_for')->nullable();
            $table->foreignId('deletion_requested_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign(['creator_id']);
            $table->foreignId('creator_id')->nullable()->change();
            $table->foreign('creator_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('inbox_items', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->foreignId('created_by')->nullable()->change();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });

        foreach (self::ENCRYPTED as $table => $column) {
            DB::table($table)->whereNotNull($column)->orderBy('id')->select('id', $column)
                ->each(fn (object $row) => DB::table($table)->where('id', $row->id)->update([$column => Crypt::encryptString($row->{$column})]));
        }
    }

    public function down(): void
    {
        foreach (self::ENCRYPTED as $table => $column) {
            DB::table($table)->whereNotNull($column)->orderBy('id')->select('id', $column)
                ->each(fn (object $row) => DB::table($table)->where('id', $row->id)->update([$column => Crypt::decryptString($row->{$column})]));
        }

        Schema::table('households', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deletion_requested_by');
            $table->dropColumn('deletion_scheduled_for');
        });
    }
};
