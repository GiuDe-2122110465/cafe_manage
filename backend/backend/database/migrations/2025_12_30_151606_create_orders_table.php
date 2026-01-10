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
    Schema::create('orders', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
        $table->foreignId('table_id')->constrained()->onDelete('cascade');
        $table->decimal('total_amount', 15, 2)->default(0);
        $table->enum('status', ['pending', 'processing', 'completed', 'cancelled'])->default('pending');
        
        // CHỖ NÀY: Xóa ->after('status') đi. 
        // Viết ở đây thì trong Database nó sẽ tự động nằm sau status.
        $table->boolean('hidden_in_dashboard')->default(false); 
        $table->boolean('is_archived')->default(false); // Đơn hàng đã được lưu trữ/ẩn
        $table->enum('payment_status', ['unpaid', 'paid'])->default('unpaid');
        $table->string('note')->nullable();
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
        Schema::dropIfExists('orders');
    }
};
