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
    Schema::create('peer_ratings', function (Blueprint $table) {
        $table->id();
        $table->foreignId('from_user_id')->constrained('users')->onDelete('cascade'); // Người viết đánh giá
        $table->foreignId('to_user_id')->constrained('users')->onDelete('cascade');   // Đồng nghiệp được đánh giá
        $table->integer('rating');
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
        Schema::dropIfExists('peer_ratings');
    }
};
