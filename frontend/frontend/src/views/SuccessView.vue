<script setup>
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import axiosClient from '../api/axios';
import { useCartStore } from '../stores/cart';

const route = useRoute();
const router = useRouter();
const cartStore = useCartStore();
const status = ref('loading');
const countdown = ref(5); // Số giây đếm ngược

onMounted(async () => {
  const queryParams = route.query;
  const tableId = route.params.id; // Lấy ID bàn từ URL
  
  if (queryParams.vnp_ResponseCode || queryParams.resultCode) {
    try {
      // Gọi API xác nhận thanh toán với Laravel
      await axiosClient.get('/confirm-payment', { params: queryParams });
      status.value = 'success';
      cartStore.clearCart();

      // TỰ ĐỘNG CHUYỂN VỀ TRANG CLIENT (MENU BÀN) SAU 5 GIÂY
      const timer = setInterval(() => {
        countdown.value--;
        if (countdown.value <= 0) {
          clearInterval(timer);
          router.push(`/menu/table/${tableId}`);
        }
      }, 1000);

    } catch (error) {
      status.value = 'error';
    }
  } else {
    status.value = 'success';
    cartStore.clearCart();
  }
});
</script>

<template>
  <div class="flex flex-col items-center justify-center min-h-screen p-6 text-center bg-slate-50">
    <div v-if="status === 'loading'" class="flex flex-col items-center">
      <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-slate-900 mb-4"></div>
      <p class="font-bold text-slate-600">Đang kiểm tra giao dịch...</p>
    </div>
    
    <div v-if="status === 'success'" class="bg-white p-10 rounded-[3rem] shadow-xl max-w-sm w-full">
      <div class="text-6xl mb-6">✅</div>
      <h1 class="text-2xl font-black mb-2 uppercase tracking-tighter">Đặt món thành công!</h1>
      <p class="text-slate-500 mb-8">Cảm ơn bạn, món ăn đang được chuẩn bị và sẽ sớm được phục vụ.</p>
      
      <p class="text-sm text-slate-400 mb-4 italic">Tự động quay lại menu sau {{ countdown }} giây...</p>
      
      <button @click="router.push(`/menu/table/${route.params.id}`)" 
              class="w-full bg-slate-900 text-white px-8 py-4 rounded-2xl font-black uppercase text-xs tracking-widest shadow-lg active:scale-95 transition-all"> 
        Quay lại Menu ngay
      </button>
    </div>

    <div v-if="status === 'error'" class="bg-white p-10 rounded-[3rem] shadow-xl max-w-sm w-full">
      <div class="text-6xl mb-6">❌</div>
      <h1 class="text-2xl font-black mb-2 uppercase tracking-tighter text-red-600">Thanh toán lỗi</h1>
      <p class="text-slate-500 mb-8">Giao dịch không thành công hoặc đã bị hủy.</p>
      <button @click="router.push(`/menu/table/${route.params.id}/cart`)" 
              class="w-full bg-red-500 text-white px-8 py-4 rounded-2xl font-black uppercase text-xs tracking-widest"> 
        Thử lại
      </button>
    </div>
  </div>
</template>