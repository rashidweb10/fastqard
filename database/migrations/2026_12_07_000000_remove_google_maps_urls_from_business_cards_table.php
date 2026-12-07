<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RemoveGoogleMapsUrlsFromBusinessCardsTable extends Migration
{
    public function up()
    {
        Schema::table('business_cards', function (Blueprint $table) {
            if (Schema::hasColumn('business_cards', 'google_maps_resolved_url')) {
                $table->dropColumn('google_maps_resolved_url');
            }

            if (Schema::hasColumn('business_cards', 'google_maps_url')) {
                $table->dropColumn('google_maps_url');
            }
        });
    }

    public function down()
    {
        Schema::table('business_cards', function (Blueprint $table) {
            if (!Schema::hasColumn('business_cards', 'google_maps_url')) {
                $table->text('google_maps_url')->nullable();
            }

            if (!Schema::hasColumn('business_cards', 'google_maps_resolved_url')) {
                $table->text('google_maps_resolved_url')->nullable();
            }
        });
    }
}
