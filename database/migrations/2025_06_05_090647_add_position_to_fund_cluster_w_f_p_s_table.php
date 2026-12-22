<?php

    use Illuminate\Database\Migrations\Migration;
    use Illuminate\Database\Schema\Blueprint;
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Schema;

    return new class extends Migration {
        /**
         * Run the migrations.
         *
         * @return void
         */
        public function up()
        {
            Schema::table('fund_cluster_w_f_p_s', function (Blueprint $table) {
                $table->integer('position')->default(0);
            });

            foreach ([1 => 100, 2 => 200, 3 => 300, 4 => 400, 5 => 600, 6 => 700, 7 => 500] as $id => $position) {
                DB::table('fund_cluster_w_f_p_s')->where('id', $id)->update(['position' => $position]);
            }
        }

        /**
         * Reverse the migrations.
         *
         * @return void
         */
        public function down()
        {
            Schema::table('fund_cluster_w_f_p_s', function (Blueprint $table) {
                //
            });
        }
    };
