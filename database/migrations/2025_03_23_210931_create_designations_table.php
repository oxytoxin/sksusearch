<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('designations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campus_id')->constrained();
            $table->foreignId('office_id')->constrained();
            $table->foreignId('position_id')->constrained();
            $table->foreignId('employee_information_id')->constrained('employee_information');
            $table->timestamps();
        });

        Schema::table('activity_design_signatories', function (Blueprint $table) {
            $table->foreign('designation_id')->references('id')->on('designations');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('activity_design_signatories', function (Blueprint $table) {
            $table->dropForeign(['designation_id']);
        });

        Schema::dropIfExists('designations');
    }
};
