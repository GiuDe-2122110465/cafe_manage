<script setup>
import { ref, onMounted, computed } from 'vue';
import axios from 'axios';

// --- CẤU HÌNH API ---
const api = axios.create({
  baseURL: '/api',
  headers: {
    // Đảm bảo bạn đã lưu token vào localStorage khi đăng nhập
    Authorization: `Bearer ${localStorage.getItem('access_token')}`
  }
});

// --- STATE QUẢN LÝ ---
const staffList = ref([]);
const loading = ref(true);
const selectedStaffId = ref(null);
const rating = ref(0);
const comment = ref('');
const hoverRating = ref(0);
const isSubmitting = ref(false);
const showSuccess = ref(false);
const errorMessage = ref('');

// --- LẤY DANH SÁCH NHÂN VIÊN TỪ BACKEND ---
const fetchStaff = async () => {
  try {
    loading.value = true;
    // Gọi đến Route: Route::get('/staff-list', [RatingController::class, 'getStaffList']);
    const response = await api.get('/admin/staff-list');
    staffList.value = response.data;
  } catch (error) {
    console.error("Lỗi tải danh sách:", error);
    errorMessage.value = "Không thể tải danh sách đồng nghiệp. Vui lòng thử lại!";
  } finally {
    loading.value = false;
  }
};

// --- LOGIC CHỌN NHÂN VIÊN ---
const selectStaff = (id) => {
  selectedStaffId.value = id;
  rating.value = 0;
  comment.value = '';
  errorMessage.value = '';
};

// --- GỬI ĐÁNH GIÁ LÊN SERVER ---
const submitEvaluation = async () => {
  if (!selectedStaffId.value || rating.value === 0) {
    errorMessage.value = "Vui lòng chọn nhân viên và số sao đánh giá!";
    return;
  }

  isSubmitting.value = true;
  errorMessage.value = '';

  try {
    // Gọi đến Route: Route::post('/peer-ratings', [RatingController::class, 'storePeerRating']);
    const response = await api.post('/admin/peer-ratings', {
      to_user_id: selectedStaffId.value,
      rating: rating.value,
      comment: comment.value
    });

    if (response.data.status === 'success') {
      showSuccess.value = true;
      // Reset form sau 2 giây để người dùng quay lại danh sách
      setTimeout(() => {
        showSuccess.value = false;
        selectedStaffId.value = null;
        rating.value = 0;
        comment.value = '';
      }, 2500);
    }
  } catch (error) {
    errorMessage.value = error.response?.data?.message || "Có lỗi xảy ra khi gửi đánh giá!";
  } finally {
    isSubmitting.value = false;
  }
};

const selectedStaffInfo = computed(() => 
  staffList.value.find(s => s.id === selectedStaffId.value)
);

onMounted(fetchStaff);
</script>

