<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useCartStore } from '../stores/cart';
import axiosClient from '../api/axios';

const route = useRoute();
const router = useRouter();
const cartStore = useCartStore();
const tableId = route.params.id;

const isSubmitting = ref(false); 
const paymentMethod = ref('cod'); // Mặc định là COD
const formatPrice = (value) => {
  if (!value) return "0";
  return new Intl.NumberFormat('vi-VN').format(value);
};
const handleCheckout = async () => {
  if (cartStore.items.length === 0) return;

  isSubmitting.value = true;
  try {
    const orderData = {
      table_id: parseInt(tableId),
      payment_method: paymentMethod.value,
      items: cartStore.items.map(item => ({
        product_id: item.id,
        quantity: item.quantity
      })),
      note: `Đặt món từ khách hàng tại bàn ${tableId}`
    };

    const response = await axiosClient.post('/checkout', orderData);
    
    // 1. Trường hợp MoMo có link thanh toán
    if (response.data.paymentUrl) {
        window.location.href = response.data.paymentUrl;
        return;
    }

    // 2. Trường hợp MoMo lỗi (Fallback) nhưng đơn đã được tạo
    if (response.data.is_fallback) {
        alert(response.data.message); // Thông báo chuyển sang thanh toán tại quầy
    }

    // 3. Xử lý chung cho COD hoặc đơn hàng thành công tại server
    cartStore.clearCart();
    router.push(`/menu/table/${tableId}/success`); 
    
  } catch (error) {
    console.error("Lỗi đặt hàng:", error.response?.data);
    
    // Hiển thị thông báo lỗi chi tiết từ Backend nếu có
    const errorMessage = error.response?.data?.message || 'Có lỗi xảy ra. Vui lòng thử lại.';
    alert(errorMessage);
  } finally {
    isSubmitting.value = false;
  }
};
</script>

<template>
  <div class="p-4 bg-gray-50 min-h-screen pb-10">
    <div class="flex items-center justify-between mb-6 bg-white p-4 -mx-4 shadow-sm border-b sticky top-0 z-20">
      <div class="flex items-center">
        <button @click="router.back()" class="p-2 -ml-2 text-gray-600 active:scale-90 transition-transform">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
          </svg>
        </button>
        <h1 class="text-lg font-black ml-2 text-gray-800 uppercase italic">Giỏ hàng</h1>
      </div>
      <span class="bg-orange-500 text-white px-3 py-1 rounded-full text-[10px] font-bold shadow-sm">BÀN {{ tableId }}</span>
    </div>

    <div v-if="cartStore.items.length > 0">
      <div class="space-y-3 mb-6">
        <div v-for="item in cartStore.items" :key="item.id" 
             class="bg-white p-3 rounded-2xl shadow-sm flex items-center border border-gray-100">
          <img :src="`http://127.0.0.1:8000/storage/${item.image}`" class="w-16 h-16 object-cover rounded-xl bg-gray-100">
          <div class="ml-4 flex-1">
            <h3 class="font-bold text-gray-800 text-sm leading-tight mb-1">{{ item.name }}</h3>
            <p class="text-orange-600 font-bold text-xs mb-2">{{ formatPrice(item.price) }}đ</p>
            <div class="flex items-center justify-between">
               <div class="flex items-center gap-2 bg-gray-50 rounded-lg p-1 border">
                  <button @click="cartStore.decreaseQty(item.id)" class="px-2 text-orange-600 font-bold active:bg-gray-200 rounded-md">-</button>
                  <span class="text-xs font-bold w-4 text-center">{{ item.quantity }}</span>
                  <button @click="cartStore.increaseQty(item.id)" class="px-2 text-orange-600 font-bold active:bg-gray-200 rounded-md">+</button>
               </div>
               <span class="text-[10px] text-gray-400 italic">Tổng: {{ (item.price * item.quantity).toLocaleString() }}đ</span>
            </div>
          </div>
        </div>
      </div>

      <div class="mb-6">
        <h3 class="text-[11px] font-black text-gray-400 uppercase tracking-[0.2em] mb-3 ml-1">Phương thức thanh toán</h3>
        <div class="grid grid-cols-3 gap-3">
          <label @click="paymentMethod = 'cod'" 
            :class="['flex flex-col items-center p-4 rounded-2xl border-2 transition-all cursor-pointer bg-white relative', 
                      paymentMethod === 'cod' ? 'border-orange-500 shadow-md ring-1 ring-orange-200' : 'border-gray-100 opacity-60']"
          >
            <span class="text-2xl mb-1">💵</span>
            <span class="text-[10px] font-bold uppercase tracking-tighter text-gray-700">COD</span>
            <div v-if="paymentMethod === 'cod'" class="absolute top-2 right-2 w-4 h-4 bg-orange-500 rounded-full flex items-center justify-center">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 text-white" viewBox="0 0 20 20" fill="currentColor">
                <path d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" />
              </svg>
            </div>
          </label>

          <label @click="paymentMethod = 'momo'" 
            :class="['flex flex-col items-center p-4 rounded-2xl border-2 transition-all cursor-pointer bg-white relative', 
                      paymentMethod === 'momo' ? 'border-pink-500 shadow-md ring-1 ring-pink-200' : 'border-gray-100 opacity-60']"
          >
            <img src="../assets/momo.png" class="w-8 h-8 object-contain mb-1 rounded-lg">
            <span class="text-[10px] font-bold uppercase tracking-tighter text-gray-700">Ví MoMo</span>
            <div v-if="paymentMethod === 'momo'" class="absolute top-2 right-2 w-4 h-4 bg-pink-500 rounded-full flex items-center justify-center">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 text-white" viewBox="0 0 20 20" fill="currentColor">
                <path d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" />
              </svg>
            </div>
          </label>

          <label @click="paymentMethod = 'vnpay'" 
  :class="['flex flex-col items-center p-4 rounded-2xl border-2 transition-all cursor-pointer bg-white relative', 
            paymentMethod === 'vnpay' ? 'border-blue-500 shadow-md ring-1 ring-blue-200' : 'border-gray-100 opacity-60']"
