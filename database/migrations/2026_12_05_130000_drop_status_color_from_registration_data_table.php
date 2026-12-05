<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The colour lives on the status; this copy drifted and nothing read it.
     */
    public function up(): void
    {
        Schema::table('registration_data', function (Blueprint $table) {
            $table->dropColumn('status_color');
        });
    }

    public function down(): void
    {
        Schema::table('registration_data', function (Blueprint $table) {
            $table->string('status_color')->default('red')->nullable();
        });
    }
};
