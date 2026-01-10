<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue';
import axiosClient from '../../api/axios';

const tables = ref([]);
const loading = ref(true);
const processingId = ref(null);
const now = ref(new Date()); 
let timer = null;
let syncTimer = null;

// 1. Lấy danh sách bàn từ Backend
const fetchTables = async () => {
  try {
    const res = await axiosClient.get('/admin/tables');
    tables.value = res.data;
  } catch (err) { 
    console.error("Lỗi lấy dữ liệu bàn:", err); 
  } finally { 
    loading.value = false; 
  }
};

/**
 * 2. CẬP NHẬT: Hàm tính thời gian hiển thị chính xác (Giờ:Phút:Giây)
 * Sử dụng .getTime() để lấy số miliseconds chuẩn, không bị ảnh hưởng bởi múi giờ (Timezone)
 */
const getDurationDisplay = (lastActivity) => {
  if (!lastActivity) return "00:00:00";

  // Tạo đối tượng Date từ chuỗi activity
  const startTime = new Date(lastActivity);
  
  // Kiểm tra nếu date không hợp lệ
  if (isNaN(startTime.getTime())) return "00:00:00";

  const startTimestamp = startTime.getTime();
  const currentTimestamp = now.value.getTime();
  
  // Tính độ lệch giây
  const diffInSeconds = Math.floor((currentTimestamp - startTimestamp) / 1000);

  // Nếu âm (do lệch vài giây đồng bộ), trả về 0
  if (diffInSeconds <= 0) return "00:00:00";

  const h = Math.floor(diffInSeconds / 3600);
  const m = Math.floor((diffInSeconds % 3600) / 60);
  const s = diffInSeconds % 60;

  return [h, m, s].map(v => v < 10 ? "0" + v : v).join(":");
};

// 3. Logic màu sắc (Xanh: Trống, Đỏ: < 30p, Vàng nhấp nháy: > 30p)
const getTableColorClass = (table) => {
  if (table.status !== 'occupied') {
    return 'bg-green-500/10 border-green-500/30 text-green-500';
  }
  
  const start = new Date(table.last_activity).getTime();
  const diffMinutes = Math.floor((now.value.getTime() - start) / 60000);
  
  if (diffMinutes >= 30) {
    return 'bg-yellow-500/10 border-yellow-500/50 text-yellow-600 animate-pulse ring-2 ring-yellow-500/20';
  }
  
  return 'bg-red-500/10 border-red-500/30 text-red-500';
};

// 4. Reset bàn (Khi khách thanh toán/rời đi)
// Tìm hàm handleReset trong Page 1 và cập nhật đường dẫn API
const handleReset = async (table) => {
  if (!confirm(`Xác nhận khách đã rời bàn ${table.table_number}?`)) return;
  
  processingId.value = table.id;
  try {
    // Đảm bảo đường dẫn này khớp với Route bạn đã đặt trong api.php (admin/tables/{id}/reset)
    await axiosClient.post(`/admin/tables/${table.id}/reset`);
    
    // Cập nhật UI ngay tại chỗ cho nhân viên
    table.status = 'empty';
    table.last_activity = null;
    
    alert(`Đã làm mới bàn ${table.table_number} `);
  } catch (err) { 
    console.error(err);
    alert("Không thể làm mới bàn, vui lòng thử lại!"); 
  } finally { 
    processingId.value = null; 
  }
};
// Page 1: <script setup>
const loadPageData = async () => {
    cartStore.setTable(tableId.value);
    
    try {
        // 1. Lấy thông tin bàn từ Server
        const tableRes = await axiosClient.get(`/tables/${tableId.value}`);
        
        // KIỂM TRA: Nếu bàn đang trống (vừa được reset)
        // thì xóa sạch giỏ hàng cũ còn lưu trong máy khách
        if (tableRes.data.status === 'empty') {
            console.log("Phát hiện bàn trống, đang dọn dẹp giỏ hàng...");
            cartStore.clearCart(); 
        }
        
        // 2. Kích hoạt/Cập nhật giờ nếu cần (đã có trong logic cũ của bạn)
        // ... (phần còn lại của loadPageData)al
        const [prodRes, catRes] = await Promise.all([
            axiosClient.get('/menu'),
            axiosClient.get('/categories')
        ]);
        products.value = prodRes.data;
        categories.value = catRes.data;
    } catch (error) {
        console.error("Lỗi khởi tạo dữ liệu bàn");
    }
};
// 5. Tạo link QR động dẫn tới menu bàn tương ứng
const getQrUrl = (id) => {
  const targetLink = `${window.location.origin}/menu/table/${id}`;
  return `https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=${encodeURIComponent(targetLink)}`;
};

