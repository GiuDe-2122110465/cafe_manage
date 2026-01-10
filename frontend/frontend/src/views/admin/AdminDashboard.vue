<script setup>
import { ref, onMounted } from 'vue';
import axiosClient from '../../api/axios';

const stats = ref({ revenue: 0, orders: 0, products: 0, staff: 0 });

onMounted(async () => {
    try {
        // Giả sử bạn có 1 endpoint lấy thống kê tổng quát
        const res = await axiosClient.get('/admin/stats');
        stats.value = res.data;
    } catch (e) {
        // Nếu chưa có API stats, dùng dữ liệu giả để test giao diện
        stats.value = { revenue: 5000000, orders: 120, products: 45, staff: 8 };
    }
});
</script>

<template>
  <div class="space-y-6">
    <h1 class="text-2xl font-black text-gray-800 uppercase">Tổng quan hệ thống</h1>
    
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
      <div class="bg-white p-6 rounded-2xl shadow-sm border-l-4 border-orange-500">
        <p class="text-xs font-bold text-gray-400 uppercase">Doanh thu</p>
        <p class="text-2xl font-black text-gray-800">{{ stats.revenue.toLocaleString() }}đ</p>
      </div>

      <div class="bg-white p-6 rounded-2xl shadow-sm border-l-4 border-blue-500">
        <p class="text-xs font-bold text-gray-400 uppercase">Đơn hàng</p>
        <p class="text-2xl font-black text-gray-800">{{ stats.orders }}</p>
      </div>

      <div class="bg-white p-6 rounded-2xl shadow-sm border-l-4 border-green-500">
        <p class="text-xs font-bold text-gray-400 uppercase">Sản phẩm</p>
        <p class="text-2xl font-black text-gray-800">{{ stats.products }}</p>
      </div>

      <div class="bg-white p-6 rounded-2xl shadow-sm border-l-4 border-purple-500">
        <p class="text-xs font-bold text-gray-400 uppercase">Nhân viên</p>
        <p class="text-2xl font-black text-gray-800">{{ stats.staff }}</p>
      </div>
    </div>

    </div>
</template>