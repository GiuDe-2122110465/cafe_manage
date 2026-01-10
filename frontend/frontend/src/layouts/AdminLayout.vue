<script setup>
import { useRouter, useRoute } from 'vue-router';
import { computed, ref, onMounted } from 'vue';
import axiosClient from '../api/axios'; // Đảm bảo đường dẫn axios chính xác

const router = useRouter();
const route = useRoute();

// --- 1. LOGIC DROPDOWN ---
const isReportOpen = ref(false);

// Tự động xác định menu Báo cáo có đang active hay không dựa trên URL
const isReportActive = computed(() => route.path.startsWith('/admin/report'));

const toggleReportDropdown = () => {
  isReportOpen.value = !isReportOpen.value;
};

// Khi vào trang, nếu URL thuộc báo cáo thì tự động mở dropdown
onMounted(() => {
  if (isReportActive.value) {
    isReportOpen.value = true;
  }
});

// --- 2. LOGIC NGƯỜI DÙNG ---
const adminName = computed(() => localStorage.getItem('USER_NAME') || 'Quản trị viên');

const handleLogout = async () => {
  if (confirm('Xác nhận đăng xuất khỏi hệ thống Staff?')) {
    try {
      await axiosClient.post('/logout');
    } catch (err) {
      console.error("Lỗi server khi logout:", err);
    } finally {
      localStorage.removeItem('AUTH_TOKEN');
      localStorage.removeItem('USER_NAME');
      localStorage.removeItem('USER_ROLE');
      router.push('/login');
    }
  }
};
</script>

<template>
  <div class="flex min-h-screen bg-gray-100 font-sans">
    <aside class="w-64 bg-slate-900 text-white flex-shrink-0 flex flex-col fixed h-full z-20 shadow-2xl">
      <div class="p-6 text-xl font-black border-b border-slate-800 text-orange-500 tracking-tighter flex items-center gap-2">
        <span class="text-2xl">☕</span> CAFE GENIUS
      </div>
      
      <nav class="flex-1 p-4 space-y-2 mt-4 overflow-y-auto custom-scroll">
        
        
        <router-link to="/admin/products" 
          class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 font-medium text-slate-400 hover:bg-slate-800 hover:text-white"
          active-class="bg-orange-600 text-white shadow-lg shadow-orange-900/30 font-bold">
          <span class="text-lg">☕</span> Sản phẩm
        </router-link>
        
        <router-link to="/admin/orders" 
          class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 font-medium text-slate-400 hover:bg-slate-800 hover:text-white"
          active-class="bg-orange-600 text-white shadow-lg shadow-orange-900/30 font-bold">
          <span class="text-lg">📋</span> Lịch sử đơn hàng
        </router-link>

        <router-link to="/admin/category" 
          class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 font-medium text-slate-400 hover:bg-slate-800 hover:text-white"
          active-class="bg-orange-600 text-white shadow-lg shadow-orange-900/30 font-bold">
          <span class="text-lg">📁</span> Danh mục
        </router-link>

        <router-link to="/admin/table" 
          class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 font-medium text-slate-400 hover:bg-slate-800 hover:text-white"
          active-class="bg-orange-600 text-white shadow-lg shadow-orange-900/30 font-bold">
          <span class="text-lg">🪑</span> Bàn
        </router-link>

        <router-link to="/admin/staff" 
          class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 font-medium text-slate-400 hover:bg-slate-800 hover:text-white"
          active-class="bg-orange-600 text-white shadow-lg shadow-orange-900/30 font-bold">
          <span class="text-lg">👥</span> Nhân viên
        </router-link>

        <router-link to="/admin/shift" 
          class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 font-medium text-slate-400 hover:bg-slate-800 hover:text-white"
          active-class="bg-orange-600 text-white shadow-lg shadow-orange-900/30 font-bold">
          <span class="text-lg">⏳</span> Xếp ca
        </router-link>

        <div class="space-y-1">
          <button 
            @click="toggleReportDropdown"
            class="w-full flex items-center justify-between px-4 py-3 rounded-xl transition-all duration-200 font-medium group"
            :class="isReportActive ? 'bg-orange-600 text-white shadow-lg shadow-orange-900/30' : 'text-slate-400 hover:bg-slate-800 hover:text-white'"
          >
            <div class="flex items-center gap-3">
              <span class="text-lg">📈</span>
              <span>Báo cáo</span>
            </div>
            <span 
              class="text-[10px] transition-transform duration-300 opacity-60"
              :class="isReportOpen ? 'rotate-180' : ''"
            >
              ▼
            </span>
          </button>

          <transition name="expand">
            <div v-if="isReportOpen" class="pl-12 pr-2 space-y-1 overflow-hidden">
              <router-link 
                to="/admin/review/customer" 
                class="block py-2.5 px-4 rounded-lg text-[11px] font-black transition-all text-slate-500 hover:text-white hover:bg-slate-800 uppercase tracking-wider"
                active-class="!text-orange-500 bg-orange-500/10"
              >
                • Khách hàng
              </router-link>
              
              <!-- <router-link 
                to="/admin/review/staff" 
                class="block py-2.5 px-4 rounded-lg text-[11px] font-black transition-all text-slate-500 hover:text-white hover:bg-slate-800 uppercase tracking-wider"
                active-class="!text-orange-500 bg-orange-500/10"
              >
                • Nội bộ
              </router-link> -->
            </div>
          </transition>
        </div>
      </nav>

      <div class="p-4 border-t border-slate-800 text-[10px] text-slate-500 uppercase tracking-widest text-center italic">
        CAFE GENIUS v1.0
      </div>
    </aside>

    <div class="flex-1 ml-64 flex flex-col w-full">
      <header class="h-16 bg-white border-b shadow-sm flex items-center justify-between px-8 sticky top-0 z-10">
        <h2 class="font-bold text-slate-700 uppercase tracking-wide text-xs">Hệ thống quản trị</h2>
        
        <div class="flex items-center gap-6">
          <div class="text-right border-r pr-6 border-gray-200">
            <p class="text-[10px] text-gray-400 font-medium uppercase">Xin chào,</p>
            <p class="text-sm font-black text-slate-800">{{ adminName }}</p>
          </div>
          
          <button @click="handleLogout" 
            class="group flex items-center gap-2 bg-red-50 text-red-600 px-4 py-2 rounded-xl text-xs font-bold border border-red-100 hover:bg-red-600 hover:text-white transition-all duration-300">
            <span>ĐĂNG XUẤT</span>
          </button>
        </div>
      </header>

      <main class="p-8">
        <router-view />
      </main>
    </div>
  </div>
</template>

<style scoped>
/* Hiệu ứng trượt menu con (Accordion) */
.expand-enter-active,
.expand-leave-active {
  transition: all 0.3s ease-in-out;
  max-height: 120px; /* Đủ cho 2 item con */
}

.expand-enter-from,
.expand-leave-to {
  max-height: 0;
  opacity: 0;
  transform: translateY(-5px);
}

/* Tùy chỉnh thanh cuộn cho Sidebar nếu menu quá dài */
.custom-scroll::-webkit-scrollbar {
  width: 4px;
}
.custom-scroll::-webkit-scrollbar-track {
  background: transparent;
}
.custom-scroll::-webkit-scrollbar-thumb {
  background: #1e293b;
  border-radius: 10px;
}
</style>