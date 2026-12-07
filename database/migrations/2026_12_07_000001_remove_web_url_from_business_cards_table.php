<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RemoveWebUrlFromBusinessCardsTable extends Migration
{
    public function up()
    {
        if (Schema::hasColumn('business_cards', 'web_url')) {
            Schema::table('business_cards', function (Blueprint $table) {
                $table->dropColumn('web_url');
            });
        }
    }

    public function down()
    {
        if (!Schema::hasColumn('business_cards', 'web_url')) {
            Schema::table('business_cards', function (Blueprint $table) {
                $table->text('web_url')->nullable();
            });
        }
    }
}
