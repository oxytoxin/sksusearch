<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('issued_payments', function (Blueprint $table) {
            $table->string('payee_bank_account')->nullable()->after('payee');
            $table->decimal('withholding_tax', 18, 2)->default(0)->after('amount');
        });
    }

    public function down(): void
    {
        Schema::table('issued_payments', function (Blueprint $table) {
            $table->dropColumn(['payee_bank_account', 'withholding_tax']);
        });
    }
};
