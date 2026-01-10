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
    // Bảng đánh giá món ăn (liên kết với sản phẩm và đơn hàng)
    Schema::create('product_ratings', function (Blueprint $table) {
        $table->id();
        $table->foreignId('order_id')->constrained()->onDelete('cascade');
        $table->foreignId('product_id')->constrained()->onDelete('cascade');
        $table->integer('rating')->default(5); // 1-5 sao
        $table->text('comment')->nullable();
        $table->timestamps();
    });

    // Bảng đánh giá nhân viên (liên kết với đơn hàng)
    Schema::create('staff_ratings', function (Blueprint $table) {
        $table->id();
        $table->foreignId('order_id')->constrained()->onDelete('cascade');
        $table->foreignId('table_id')->constrained()->onDelete('cascade'); // Đánh giá cho bàn nào
        $table->integer('rating')->default(5);
        $table->text('comment')->nullable();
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
        Schema::dropIfExists('staff_ratings');
    Schema::dropIfExists('product_ratings');
    }
};
