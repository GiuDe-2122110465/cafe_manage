<script setup>
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';

// --- 0. KHỞI TẠO AXIOS TẬP TRUNG ---
const api = axios.create({
  baseURL: 'http://127.0.0.1:8000',
  headers: {
    'Accept': 'application/json',
    'Content-Type': 'application/json'
  }
});

// Tự động đính kèm token vào mọi request
api.interceptors.request.use(config => {
  const token = localStorage.getItem('AUTH_TOKEN');
  if (token) config.headers.Authorization = `Bearer ${token}`;
  return config;
});

// --- 1. QUẢN LÝ DỮ LIỆU ---
const reviews = ref([]);
const shifts = ref([]); 
const loading = ref(true);
const error = ref(null);

const activeTab = ref('all'); // 'all' (Mới nhất - Tổng hợp) hoặc 'product' (Xếp hạng món)
const selectedShiftInfo = ref(null);
const searchQuery = ref('');
const sortOrder = ref('desc');

// --- 2. GỌI API ---
const fetchData = async () => {
  try {
    loading.value = true;
    error.value = null;

    // Lấy song song dữ liệu Ratings và Lịch làm việc đã chốt
    const [resRatings, resShifts] = await Promise.all([
      api.get('/api/admin/ratings'),
      api.get('/api/admin/get-finalized-schedule')
    ]);

    reviews.value = Array.isArray(resRatings.data) ? resRatings.data : [];
    shifts.value = Array.isArray(resShifts.data) ? resShifts.data : [];
    
  } catch (err) {
    console.error("API Error:", err);
    if (err.response?.status === 401) {
      error.value = "Phiên đăng nhập hết hạn. Vui lòng đăng nhập lại.";
    } else {
      error.value = "Lỗi kết nối server: " + (err.response?.data?.message || err.message);
    }
  } finally {
    loading.value = false;
  }
};

const deleteReview = async (id) => {
  if (!confirm('Bạn có chắc chắn muốn xóa đánh giá này?')) return;
  try {
    await api.delete(`/api/admin/ratings/${id}`);
    reviews.value = reviews.value.filter(r => r.id !== id);
  } catch (err) {
    alert("Lỗi xóa: " + (err.response?.data?.message || "Không thể thực hiện."));
  }
};

onMounted(fetchData);

// --- 3. LOGIC XỬ LÝ DỮ LIỆU ---

// Tab Mới nhất: Gộp chung món ăn và phục vụ, sắp xếp theo thời gian
const timelineReviews = computed(() => {
  if (!reviews.value.length) return [];
  
  let filtered = [...reviews.value];
  
  if (searchQuery.value) {
    const s = searchQuery.value.toLowerCase();
    filtered = filtered.filter(r => 
      String(r.target || '').toLowerCase().includes(s) || 
      String(r.comment || '').toLowerCase().includes(s) || 
      String(r.table_name || '').toLowerCase().includes(s) ||
      String(r.customer_name || '').toLowerCase().includes(s)
    );
  }
  
  // Sắp xếp theo ngày tạo mới nhất lên đầu
  return filtered.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
});

// Tab Xếp hạng: Chỉ tính toán cho các đánh giá loại 'product'
const topProducts = computed(() => {
  const productFeedbacks = reviews.value.filter(r => r.type === 'product');
  const stats = {};

  productFeedbacks.forEach(r => {
    const name = r.target;
    if (!name) return;
    if (!stats[name]) {
      stats[name] = { name: name, totalStars: 0, count: 0 };
    }
    stats[name].totalStars += Number(r.rating || 0);
    stats[name].count += 1;
  });

  let result = Object.values(stats).map(p => {
    const avg = p.totalStars / p.count;
    return {
      ...p,
      avgRating: parseFloat(avg.toFixed(1)),
      percentage: Math.min(Math.round((avg / 5) * 100), 100)
    };
  });

  result.sort((a, b) => {
    const diff = b.avgRating - a.avgRating || b.count - a.count;
    return sortOrder.value === 'desc' ? diff : -diff;
  });

  return result;
});

