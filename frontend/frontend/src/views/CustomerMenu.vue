<script setup>
import { ref, onMounted, computed, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import axiosClient from '../api/axios';
import { useCartStore } from '../stores/cart';

const route = useRoute();
const router = useRouter();
const cartStore = useCartStore();

const products = ref([]);
const categories = ref([]);
const activeCategoryId = ref(null);
const tableId = computed(() => route.params.id);

const formatPrice = (value) => value ? new Intl.NumberFormat('vi-VN').format(value) : "0";

const loadPageData = async () => {
    // 1. Xác định bàn trong Store (Tách biệt giỏ hàng)
    cartStore.setTable(tableId.value);
    
    try {
        // 2. Kích hoạt đếm giờ trên Server (Chuyển trạng thái occupied)
        await axiosClient.get(`/tables/${tableId.value}`);
        
        // 3. Lấy dữ liệu Menu và Danh mục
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

onMounted(() => loadPageData());

// Theo dõi nếu ID bàn trên URL thay đổi để load lại dữ liệu
watch(() => route.params.id, () => loadPageData());

const filteredProducts = computed(() => {
    if (!activeCategoryId.value) return products.value;
    return products.value.filter(p => p.category_id === activeCategoryId.value);
});

const goToCart = () => router.push(`/menu/table/${tableId.value}/cart`);
</script>

<template>
  <div class="flex h-screen bg-[#F8F9FB] overflow-hidden font-sans">
    
    <aside class="w-24 bg-white/70 backdrop-blur-xl border-r border-gray-100 flex flex-col items-center py-8 gap-8 overflow-y-auto z-20">
      <div class="mb-4">
        <div class="w-12 h-12 bg-orange-100 rounded-2xl flex items-center justify-center text-orange-600 font-black">G.</div>
      </div>

      <button 
        v-for="cat in [{id: null, name: 'Tất cả', emoji: '🌟'}, ...categories]" :key="cat.id"
        @click="activeCategoryId = cat.id"
        class="relative flex flex-col items-center group w-full"
      >
        <div v-if="activeCategoryId === cat.id" class="absolute left-0 w-1 h-8 bg-orange-500 rounded-r-full"></div>
        <span :class="[
          'text-[9px] font-black uppercase tracking-tighter transition-colors',
          activeCategoryId === cat.id ? 'text-slate-900' : 'text-gray-400'
        ]">{{ cat.name }}</span>
      </button>
    </aside>

    <main class="flex-1 overflow-y-auto relative bg-[#F8F9FB]">
      <header class="fixed top-0 right-0 left-24 h-20 bg-white/60 backdrop-blur-lg z-40 flex justify-between items-center px-8 border-b border-gray-100/50">
  <div>
    <p class="text-[10px] font-black text-orange-500 uppercase tracking-[0.3em]">Premium Coffee</p>
    <h2 class="text-xl font-black text-slate-800 tracking-tighter uppercase">BÀN {{ tableId }}</h2>
  </div>
  
  <div class="flex gap-3"> <button @click="router.push(`/menu/table/${tableId}/orders`)" 
            class="group relative bg-white border border-gray-200 p-3 rounded-2xl transition-all active:scale-90 hover:bg-gray-50">
      <span class="text-xl">📋</span>
      <p class="absolute -bottom-6 left-1/2 -translate-x-1/2 text-[8px] font-black uppercase text-gray-400 opacity-0 group-hover:opacity-100 transition-opacity">Đơn hàng</p>
    </button>

    <button @click="goToCart" class="group relative bg-slate-900 p-3 rounded-2xl transition-all active:scale-90">
      <span class="text-xl">🛒</span>
      <div v-if="cartStore.totalItems > 0" 
           class="absolute -top-2 -right-2 bg-orange-500 text-white text-[10px] w-6 h-6 flex items-center justify-center rounded-full font-black border-4 border-[#F8F9FB]">
        {{ cartStore.totalItems }}
      </div>
    </button>
  </div>
</header>

      <div class="p-6 mt-20 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 pb-40">
        <div v-for="p in filteredProducts" :key="p.id" 
             class="group bg-white rounded-[2.5rem] p-4 shadow-sm hover:shadow-xl hover:shadow-gray-200/50 transition-all duration-500 border border-transparent hover:border-orange-100">
          
          <div class="relative overflow-hidden rounded-[2rem] h-44 mb-4">
            <img :src="`http://127.0.0.1:8000/storage/${p.image}`" 
                 class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
            <div class="absolute inset-0 bg-gradient-to-t from-black/40 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
          </div>

          <div class="px-2">
            <h3 class="font-black text-slate-800 text-lg leading-tight mb-1 group-hover:text-orange-600 transition-colors">
              {{ p.name }}
            </h3>
            <p class="text-xs text-gray-400 font-medium line-clamp-1 mb-4">Hương vị đặc trưng từ hạt Arabica nguyên chất</p>
            
            <div class="flex justify-between items-center">
              <div>
                <span class="text-[10px] text-gray-400 font-bold block uppercase tracking-widest">Giá từ</span>
                <span class="text-xl font-black text-slate-900">{{ formatPrice(p.price) }}đ</span>
              </div>
              
              <button @click="cartStore.addToCart(p)" 
                      class="bg-slate-900 text-white h-12 w-12 rounded-2xl flex items-center justify-center shadow-lg shadow-slate-200 active:scale-90 transition-all">
                <span class="text-xl font-light">+</span>
              </button>
            </div>
          </div>
        </div>
      </div>

      <transition name="pill">
        <div v-if="cartStore.totalItems > 0" 
             class="fixed bottom-8 left-1/2 -translate-x-1/2 w-full px-6 max-w-lg z-50">
          <div @click="goToCart" class="bg-slate-900 p-2 rounded-[2.5rem] shadow-2xl flex items-center cursor-pointer border border-white/10">
             <div class="bg-orange-500 h-14 w-14 rounded-full flex items-center justify-center text-white text-xl shadow-inner">
               🛒
             </div>
             <div class="flex-1 px-6">
                <p class="text-[10px] text-orange-400 font-black uppercase tracking-[0.2em]">Đã chọn {{ cartStore.totalItems }} món</p>
                <p class="text-xl font-black text-white">{{ cartStore.totalPrice.toLocaleString() }}đ</p>
             </div>
             <div class="pr-6">
                <div class="w-10 h-10 bg-white/10 rounded-full flex items-center justify-center text-white group-hover:bg-white/20 transition-all">
                  →
                </div>
             </div>
          </div>
        </div>
      </transition>
    </main>
  </div>
</template>

<style scoped>
.pill-enter-active, .pill-leave-active {
  transition: all 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.pill-enter-from, .pill-leave-to {
  transform: translate(-50%, 100px);
  opacity: 0;
}

::-webkit-scrollbar {
  width: 0px;
}

.line-clamp-1 {
  display: -webkit-box;
  -webkit-line-clamp: 1;
  -webkit-box-orient: vertical;  
  overflow: hidden;
}
</style>