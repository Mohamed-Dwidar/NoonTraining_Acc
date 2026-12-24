<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * "رقم مرجع السداد" — required for تابي / تمارا, optional for other methods.
     */
    public function up(): void
    {
        Schema::table('course_reg_payments', function (Blueprint $table) {
            $table->string('reference_number', 100)->nullable()->after('payment_method_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('course_reg_payments', function (Blueprint $table) {
            $table->dropColumn('reference_number');
        });
    }
};
