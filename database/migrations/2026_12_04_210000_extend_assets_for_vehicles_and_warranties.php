<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->string('brand')->nullable()->after('name');
            $table->string('model')->nullable()->after('brand');
            $table->string('serial_number', 128)->nullable()->after('model');
            $table->string('location')->nullable()->after('serial_number');
            $table->date('purchased_on')->nullable()->after('location');
            $table->decimal('purchase_price', 10, 2)->nullable()->after('purchased_on');
            $table->date('warranty_expires_on')->nullable()->after('purchase_price');
            $table->string('warranty_provider')->nullable()->after('warranty_expires_on');
            $table->string('license_plate', 32)->nullable()->after('warranty_provider');
            $table->string('vin', 32)->nullable()->after('license_plate');
            $table->date('registration_expires_on')->nullable()->after('vin');
            $table->string('insurance_provider')->nullable()->after('registration_expires_on');
            $table->date('insurance_expires_on')->nullable()->after('insurance_provider');
            $table->unsignedInteger('current_mileage')->nullable()->after('insurance_expires_on');
            $table->date('mileage_recorded_on')->nullable()->after('current_mileage');
            $table->timestamp('archived_at')->nullable()->after('notes');
        });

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

        Schema::create('asset_mileage_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->date('recorded_on');
            $table->unsignedInteger('mileage');
            $table->string('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['asset_id', 'recorded_on']);
        });

        Schema::table('maintenance_items', function (Blueprint $table) {
            $table->string('recurrence_rule')->nullable()->change();
            $table->date('starts_on')->nullable()->change();
            $table->unsignedInteger('mileage_interval')->nullable()->after('due_on');
            $table->unsignedInteger('due_mileage')->nullable()->after('mileage_interval');
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_items', function (Blueprint $table) {
            $table->dropColumn(['mileage_interval', 'due_mileage']);
        });

        Schema::dropIfExists('asset_mileage_readings');
        Schema::dropIfExists('asset_documents');

        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn([
                'brand', 'model', 'serial_number', 'location', 'purchased_on', 'purchase_price',
                'warranty_expires_on', 'warranty_provider', 'license_plate', 'vin', 'registration_expires_on',
                'insurance_provider', 'insurance_expires_on', 'current_mileage', 'mileage_recorded_on', 'archived_at',
            ]);
        });
    }
};
