<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One store for every uploaded file. Asset files from the previous migration move here.
     */
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->restrictOnDelete();
            $table->foreignId('asset_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('family_member_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('category', 32);
            $table->boolean('is_private')->default(false);
            $table->date('expires_on')->nullable();
            $table->text('notes')->nullable();
            $table->string('original_name');
            $table->string('path');
            $table->string('mime_type', 128);
            $table->unsignedInteger('size');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['household_id', 'category']);
            $table->index(['household_id', 'expires_on']);
        });

        $categories = ['registration' => 'vehicle'];

        DB::table('asset_documents')
            ->join('assets', 'assets.id', '=', 'asset_documents.asset_id')
            ->orderBy('asset_documents.id')
            ->select('asset_documents.*', 'assets.household_id')
            ->get()
            ->each(fn (object $row) => DB::table('documents')->insert([
                'household_id' => $row->household_id,
                'asset_id' => $row->asset_id,
                'title' => pathinfo($row->original_name, PATHINFO_FILENAME),
                'category' => $categories[$row->kind] ?? $row->kind,
                'original_name' => $row->original_name,
                'path' => $row->path,
                'mime_type' => $row->mime_type,
                'size' => $row->size,
                'uploaded_by' => $row->uploaded_by,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ]));

        Schema::dropIfExists('asset_documents');
    }

    public function down(): void
    {
        Schema::create('asset_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16);
            $table->string('original_name');
            $table->string('path');
            $table->string('mime_type', 128);
            $table->unsignedInteger('size');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::dropIfExists('documents');
    }
};
