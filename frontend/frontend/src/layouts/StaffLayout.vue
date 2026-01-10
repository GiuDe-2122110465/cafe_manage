<script setup>
import { useRouter, useRoute } from 'vue-router';
import { computed } from 'vue';
import axiosClient from '../api/axios'; // Đảm bảo đường dẫn import đúng

const router = useRouter();
const route = useRoute();

const userName = computed(() => localStorage.getItem('USER_NAME') || 'Nhân viên');
const userRole = computed(() => localStorage.getItem('USER_ROLE'));

// Cấu trúc Menu linh hoạt
const menuList = [
  // Nhóm chức năng dành cho Cashier & Admin
  { name: 'Đơn hàng', path: '/staff/orders', icon: '🔔', roles: ['cashier', 'admin'] },
  { name: 'Sơ đồ bàn', path: '/staff/tables', icon: '🪑', roles: ['cashier', 'admin'] },
  { name: 'Lịch sử đơn hàng', path: '/staff/HistoryOrder', icon: '📜', roles: ['cashier', 'admin'] },
  
  // Nhóm chức năng dành cho tất cả nhân viên (Common)
  { name: 'Ca làm việc', path: '/staff/shifts', icon: '🕒', roles: ['cashier', 'admin', 'staff'] },
  { name: 'Đăng ký ca', path: '/staff/shiftsRegister', icon: '📝', roles: ['cashier', 'admin', 'staff'] },
  // { name: 'Đánh giá', path: '/staff/Review', icon: '⭐', roles: ['cashier', 'admin', 'staff'] },
  { name: 'Cá nhân', path: '/staff/UpdateProfile', icon: '👤', roles: ['cashier', 'admin', 'staff'] },
];

// Lọc menu dựa trên Role của người dùng
const filteredMenu = computed(() => {
  return menuList.filter(item => item.roles.includes(userRole.value));
});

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
        <span class="text-2xl">☕</span> STAFF HUB
      </div>
      
      <nav class="flex-1 p-4 space-y-2 mt-4 overflow-y-auto">
        <router-link 
          v-for="item in filteredMenu" 
          :key="item.path"
          :to="item.path" 
          class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 font-medium text-slate-400 hover:bg-slate-800 hover:text-white"
          active-class="bg-indigo-600 text-white shadow-lg shadow-indigo-900/30 font-bold"
        >
          <span class="text-lg">{{ item.icon }}</span> {{ item.name }}
        </router-link>
      </nav>

      <div class="p-4 border-t border-slate-800">
         <div class="flex items-center gap-3 px-2">
            <div class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></div>
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">
              {{ userRole === 'cashier' ? 'Thu ngân' : 'Nhân viên' }} Online
            </span>
         </div>
      </div>
    </aside>

    <div class="flex-1 ml-64 flex flex-col w-full">
      <header class="h-16 bg-white border-b shadow-sm flex items-center justify-between px-8 sticky top-0 z-10">
        <div class="flex items-center gap-6">
          <div class="text-right border-r pr-6 border-gray-200">
            <p class="text-[10px] text-gray-400 font-medium uppercase">
              {{ userRole === 'cashier' ? 'Quản lý thu ngân' : 'Nhân viên phục vụ' }}
            </p>
            <p class="text-sm font-black text-slate-800">{{ userName }}</p>
          </div>
          
          <button @click="handleLogout" 
            class="bg-slate-100 text-slate-600 px-4 py-2 rounded-xl text-xs font-bold hover:bg-red-50 hover:text-red-600 transition-colors">
            THOÁT
          </button>
        </div>
      </header>

      <main class="p-8">
        <router-view />
      </main>
    </div>
  </div>
</template>