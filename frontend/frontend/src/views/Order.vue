<script setup>
import { ref, onMounted, computed, onUnmounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import axiosClient from '../api/axios'; 

const router = useRouter();
const route = useRoute();
const tableId = route.params.id; 

const orders = ref([]);
const loading = ref(true);
const selectedOrder = ref(null);
const submitting = ref(false); 
let pollingTimer = null;

// --- 1. FETCH DỮ LIỆU ---
const fetchUserOrders = async () => {
  try {
    // Chỉ hiện loading lần đầu, các lần polling sau chạy ngầm
    if (orders.value.length === 0) loading.value = true;
    
    const res = await axiosClient.get('/my-orders', {
      params: { table_id: tableId }
    }); 
    
    const data = Array.isArray(res.data) ? res.data : [];

    // KIỂM TRA: Nếu bàn đang trống (status === 'empty'), 
    // nghĩa là nhân viên đã reset bàn, xóa list đơn hàng của khách cũ
    if (data.length > 0 && data[0].table?.status === 'empty') {
        orders.value = [];
    } else {
        orders.value = data;
    }
  } catch (err) {
    console.error("Lỗi tải đơn hàng:", err);
  } finally {
    loading.value = false;
  }
};

// --- 2. PHÂN LOẠI ĐƠN HÀNG (Đồng bộ với Page 2) ---

// Nhóm 1: Đang xử lý (Trạng thái pending hoặc processing)
const activeOrders = computed(() => {
  return orders.value.filter(order => ['pending', 'processing'].includes(order.status));
});

// Nhóm 2: Đã hoàn thành (Trạng thái completed)
const completedOrders = computed(() => {
  return orders.value.filter(order => order.status === 'completed');
});

// Nhóm 3: Đã hủy (Trạng thái cancelled)
const cancelledOrders = computed(() => {
  return orders.value.filter(order => order.status === 'cancelled');
});

// --- 3. ĐỊNH DẠNG & LOGIC ---
const formatPrice = (v) => new Intl.NumberFormat('vi-VN').format(v || 0);

const formatDate = (dateStr) => {
  if (!dateStr) return 'N/A';
  const d = new Date(dateStr);
  return d.toLocaleTimeString('vi-VN', {hour: '2-digit', minute:'2-digit'}) + ' - ' + d.toLocaleDateString('vi-VN');
};

const openDetail = (order) => { 
  if (order.status === 'completed' && !order.is_rated) {
    order.staff_rating = order.staff_rating || 5;
    order.items.forEach(item => {
      if (!item.rating) item.rating = 5;
      if (!item.comment) item.comment = '';
    });
  }
  selectedOrder.value = order; 
};

const submitFeedback = async () => {
  if (!selectedOrder.value || submitting.value) return;
  submitting.value = true;
  const payload = {
    order_id: selectedOrder.value.id,
    items_feedback: selectedOrder.value.items.map(item => ({
      product_id: item.product_id,
      rating: item.rating,
      comment: item.comment
    })),
    staff_feedback: {
      rating: selectedOrder.value.staff_rating,
      comment: selectedOrder.value.staff_comment || ''
    }
  };

  try {
    await axiosClient.post('/submit-rating', payload);
    selectedOrder.value.is_rated = true; 
    alert("🌟 Cảm ơn bạn! Đánh giá đã được ghi nhận.");
    selectedOrder.value = null;
    await fetchUserOrders(); 
  } catch (error) {
    alert(error.response?.data?.message || "Không thể gửi đánh giá.");
  } finally {
    submitting.value = false;
  }
};

onMounted(() => {
  fetchUserOrders();
  // Tự động cập nhật trạng thái đơn hàng mỗi 10 giây
  pollingTimer = setInterval(fetchUserOrders, 10000);
});

onUnmounted(() => {
  if (pollingTimer) clearInterval(pollingTimer);
});
</script>

<template>
  <div class="min-h-screen bg-[#F8F9FB] p-6 font-sans pb-24 relative">
    <div class="flex items-center justify-between mb-8 sticky top-0 bg-[#F8F9FB]/80 backdrop-blur-md z-10 py-2">
      <div class="flex items-center gap-4">
        <button @click="router.back()" class="w-10 h-10 bg-white rounded-xl shadow-sm flex items-center justify-center active:scale-90 transition-all">←</button>
        <h1 class="text-2xl font-black text-slate-800 uppercase italic">Lịch sử đơn</h1>
      </div>
      <button @click="fetchUserOrders" :class="{'animate-spin': loading}" class="p-2 text-slate-400">🔄</button>
    </div>

    <div v-if="loading && orders.length === 0" class="space-y-4">
      <div v-for="i in 3" :key="i" class="h-28 bg-white/50 border border-white animate-pulse rounded-[2rem]"></div>
    </div>

    <div v-else-if="orders.length === 0" class="flex flex-col items-center justify-center py-40 opacity-30">
        <span class="text-6xl mb-4">📜</span>
        <p class="font-black uppercase text-[10px] tracking-[0.3em]">Bàn chưa có đơn hàng nào</p>
    </div>

    <div v-else class="space-y-10">
      
      <section v-if="activeOrders.length > 0">
        <div class="flex items-center justify-between mb-4 px-2">
          <h2 class="text-[10px] font-black text-orange-500 uppercase tracking-widest">Đang thực hiện</h2>
          <span class="px-2 py-0.5 bg-orange-100 text-orange-600 rounded-md text-[8px] font-black animate-pulse uppercase">Live</span>
        </div>
        <div class="space-y-4">
          <div v-for="order in activeOrders" :key="order.id" 
               class="bg-slate-900 text-white rounded-[2.5rem] p-6 shadow-2xl relative overflow-hidden group">
            <div class="absolute -right-4 -top-4 w-24 h-24 bg-orange-500/20 rounded-full blur-2xl"></div>
            
            <div class="flex justify-between items-start relative z-10">
              <div>
                <div class="flex items-center gap-2 mb-1">
                  <span class="text-xs font-black text-orange-400">#{{ order.id }}</span>
                  <span class="w-1.5 h-1.5 bg-orange-500 rounded-full animate-ping"></span>
                </div>
                <h3 class="font-black text-lg uppercase italic tracking-tight">
                  {{ order.status === 'pending' ? 'Chờ xác nhận...' : 'Đang nấu món' }}
                </h3>
                <p class="text-[10px] text-slate-400 mt-2">
                  {{ order.items.length }} món • {{ formatDate(order.created_at) }}
                </p>
              </div>
              <div class="text-right">
                <p class="text-xl font-black text-orange-400 tracking-tighter">{{ formatPrice(order.total_amount) }}đ</p>
                <p class="text-[8px] uppercase font-bold text-slate-500">Thanh toán: {{ order.payment_method }}</p>
              </div>
            </div>

            <div class="mt-4 pt-4 border-t border-slate-800 flex flex-wrap gap-2">
              <span v-for="item in order.items" :key="item.id" class="text-[9px] bg-slate-800 px-3 py-1 rounded-full text-slate-300">
                {{ item.quantity }}x {{ item.product?.name || 'Món ăn' }}
              </span>
            </div>
          </div>
        </div>
      </section>

      <section v-if="completedOrders.length > 0">
        <h2 class="text-[10px] font-black text-emerald-600 uppercase tracking-widest mb-4 px-2">Đã hoàn thành</h2>
        <div class="space-y-3">
          <div v-for="order in completedOrders" :key="order.id" @click="openDetail(order)"
            class="bg-white rounded-[2rem] p-5 shadow-sm border border-gray-100 active:scale-95 transition-all flex justify-between items-center">
            
            <div class="flex items-center gap-4">
              <div class="w-12 h-12 rounded-2xl bg-emerald-50 flex items-center justify-center text-xl shadow-inner">
                ✅
              </div>
              <div>
                <p class="font-black text-slate-800 text-sm">Đơn hàng #{{ order.id }}</p>
                <p class="text-[9px] text-gray-400 font-bold uppercase">{{ formatDate(order.created_at) }}</p>
              </div>
            </div>

            <div class="text-right">
              <p class="font-black text-slate-900">{{ formatPrice(order.total_amount) }}đ</p>
              <div v-if="order.is_rated" class="text-[8px] text-emerald-500 font-black uppercase">Đã đánh giá ★</div>
              <div v-else class="text-[8px] text-orange-500 font-black uppercase animate-bounce mt-1">Gửi đánh giá 💬</div>
            </div>
          </div>
        </div>
      </section>

      <section v-if="cancelledOrders.length > 0" class="opacity-50">
        <h2 class="text-[10px] font-black text-red-500 uppercase tracking-widest mb-4 px-2">Đã hủy</h2>
        <div class="space-y-3">
          <div v-for="order in cancelledOrders" :key="order.id"
            class="bg-white/50 rounded-[2rem] p-4 border border-dashed border-red-200 flex justify-between items-center">
            <span class="text-xs font-bold text-slate-500 italic">#{{ order.id }} - Đơn đã bị hủy bỏ</span>
            <span class="text-xs font-black text-slate-400">{{ formatPrice(order.total_amount) }}đ</span>
          </div>
        </div>
      </section>

    </div>

    <transition name="fade">
      <div v-if="selectedOrder" class="fixed inset-0 z-[100] flex items-end justify-center">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="selectedOrder = null"></div>
        <div class="relative bg-white w-full max-w-lg rounded-t-[3rem] p-8 shadow-2xl animate-slide-up max-h-[90vh] overflow-y-auto">
          <div class="w-12 h-1.5 bg-slate-100 rounded-full mx-auto mb-6"></div>
          <h2 class="text-xl font-black mb-6 italic uppercase text-center">
            {{ selectedOrder.is_rated ? 'Chi tiết đơn hàng' : 'Đánh giá món ăn' }}
          </h2>

          <div class="space-y-6 mb-8">
            <div v-for="item in selectedOrder.items" :key="item.id" class="bg-gray-50 p-5 rounded-[2rem] border border-gray-100">
              <div class="flex justify-between items-start mb-3">
                <p class="font-bold text-slate-800 text-sm">{{ item.product?.name || item.product_name }}</p>
                <p class="font-black text-xs text-slate-500">x{{ item.quantity }}</p>
              </div>
              <div v-if="selectedOrder.status === 'completed' && !selectedOrder.is_rated" class="space-y-3">
                <div class="flex gap-2">
                  <button v-for="s in 5" :key="s" @click="item.rating = s" class="text-2xl transition-transform active:scale-150">
                    <span :class="s <= item.rating ? 'text-orange-500' : 'text-gray-300'">★</span>
                  </button>
                </div>
                <input v-model="item.comment" type="text" placeholder="Góp ý về món ăn này..." 
                       class="w-full bg-white border border-gray-100 rounded-xl px-4 py-3 text-xs outline-none focus:ring-2 ring-orange-100">
              </div>
            </div>
          </div>

          <div v-if="selectedOrder.status === 'completed' && !selectedOrder.is_rated" 
               class="bg-orange-50 p-6 rounded-[2rem] border border-orange-100 mb-8">
            <p class="text-center font-black text-[10px] uppercase text-orange-800 mb-4 tracking-widest">Chất lượng phục vụ</p>
            <div class="flex justify-center gap-3 mb-4">
              <button v-for="s in 5" :key="s" @click="selectedOrder.staff_rating = s" class="text-3xl">
                <span :class="s <= selectedOrder.staff_rating ? 'text-orange-500' : 'text-orange-200'">★</span>
              </button>
            </div>
            <textarea v-model="selectedOrder.staff_comment" placeholder="Bạn có hài lòng về nhân viên phục vụ?" 
                      class="w-full bg-white rounded-2xl p-4 text-xs h-24 resize-none border-none outline-none focus:ring-2 ring-orange-200"></textarea>
          </div>

          <div class="grid grid-cols-2 gap-4">
            <button @click="selectedOrder = null" class="py-4 bg-gray-100 text-gray-500 rounded-2xl font-black uppercase text-[10px]">Đóng</button>
            <button v-if="!selectedOrder.is_rated && selectedOrder.status === 'completed'" 
                    @click="submitFeedback" :disabled="submitting"
                    class="py-4 bg-slate-900 text-white rounded-2xl font-black uppercase text-[10px] disabled:opacity-50">
              {{ submitting ? 'Đang gửi...' : 'Gửi đánh giá' }}
            </button>
          </div>
        </div>
      </div>
    </transition>
  </div>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.3s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }

@keyframes slide-up {
  from { transform: translateY(100%); }
  to { transform: translateY(0); }
}
.animate-slide-up { animation: slide-up 0.4s cubic-bezier(0.16, 1, 0.3, 1); }
</style>