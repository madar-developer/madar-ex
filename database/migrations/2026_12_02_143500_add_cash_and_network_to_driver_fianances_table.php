<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddCashAndNetworkToDriverFianancesTable extends Migration
{
    public function up()
    {
        Schema::table('driver_fianances', function (Blueprint $table) {
            $table->decimal('cash_amount', 12, 2)->nullable()->default(0)->after('total_amount');
            $table->decimal('network_amount', 12, 2)->nullable()->default(0)->after('cash_amount');
        });
    }

    public function down()
    {
        Schema::table('driver_fianances', function (Blueprint $table) {
            $table->dropColumn(['cash_amount', 'network_amount']);
        });
    }
}