onMounted(() => {
  fetchTables();
  
  // Cập nhật biến 'now' mỗi giây để đồng hồ chạy mượt mà
  timer = setInterval(() => { 
    now.value = new Date(); 
  }, 1000); 

  // Đồng bộ lại với Database mỗi 10 giây để cập nhật trạng thái nếu có khách mới vào
  syncTimer = setInterval(fetchTables, 10000); 
});

onUnmounted(() => { 
  if (timer) clearInterval(timer); 
  if (syncTimer) clearInterval(syncTimer); 
});

const stats = computed(() => ({
  empty: tables.value.filter(t => t.status !== 'occupied').length,
  occupied: tables.value.filter(t => t.status === 'occupied').length
}));
</script>

<template>
  <div class="p-6 min-h-screen bg-slate-50 text-slate-800 font-sans">
    <div class="max-w-7xl mx-auto">
      
      <div class="flex flex-col md:flex-row justify-between items-center mb-10 gap-6">
       
        <div class="flex gap-4 bg-white p-3 rounded-[2rem] border border-slate-200 shadow-sm">
          <div class="px-6 border-r border-slate-100 text-center">
            <p class="text-[10px] font-black text-emerald-600 uppercase tracking-widest mb-1">Bàn trống</p>
            <p class="text-2xl font-black text-slate-900">{{ stats.empty }}</p>
          </div>
          <div class="px-6 text-center">
            <p class="text-[10px] font-black text-rose-600 uppercase tracking-widest mb-1">đang sử dụng</p>
            <p class="text-2xl font-black text-slate-900">{{ stats.occupied }}</p>
          </div>
        </div>
      </div>

      <div v-if="loading" class="flex flex-col items-center py-32">
          <div class="w-12 h-12 border-4 border-slate-200 border-t-blue-500 rounded-full animate-spin mb-4"></div>
          <p class="text-xs font-black uppercase tracking-widest text-slate-400">Đang tải dữ liệu...</p>
      </div>

      <div v-else class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-6">
        <div v-for="table in tables" :key="table.id" 
          class="bg-white border p-6 rounded-[3rem] flex flex-col items-center transition-all relative shadow-sm hover:shadow-xl hover:scale-[1.02] duration-300"
          :class="getTableColorClass(table)">
          
          <span class="text-[10px] font-black opacity-40 mb-1 uppercase tracking-tighter">Mã vị trí #{{ table.id }}</span>
          <h3 class="text-3xl font-black italic mb-6 text-slate-900">{{ table.table_number }}</h3>
          
          <div class="bg-white p-3 rounded-[2.5rem] mb-6 shadow-md border border-slate-50">
            <img :src="getQrUrl(table.id)" :alt="table.table_number" class="w-24 h-24 opacity-90">
          </div>

          <div v-if="table.status === 'occupied'" class="mb-6 text-center">
             <p class="text-[9px] uppercase font-black opacity-60 tracking-[0.2em] mb-1">Thời gian ngồi</p>
             <p class="text-2xl font-black font-mono tracking-tighter text-slate-900">
                {{ getDurationDisplay(table.last_activity) }}
             </p>
          </div>
          <div v-else class="mb-6 py-2">
              <span class="text-[10px] font-black uppercase tracking-[0.3em] opacity-20">Sẵn sàng</span>
          </div>

          <div class="w-full">
              <button 
                v-if="table.status === 'occupied'"
                @click="handleReset(table)"
                :disabled="processingId === table.id"
                class="w-full bg-slate-900 hover:bg-black text-white py-4 rounded-2xl text-[10px] font-black uppercase transition-all flex items-center justify-center gap-2 active:scale-95 shadow-lg shadow-slate-200">
                <span v-if="processingId === table.id" class="w-3 h-3 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                {{ processingId === table.id ? 'Đang xử lý' : 'Làm mới bàn' }}
              </button>
          </div>
        </div>
      </div>

      <div v-if="tables.length === 0 && !loading" class="text-center py-40 border-2 border-dashed border-slate-200 rounded-[4rem] bg-white">
          <p class="text-slate-400 font-black uppercase italic tracking-widest">Chưa có bàn nào trong hệ thống</p>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Font mono giúp các con số đồng hồ không bị nhảy vị trí khi thay đổi */
.font-mono {
  font-family: 'JetBrains Mono', 'Courier New', Courier, monospace;
}

/* Tùy chỉnh Scrollbar cho mượt mà */
::-webkit-scrollbar {
  width: 6px;
}
::-webkit-scrollbar-track {
  background: #020617;
}
::-webkit-scrollbar-thumb {
  background: #1e293b;
  border-radius: 10px;
}
</style>