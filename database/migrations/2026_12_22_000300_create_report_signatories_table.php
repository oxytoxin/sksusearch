<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const SIGNATORIES = [
        'cashier' => ['TARHATA K. USMAN', 'Administrative Officer V'],
        'accountant' => ['EFDEL JOHN P. CANLAS', 'Accountant III'],
        'approver' => ['REYNALDO H. DALAYAP JR.', 'VP for FARG'],
        'courier' => ['MICHELLE M. TOMIAS', 'Administrative Aide VI'],
    ];

    public function up(): void
    {
        Schema::create('report_signatories', function (Blueprint $table) {
            $table->id();
            $table->string('role')->unique();
            $table->foreignId('office_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('position_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('employee_information_id')->nullable()->constrained('employee_information')->nullOnDelete();
            $table->string('title')->nullable();
            $table->timestamps();
        });

        foreach (self::SIGNATORIES as $role => [$name, $title]) {
            $employee = DB::table('employee_information')->where('full_name', $name)->first();

            DB::table('report_signatories')->insert([
                'role' => $role,
                'office_id' => $employee?->office_id,
                'position_id' => $employee?->position_id,
                'employee_information_id' => $employee?->id,
                'title' => $title,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('report_signatories');
    }
};
