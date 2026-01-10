<script setup>
import { ref, onMounted, computed } from 'vue';
import axiosClient from '../../api/axios';

const tables = ref([]);
const loading = ref(true);
const quantity = ref(1);
const processing = ref(false);

// 1. Lấy danh sách bàn
const fetchTables = async () => {
  try {
    loading.value = true;
    const res = await axiosClient.get('/admin/tables');
    tables.value = res.data;
  } catch (err) {
    console.error("Lỗi:", err);
  } finally {
    loading.value = false;
  }
};

// 2. Cấp bàn hàng loạt
const handleAddTables = async () => {
  if (quantity.value < 1) return;
  processing.value = true;
  try {
    await axiosClient.post('/admin/tables', { quantity: quantity.value });
    quantity.value = 1;
    await fetchTables(); // Load lại để thấy QR mới
  } catch (err) {
    alert('Lỗi thêm bàn');
  } finally {
    processing.value = false;
  }
};

// 3. Xóa bàn
const deleteTable = async (id) => {
  if (!confirm('Xác nhận xóa bàn này?')) return;
  try {
    await axiosClient.delete(`/admin/tables/${id}`);
    tables.value = tables.value.filter(t => t.id !== id);
  } catch (err) {
    alert('Lỗi khi xóa');
  }
};

onMounted(() => fetchTables());
const totalTables = computed(() => tables.value.length);

// Hàm tạo Link QR động dựa trên ID bàn hoặc table_number
// Hàm tạo Link QR động dẫn tới /menu/table/:id
const getQrUrl = (table) => {
  // Lấy domain hiện tại (ví dụ: http://localhost:5173 hoặc https://yourdomain.com)
  const baseUrl = window.location.origin; 
  
  // Tạo path theo cấu trúc /menu/table/:id
  const path = `/menu/table/${table.id}`;
  
  // Kết hợp thành link đầy đủ
  const fullUrl = `${baseUrl}${path}`;
  
  // Trả về link ảnh QR từ API
  return `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(fullUrl)}`;
};
</script>

<template>
  <div class="p-6 bg-slate-50 min-h-screen">
    <div class="max-w-6xl mx-auto">
      
      <div class="flex justify-between items-center mb-10">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase italic tracking-tighter">Hệ thống bàn & QR</h1>
          <p class="text-slate-400 text-xs font-bold uppercase tracking-widest">Tổng cộng: {{ totalTables }} vị trí</p>
        </div>

        <div class="flex gap-2 bg-white p-2 rounded-2xl shadow-sm border border-slate-200">
          <input v-model="quantity" type="number" class="w-20 text-center font-black border-0 focus:ring-0 text-blue-600" min="1">
          <button @click="handleAddTables" :disabled="processing" class="bg-blue-600 text-white px-8 py-3 rounded-xl font-black text-xs uppercase hover:bg-slate-900 transition-all shadow-lg shadow-blue-100">
            {{ processing ? 'Đang tạo...' : '+ Thêm bàn mới' }}
          </button>
        </div>
      </div>

      <div v-if="loading" class="text-center py-20 font-black text-slate-300 uppercase animate-pulse">Đang tải sơ đồ...</div>

      <div v-else class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-6">
        <div v-for="table in tables" :key="table.id" 
          class="bg-white p-6 rounded-[2.5rem] border border-slate-100 shadow-sm flex flex-col items-center group relative hover:shadow-xl transition-all hover:-translate-y-1">
          
          <span class="text-[10px] font-black text-slate-300 mb-1 uppercase tracking-widest">Mã số #{{ table.id }}</span>
          <span class="text-2xl font-black text-slate-800 italic mb-4">{{ table.table_number }}</span>
          
          <div class="bg-slate-50 p-3 rounded-3xl border border-slate-100 mb-4 shadow-inner">
            <img :src="getQrUrl(table)" :alt="table.table_number" class="w-32 h-32 mix-blend-multiply">
          </div>

          <button @click="deleteTable(table.id)" class="text-[10px] font-black text-red-400 hover:text-red-600 uppercase tracking-tighter border-t border-slate-50 pt-3 w-full text-center transition-colors">
            Xóa bàn
          </button>
        </div>
      </div>

      <div v-if="tables.length === 0 && !loading" class="text-center py-32 bg-white rounded-[3rem] border-2 border-dashed border-slate-200">
        <p class="text-slate-300 font-black uppercase italic">Chưa có bàn nào được thiết lập</p>
      </div>
    </div>
  </div>
</template>