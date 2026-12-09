<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCompanyNameToBusinessCardsTable extends Migration
{
    public function up()
    {
        Schema::table('business_cards', function (Blueprint $table) {
            $table->string('company_name')->nullable()->after('sub_title');
        });
    }

    public function down()
    {
        Schema::table('business_cards', function (Blueprint $table) {
            $table->dropColumn('company_name');
        });
    }
}
