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
            //
                $table->decimal('trust_score', 5, 2)->default(50.00)-> after('email');
                $table->string('telegram_chat_id')->nullable()-> after('trust_score');
            });
        
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            //
            $table->dropColumn(['trust_score', 'telegram_chat_id']);
        });
    }
};
