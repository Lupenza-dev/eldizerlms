<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_requests', function (Blueprint $table) {
            $table->string('receipt')->nullable()->after('payment_date');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('receipt')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payment_requests', function (Blueprint $table) {
            $table->dropColumn('receipt');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('receipt');
        });
    }
};
