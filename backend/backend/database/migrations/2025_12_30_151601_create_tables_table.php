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
    Schema::create('tables', function (Blueprint $table) {
    $table->id();
    $table->integer('number')->unique(); // Dùng để định danh số bàn (1, 2, 3...)
    $table->string('table_number');      // Dùng để hiển thị (Bàn 01, Bàn 02...)
    $table->enum('status', ['empty', 'occupied', 'reserved'])->default('empty');
    $table->text('qr_code')->nullable();
    $table->timestamp('last_activity')->nullable();
    $table->timestamps();
});
}

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('tables');
    }
};
