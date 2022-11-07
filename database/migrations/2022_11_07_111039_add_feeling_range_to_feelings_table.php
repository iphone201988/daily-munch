<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFeelingRangeToFeelingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('feelings', function (Blueprint $table) {
            //

            $table->integer('feeling_range')->after('user_id')->default(0)->comment('range value in percentage');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('feelings', function (Blueprint $table) {
            //
            $table->dropColumn('feeling_range');
        });
    }
}
