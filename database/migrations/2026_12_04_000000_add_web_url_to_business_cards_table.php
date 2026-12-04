<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddWebUrlToBusinessCardsTable extends Migration
{
    public function up()
    {
        Schema::table('business_cards', function (Blueprint $table) {
            $table->text('web_url')->nullable();
        });
    }

    public function down()
    {
        Schema::table('business_cards', function (Blueprint $table) {
            $table->dropColumn('web_url');
        });
    }
}
