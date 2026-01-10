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
    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('username')->unique(); // Thêm cột này để đăng nhập
        $table->string('name');
        $table->string('email')->unique()->nullable(); // Cho phép null
        $table->string('phone')->nullable();           // Thêm cột SĐT, cho phép null
        $table->timestamp('email_verified_at')->nullable();
        $table->string('password');
        $table->string('role')->default('staff'); 
        $table->rememberToken();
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
        Schema::dropIfExists('users');
    }
};