>
  <img src="../assets/vnpay.jpg" class="w-12 h-8 object-contain mb-1">
  <span class="text-[10px] font-bold uppercase tracking-tighter text-gray-700">VNPAY</span>
  
  <div v-if="paymentMethod === 'vnpay'" class="absolute top-2 right-2 w-4 h-4 bg-blue-500 rounded-full flex items-center justify-center">
    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 text-white" viewBox="0 0 20 20" fill="currentColor">
      <path d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" />
    </svg>
  </div>
</label>
        </div>
      </div>

      <div class="bg-white rounded-3xl p-6 shadow-xl border border-gray-100">
        <div class="flex justify-between items-center mb-1">
          <span class="text-gray-400 text-xs">Số lượng: {{ cartStore.totalItems }} món</span>
          <span class="text-gray-800 font-bold">{{ cartStore.totalPrice.toLocaleString() }}đ</span>
        </div>
        <div class="flex justify-between items-center mb-6">
          <span class="text-gray-800 font-black text-lg uppercase italic">Tổng cộng</span>
          <span class="text-orange-600 font-black text-2xl tracking-tighter">
            {{ cartStore.totalPrice.toLocaleString() }}đ
          </span>
        </div>
        
        <button 
          @click="handleCheckout"
          :disabled="isSubmitting"
          class="w-full bg-slate-900 text-white py-4 rounded-2xl font-black shadow-lg active:scale-95 transition-all disabled:bg-gray-400 flex justify-center items-center gap-2"
        >
          <span v-if="isSubmitting" class="animate-spin h-5 w-5 border-2 border-white border-t-transparent rounded-full"></span>
          {{ isSubmitting ? 'ĐANG XỬ LÝ...' : 'XÁC NHẬN ĐẶT MÓN' }}
        </button>
      </div>
    </div>

    <div v-else class="flex flex-col items-center justify-center py-24 text-center">
      <div class="w-32 h-32 bg-gray-100 rounded-full flex items-center justify-center mb-6">
        <span class="text-5xl">🛒</span>
      </div>
      <p class="text-gray-500 font-bold mb-6 text-sm uppercase tracking-widest">Giỏ hàng của bạn đang trống</p>
      <button @click="router.push(`/menu/table/${tableId}`)" 
              class="bg-orange-500 text-white px-10 py-4 rounded-2xl font-black shadow-lg shadow-orange-200 active:scale-95 transition-transform">
        CHỌN MÓN NGAY
      </button>
    </div>
  </div>
</template>