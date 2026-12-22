<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('fund_clusters')
            ->where('name', '101 - Continuing')
            ->whereNull('fund_cluster_group_id')
            ->update(['fund_cluster_group_id' => DB::table('fund_cluster_groups')->where('name', '101')->value('id')]);
    }
};
