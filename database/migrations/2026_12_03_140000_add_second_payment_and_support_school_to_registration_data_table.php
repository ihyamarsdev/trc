<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Money in TEXT instead of VARCHAR(255): `registration_data` is close to MySQL's 65,535-byte row limit.
     */
    public function up(): void
    {
        Schema::table('registration_data', function (Blueprint $table) {
            $table->date('received_date')->nullable();
            $table->text('total_received_2')->nullable();
            $table->date('received_2_date')->nullable();
            $table->text('total_support_school_2')->nullable();
            $table->date('support_school_2_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('registration_data', function (Blueprint $table) {
            $table->dropColumn(['received_date', 'total_received_2', 'received_2_date', 'total_support_school_2', 'support_school_2_date']);
        });
    }
};