// --- 4. TRUY XUẤT NHÂN SỰ TRỰC CA ---
const handleShowShiftStaff = (created_at) => {
  if (!shifts.value.length) {
    alert("Dữ liệu lịch làm việc chưa được chốt.");
    return;
  }
  
  // Lấy giờ từ chuỗi created_at
  const timePart = created_at.split(' ')[1]; 
  const hour = parseInt(timePart.split(':')[0]);

  let foundShift = shifts.value.find(s => {
    const startHour = parseInt(s.start_time); 
    const endHour = parseInt(s.end_time);
    if (startHour > endHour) return hour >= startHour || hour < endHour; // Ca qua đêm
    return hour >= startHour && hour < endHour;
  });

  if (!foundShift) {
    alert(`Không tìm thấy ca làm việc cho khung giờ: ${hour}h`);
    return;
  }
  selectedShiftInfo.value = foundShift;
};

// Helpers UI
const getRatingColor = (n) => n >= 4 ? 'text-emerald-500' : (n === 3 ? 'text-orange-400' : 'text-red-500');
const getRankStyle = (index) => {
  if (sortOrder.value === 'asc') return 'bg-slate-100 text-slate-400';
  if (index === 0) return 'bg-orange-500 text-white shadow-lg';
  if (index === 1) return 'bg-slate-400 text-white';
  if (index === 2) return 'bg-amber-700 text-white';
  return 'bg-slate-100 text-slate-400';
};
</script>