<template>
  <div class="min-h-screen bg-slate-50 p-4 md:p-8 font-sans text-slate-900">
    <div class="max-w-5xl mx-auto">
      
      <div class="mb-10 text-center md:text-left flex justify-between items-end">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tighter">Đánh giá đồng nghiệp</h1>
          <p class="text-slate-500 font-medium mt-2">Góp ý chân thành giúp đội ngũ cùng phát triển 🚀</p>
        </div>
        <button @click="fetchStaff" class="text-slate-400 hover:text-blue-500 transition-colors">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
          </svg>
        </button>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <div class="lg:col-span-1 space-y-4">
          <h3 class="text-xs font-black text-slate-400 uppercase tracking-[0.2em] ml-2">Chọn đồng nghiệp</h3>
          
          <div v-if="loading" class="space-y-3">
            <div v-for="i in 4" :key="i" class="h-20 bg-slate-200 animate-pulse rounded-[2rem]"></div>
          </div>

          <div v-else class="space-y-3 max-h-[600px] overflow-y-auto pr-2 custom-scrollbar">
            <div 
              v-for="staff in staffList" :key="staff.id"
              @click="selectStaff(staff.id)"
              :class="[
                'p-4 rounded-[2rem] cursor-pointer transition-all border-2 flex items-center gap-4',
                selectedStaffId === staff.id 
                  ? 'bg-white border-blue-500 shadow-xl scale-105' 
                  : 'bg-white/50 border-transparent hover:border-slate-200'
              ]"
            >
              <img :src="staff.avatar" class="w-12 h-12 rounded-2xl object-cover shadow-sm" />
              <div>
                <h4 class="font-bold text-sm text-slate-800">{{ staff.name }}</h4>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ staff.role }}</p>
              </div>
              <div v-if="selectedStaffId === staff.id" class="ml-auto text-blue-500 animate-bounce-x">
                <span class="text-xl">➔</span>
              </div>
            </div>

            <div v-if="staffList.length === 0" class="text-center py-10 text-slate-400 italic">
              Không tìm thấy đồng nghiệp nào.
            </div>
          </div>
        </div>

        <div class="lg:col-span-2">
          <div v-if="selectedStaffId" class="bg-white rounded-[3rem] p-8 shadow-sm border border-slate-100 relative overflow-hidden min-h-[500px]">
            
            <transition name="fade">
              <div v-if="showSuccess" class="absolute inset-0 bg-white/95 backdrop-blur-md z-10 flex flex-col items-center justify-center text-center p-6">
                <div class="w-24 h-24 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center text-5xl mb-6 shadow-inner animate-bounce">✔</div>
                <h2 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Thành công!</h2>
                <p class="text-slate-500 mt-2 font-medium">Đánh giá của bạn về <b>{{ selectedStaffInfo?.name }}</b> đã được gửi tới hệ thống.</p>
              </div>
            </transition>

            <div class="flex items-center gap-6 mb-8 p-4 bg-slate-50 rounded-[2.5rem]">
              <img :src="selectedStaffInfo?.avatar" class="w-20 h-20 rounded-[2rem] shadow-lg ring-4 ring-white" />
              <div>
                <span class="px-3 py-1 bg-blue-100 text-blue-600 rounded-full text-[10px] font-black uppercase tracking-widest">Đang thực hiện</span>
                <h2 class="text-2xl font-black text-slate-800 mt-1">{{ selectedStaffInfo?.name }}</h2>
                <p class="text-slate-400 text-xs font-bold uppercase tracking-widest">{{ selectedStaffInfo?.role }}</p>
              </div>
            </div>

            <div v-if="errorMessage" class="mb-6 p-4 bg-red-50 text-red-600 rounded-2xl text-sm font-bold border border-red-100">
              ⚠ {{ errorMessage }}
            </div>

            <div class="mb-8">
              <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-4">Mức độ hài lòng công việc</label>
              <div class="flex gap-3">
                <button 
                  v-for="star in 5" :key="star"
                  @click="rating = star"
                  @mouseenter="hoverRating = star"
                  @mouseleave="hoverRating = 0"
                  class="text-5xl transition-all duration-200 transform hover:scale-125 focus:outline-none"
                  :class="(hoverRating || rating) >= star ? 'text-amber-400' : 'text-slate-100'"
                >
                  ★
                </button>
              </div>
              <p class="mt-3 text-xs font-black uppercase tracking-tighter" :class="rating > 0 ? 'text-amber-600' : 'text-slate-300'">
                {{ rating === 5 ? '🌟 Xuất sắc, vượt mong đợi!' : 
                   rating === 4 ? '👍 Rất tốt, phối hợp ăn ý' : 
                   rating === 3 ? '👌 Hoàn thành công việc' :
                   rating === 2 ? '⚠️ Cần nỗ lực thêm' :
                   rating === 1 ? '❌ Hiệu quả chưa tốt' : 'Chọn mức độ đánh giá' }}
              </p>
            </div>

            <div class="mb-8">
              <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-4">Nhận xét chi tiết (Góp ý xây dựng)</label>
              <textarea 
                v-model="comment"
                placeholder="Nêu rõ ưu điểm hoặc điểm cần cải thiện của đồng nghiệp..."
                class="w-full p-6 bg-slate-50 border-2 border-transparent focus:border-blue-500 focus:bg-white rounded-[2rem] outline-none text-sm font-medium min-h-[150px] transition-all"
              ></textarea>
            </div>

            <button 
              @click="submitEvaluation"
              :disabled="isSubmitting || rating === 0"
              class="w-full py-5 bg-slate-900 text-white rounded-[2rem] font-black uppercase text-xs tracking-[0.2em] shadow-xl hover:bg-blue-600 active:scale-[0.98] disabled:bg-slate-200 disabled:text-slate-400 transition-all flex items-center justify-center gap-3"
            >
              <span v-if="isSubmitting" class="w-5 h-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
              {{ isSubmitting ? 'ĐANG XỬ LÝ...' : 'XÁC NHẬN GỬI ĐÁNH GIÁ 🚀' }}
            </button>
          </div>

          <div v-else class="h-full min-h-[500px] border-4 border-dashed border-slate-200 rounded-[3rem] flex flex-col items-center justify-center text-center p-10">
            <div class="w-32 h-32 bg-slate-100 rounded-full flex items-center justify-center text-6xl mb-6 opacity-50 grayscale animate-pulse">👥</div>
            <h3 class="text-xl font-black text-slate-300 uppercase tracking-widest">Chưa chọn nhân sự</h3>
            <p class="text-slate-400 text-sm mt-2 max-w-xs font-medium">Hãy chọn một người đồng nghiệp từ danh sách bên trái để bắt đầu quá trình phản hồi nội bộ.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: all 0.4s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; transform: scale(1.05); }

.custom-scrollbar::-webkit-scrollbar { width: 5px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }

@keyframes bounce-x {
  0%, 100% { transform: translateX(0); }
  50% { transform: translateX(5px); }
}
.animate-bounce-x { animation: bounce-x 1s infinite; }

textarea::placeholder {
  color: #cbd5e1;
  font-weight: 700;
  text-transform: uppercase;
  font-size: 10px;
  letter-spacing: 0.1em;
}
</style>