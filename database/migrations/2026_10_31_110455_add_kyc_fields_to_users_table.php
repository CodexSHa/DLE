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
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'identity_number')) {
                $table->string('identity_number')->nullable();
            }
            if (!Schema::hasColumn('users', 'identity_document')) {
                $table->string('identity_document')->nullable();
            }
            if (!Schema::hasColumn('users', 'verification_status')) {
                $table->string('verification_status')->default('unverified');
            }
            if (!Schema::hasColumn('users', 'kycaid_applicant_id')) {
                $table->string('kycaid_applicant_id')->nullable();
            }
            if (!Schema::hasColumn('users', 'kycaid_verification_id')) {
                $table->string('kycaid_verification_id')->nullable();
            }
            if (!Schema::hasColumn('users', 'kyc_status')) {
                $table->string('kyc_status')->default('pending');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columnsToDrop = array_filter([
                Schema::hasColumn('users', 'kycaid_applicant_id') ? 'kycaid_applicant_id' : null,
                Schema::hasColumn('users', 'kycaid_verification_id') ? 'kycaid_verification_id' : null,
                Schema::hasColumn('users', 'kyc_status') ? 'kyc_status' : null,
            ]);

            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};