<template>
  <div class="space-y-6 max-w-6xl mx-auto p-4 min-h-screen bg-slate-50/50">
    
    <div class="flex bg-white p-1.5 rounded-[2rem] shadow-sm border border-slate-100 max-w-md mx-auto">
      <button @click="activeTab = 'all'" :class="activeTab === 'all' ? 'bg-slate-900 text-white shadow-lg' : 'text-slate-400'" class="flex-1 py-3 rounded-[1.5rem] text-[11px] font-black uppercase italic transition-all">🕒 Mới nhất</button>
      <button @click="activeTab = 'product'" :class="activeTab === 'product' ? 'bg-orange-500 text-white shadow-lg' : 'text-slate-400'" class="flex-1 py-3 rounded-[1.5rem] text-[11px] font-black uppercase italic transition-all">🏆 Xếp hạng món</button>
    </div>

    <div class="flex flex-col md:flex-row gap-4 max-w-4xl mx-auto w-full">
      <div class="relative flex-1 group">
        <span class="absolute left-5 top-1/2 -translate-y-1/2 text-slate-400">🔍</span>
        <input v-model="searchQuery" type="text" placeholder="Tìm tên món, bàn, khách hàng..." class="w-full bg-white border border-slate-100 rounded-2xl py-4 pl-12 pr-4 text-sm font-bold focus:ring-2 focus:ring-orange-500/20 shadow-sm transition-all">
      </div>
      <div v-if="activeTab === 'product'" class="flex bg-white rounded-2xl p-1 shadow-sm border border-slate-100">
        <button @click="sortOrder = 'desc'" :class="sortOrder === 'desc' ? 'bg-slate-900 text-white' : 'text-slate-400'" class="px-5 py-3 rounded-xl text-[10px] font-black uppercase">Cao → Thấp</button>
        <button @click="sortOrder = 'asc'" :class="sortOrder === 'asc' ? 'bg-slate-900 text-white' : 'text-slate-400'" class="px-5 py-3 rounded-xl text-[10px] font-black uppercase">Thấp → Cao</button>
      </div>
    </div>

    <div v-if="loading" class="text-center py-20">
      <div class="w-12 h-12 border-4 border-t-orange-500 rounded-full animate-spin mx-auto mb-4"></div>
      <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest italic">Đang tải dữ liệu...</p>
    </div>

    <div v-else-if="error" class="text-center py-10 bg-red-50 rounded-3xl border border-red-100">
      <p class="text-red-500 font-bold italic">{{ error }}</p>
      <button @click="fetchData" class="mt-4 px-6 py-2 bg-red-500 text-white rounded-full text-xs font-black uppercase">Thử lại</button>
    </div>

    <template v-else>
      <div v-if="activeTab === 'all'" class="grid grid-cols-1 gap-6">
        <div v-if="timelineReviews.length === 0" class="text-center py-20 bg-white rounded-[2.5rem] border border-dashed border-slate-200">
          <p class="text-slate-400 font-black uppercase italic tracking-widest">Không tìm thấy đánh giá nào</p>
        </div>

        <div v-for="review in timelineReviews" :key="review.id" class="bg-white rounded-[2.5rem] border border-slate-100 overflow-hidden shadow-sm hover:border-orange-200 transition-all group relative">
          <button @click="deleteReview(review.id)" class="absolute top-6 right-6 z-10 p-2 text-slate-200 hover:text-red-500 transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
          </button>

          <div class="flex flex-col md:flex-row">
            <div @click="handleShowShiftStaff(review.created_at)" class="w-full md:w-60 bg-slate-50 p-8 border-r border-slate-100 flex flex-col justify-center items-center text-center cursor-pointer hover:bg-orange-50 transition-colors">
              <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">Vị trí bàn</span>
              <h3 class="text-3xl font-black text-slate-900 uppercase italic leading-none mb-4">{{ review.table_name || 'N/A' }}</h3>
              <div class="px-4 py-2 bg-slate-900 rounded-2xl text-white shadow-lg">
                <p class="text-[9px] font-black">{{ review.created_at }}</p>
              </div>
              <p class="text-[8px] font-bold text-orange-500 uppercase mt-4 tracking-tighter italic">🔍 Xem nhân sự trực bàn</p>
            </div>

            <div class="flex-1 p-6 md:p-8">
              <div class="flex flex-col md:flex-row justify-between items-start gap-4 mb-6">
                <div>
                  <div class="flex items-center gap-2 mb-3">
                    <span :class="review.type === 'product' ? 'bg-blue-600' : 'bg-purple-600'" 
                          class="text-[9px] font-black text-white px-2.5 py-1 rounded-lg uppercase tracking-widest shadow-sm">
                      {{ review.type === 'product' ? 'Đánh giá món' : 'Đánh giá phục vụ' }}
                    </span>
                    <span class="text-slate-300 text-xs">|</span>
                    <p class="text-[10px] font-black text-slate-500 uppercase">Khách: {{ review.customer_name || 'Khách vãng lai' }}</p>
                  </div>
                  <h4 class="text-2xl font-black text-slate-800 uppercase italic leading-tight">{{ review.target }}</h4>
                </div>

                <div class="flex flex-col items-end bg-slate-50 p-3 px-5 rounded-2xl border border-slate-100 min-w-[140px]">
                  <div class="flex gap-0.5">
                    <span v-for="s in 5" :key="s" :class="s <= review.rating ? getRatingColor(review.rating) : 'text-slate-200'" class="text-2xl">★</span>
                  </div>
                  <p class="text-[10px] font-black uppercase mt-1" :class="getRatingColor(review.rating)">{{ review.rating }}/5 Điểm</p>
                </div>
              </div>

              <div class="bg-slate-50 p-6 rounded-[1.8rem] italic text-sm text-slate-700 leading-relaxed border border-slate-100 relative">
                "{{ review.comment || 'Khách hàng không để lại bình luận.' }}"
                <div class="absolute -top-3 -left-2 w-8 h-8 bg-white rounded-full flex items-center justify-center text-slate-200 text-2xl border border-slate-100 shadow-sm">“</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div v-else class="space-y-4">
        <div v-for="(product, index) in topProducts" :key="product.name" class="bg-white p-5 md:px-10 md:py-7 rounded-[2.5rem] border border-slate-100 shadow-sm flex flex-col md:flex-row md:items-center gap-6 hover:border-orange-200 transition-all group">
          <div class="w-12 h-12 rounded-2xl flex items-center justify-center font-black italic shadow-sm flex-shrink-0 text-lg" :class="getRankStyle(index)">
            {{ index + 1 }}
          </div>
          <div class="flex-1 min-w-0">
            <h3 class="text-xl font-black text-slate-800 uppercase italic truncate">{{ product.name }}</h3>
          </div>
          <div class="w-full md:w-48">
            <div class="h-2.5 bg-slate-100 rounded-full overflow-hidden border border-slate-200 shadow-inner">
              <div class="h-full bg-orange-500 transition-all duration-1000" :style="{ width: product.percentage + '%' }"></div>
            </div>
            <p class="text-[9px] font-black text-slate-400 mt-2 uppercase tracking-widest text-right">{{ product.percentage }}% Hài lòng</p>
          </div>
          <div class="w-32 text-center">
            <p class="text-2xl font-black text-slate-800">{{ product.avgRating }}<span class="text-orange-400 ml-0.5 text-base">★</span></p>
          </div>
          <div class="w-32 md:text-right">
            <p class="text-2xl font-black text-slate-800">{{ product.count }}</p>
            <span class="text-[9px] font-black text-slate-400 uppercase">Lượt đánh giá</span>
          </div>
        </div>
      </div>
    </template>

    <Transition name="fb-pop">
      <div v-if="selectedShiftInfo" class="fixed inset-0 z-[100] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/90 backdrop-blur-md" @click="selectedShiftInfo = null"></div>
        <div class="bg-white w-full max-w-md rounded-[3rem] overflow-hidden shadow-2xl relative z-10">
          <div class="bg-slate-900 p-8 text-white">
            <div class="flex justify-between items-center mb-6">
               <span class="bg-orange-500 text-[10px] font-black px-3 py-1 rounded-full uppercase tracking-widest shadow-lg">Ca: {{ selectedShiftInfo.name }}</span>
               <button @click="selectedShiftInfo = null" class="w-8 h-8 rounded-full bg-white/10 flex items-center justify-center hover:bg-white/20">×</button>
            </div>
            <h3 class="text-3xl font-black italic uppercase">Nhân sự thực hiện</h3>
            <p class="text-slate-400 text-[10px] font-bold mt-2 uppercase tracking-widest flex items-center gap-2">
              <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
              Khung giờ: {{ selectedShiftInfo.start_time }} - {{ selectedShiftInfo.end_time }}
            </p>
          </div>
          <div class="p-8 max-h-[50vh] overflow-y-auto space-y-4">
            <div v-if="!selectedShiftInfo.staffs?.length" class="text-center py-10">
              <p class="text-slate-400 text-[11px] font-black uppercase italic">Dữ liệu nhân sự trống</p>
            </div>
            <div v-for="staff in selectedShiftInfo.staffs" :key="staff.id" class="flex items-center gap-4 p-4 rounded-2xl bg-slate-50 border border-slate-100">
              <img :src="'https://api.dicebear.com/7.x/initials/svg?seed=' + staff.name" class="w-14 h-14 rounded-xl bg-white shadow-sm border-2 border-white object-cover">
              <div>
                <h4 class="font-black text-slate-800 uppercase italic text-sm">{{ staff.name }}</h4>
                <p class="text-[9px] font-black text-orange-500 uppercase tracking-widest mt-0.5">{{ staff.role || 'Nhân viên' }}</p>
              </div>
            </div>
          </div>
          <div class="p-8 pt-0">
            <button @click="selectedShiftInfo = null" class="w-full bg-slate-100 text-slate-800 py-4 rounded-2xl font-black uppercase text-[10px] hover:bg-slate-900 hover:text-white transition-all">Quay lại</button>
          </div>
        </div>
      </div>
    </Transition>

  </div>
</template>

<style scoped>
.fb-pop-enter-active, .fb-pop-leave-active { transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
.fb-pop-enter-from, .fb-pop-leave-to { opacity: 0; transform: scale(0.9) translateY(20px); }
</style>