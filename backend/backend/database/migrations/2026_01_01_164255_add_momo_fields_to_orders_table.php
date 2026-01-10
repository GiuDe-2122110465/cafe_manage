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
    Schema::table('orders', function (Blueprint $table) {
        if (!Schema::hasColumn('orders', 'payment_method')) {
            $table->string('payment_method')->default('cod')->after('status');
        }
        if (!Schema::hasColumn('orders', 'payment_status')) {
            $table->string('payment_status')->default('pending')->after('payment_method');
        }
        if (!Schema::hasColumn('orders', 'note')) {
            $table->text('note')->nullable()->after('payment_status');
        }
    });
}

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            //
        });
    }
};
