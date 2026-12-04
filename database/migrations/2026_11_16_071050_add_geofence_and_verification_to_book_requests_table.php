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
        Schema::table('book_requests', function (Blueprint $table) {
            //
             if (!Schema::hasColumn('book_requests', 'verification_code')) {
            $table->string('verification_code', 6)->nullable()->after('status');
            }
             if (!Schema::hasColumn('book_requests', 'verification_expires_at')) {
            $table->timestamp('verification_expires_at')->nullable()->after('verification_code'); 
            }
             if (!Schema::hasColumn('book_requests', 'verified_latitude')) {
            $table->decimal('verified_latitude', 10, 7)->nullable()->after('verification_expires_at'); 
            }
             if (!Schema::hasColumn('book_requests', 'verified_longitude')) {
            $table->decimal('verified_longitude', 10, 7)->nullable()->after('verified_latitude'); 
            }
             if (!Schema::hasColumn('book_requests', 'distance_meters')) {
            $table->decimal('distance_meters', 8, 2)->nullable()->after('verified_longitude'); 
            }
             if (!Schema::hasColumn('book_requests', 'handoff_verified_at')) {
            $table->timestamp('handoff_verified_at')->nullable()->after('distance_meters'); 
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('book_requests', function (Blueprint $table) {
            //
            $table->dropColumn([
                'verification_code',
                'verification_expires_at',
                'verified_latitude',
                'verified_longitude',
                'distance_meters',
                'handoff_verified_at',
            ]);


            foreach ($columns as $column) {
                if (schema::hasColumn('book_requests', column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
