<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue';
import axiosClient from '../../api/axios';

const orders = ref([]);
const showInvoiceModal = ref(false);
const currentInvoiceUrl = ref('');
const selectedOrders = ref([]); 
let timer = null;

const number_format = (val) => new Intl.NumberFormat('vi-VN').format(val);

// --- PHÂN LOẠI ĐƠN HÀNG ---
const pendingOrders = computed(() => orders.value.filter(o => o.status === 'pending'));
const processingOrders = computed(() => orders.value.filter(o => o.status === 'processing'));
const completedOrders = computed(() => orders.value.filter(o => o.status === 'completed'));
const cancelledOrders = computed(() => orders.value.filter(o => o.status === 'cancelled'));

// --- FETCH DATA ---
const fetchData = async () => {
    try {
        const res = await axiosClient.get('/active-orders'); 
        orders.value = res.data;
    } catch (err) { 
        console.error("Lỗi cập nhật đơn hàng:", err); 
    }
};

// --- LOGIC CHỌN HÀNG LOẠT ---
const toggleSelectAll = (orderList) => {
    const allIds = orderList.map(o => o.id);
    const isAllSelected = allIds.every(id => selectedOrders.value.includes(id));
    if (isAllSelected) {
        selectedOrders.value = selectedOrders.value.filter(id => !allIds.includes(id));
    } else {
        selectedOrders.value = [...new Set([...selectedOrders.value, ...allIds])];
    }
};

const archiveSelected = async () => {
    if (selectedOrders.value.length === 0) return;
    if (!confirm(`Lưu trữ ${selectedOrders.value.length} đơn hàng đã chọn?`)) return;

    try {
        await Promise.all(selectedOrders.value.map(id => 
            axiosClient.post(`/orders/${id}/status`, { status: 'archive' })
        ));
        selectedOrders.value = []; 
        await fetchData();
    } catch (e) {
        alert("Có lỗi xảy ra khi lưu trữ hàng loạt.");
    }
};

// --- XỬ LÝ HÓA ĐƠN ---
const handleInvoice = async (id, action) => {
    try {
        const response = await axiosClient.get(`/orders/${id}/invoice`, {
            responseType: 'blob',
            params: { view: 'true' }
        });
        const blob = new Blob([response.data], { type: 'application/pdf' });
        const url = window.URL.createObjectURL(blob);

        if (action === 'view') {
            currentInvoiceUrl.value = url;
            showInvoiceModal.value = true;
        } else if (action === 'print') {
            window.open(url, '_blank');
        } else {
            const link = document.createElement('a');
            link.href = url;
            link.download = `HoaDon_Ban_${id}.pdf`;
            link.click();
        }
    } catch (err) {
        alert("Không thể tải hóa đơn.");
    }
};

// --- CẬP NHẬT TRẠNG THÁI ---
const updateStatus = async (id, status) => {
    const targetStatus = status === 'archived' ? 'archive' : status;
    let msg = "Xác nhận chuyển trạng thái?";
    if (status === 'cancelled') msg = "Bạn chắc chắn muốn HỦY đơn này?";
    if (status === 'archived') msg = "Lưu trữ đơn hàng này? Đơn sẽ được ẩn khỏi bảng điều hành.";
    
    if (!confirm(msg)) return;
    
    try {
        await axiosClient.post(`/orders/${id}/status`, { status: targetStatus });
        selectedOrders.value = selectedOrders.value.filter(sid => sid !== id);
        await fetchData();
    } catch (e) { 
        alert("Thao tác thất bại.");
    }
};

onMounted(() => { 
    fetchData(); 
    timer = setInterval(fetchData, 10000); 
});

onUnmounted(() => { 
    clearInterval(timer);
    if (currentInvoiceUrl.value) window.URL.revokeObjectURL(currentInvoiceUrl.value);
});
</script>

<template>
  <div class="min-h-screen bg-slate-100 p-4 font-sans text-slate-900">
    
    <div class="max-w-full mx-auto mb-6 flex justify-between items-center px-4">
        <h1 class="text-2xl font-black text-slate-800 uppercase italic tracking-tighter">Bảng điều hành đơn hàng</h1>
        <div class="flex gap-3 items-center">
            <button v-if="selectedOrders.length > 0" @click="archiveSelected" 
                class="px-4 py-2 bg-slate-800 text-white text-[10px] font-black rounded-full shadow-lg animate-pulse">
                LƯU TRỮ ({{ selectedOrders.length }})
            </button>
            <span class="px-3 py-1 bg-white rounded-full text-[10px] font-bold shadow-sm border">
                Cập nhật: {{ new Date().toLocaleTimeString() }}
            </span>
        </div>
    </div>

    <div class="max-w-full mx-auto grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
      
      <div class="flex flex-col gap-4">
        <h2 class="flex items-center gap-2 px-2 font-black text-amber-600 uppercase text-xs">
            <span class="p-2 bg-amber-100 rounded-lg">🛎️</span> Mới ({{ pendingOrders.length }})
        </h2>
        <div class="space-y-3 overflow-y-auto h-[80vh] pr-2 custom-scroll">
            <div v-for="order in pendingOrders" :key="order.id" class="bg-white rounded-3xl p-5 shadow-sm border-2 border-transparent hover:border-amber-400 transition-all">
                <div class="flex justify-between items-start">
                    <span class="font-black text-xl text-slate-800 uppercase"> {{ order.table?.table_number }}</span>
                    <span class="text-[10px] text-slate-400 font-bold">#{{ order.id }}</span>
                </div>
                
                <div class="mt-3 py-3 border-t border-slate-50 space-y-2">
                    <div v-for="item in order.items" :key="item.id" class="flex justify-between items-center text-[11px]">
                        <span class="font-medium text-slate-600"><b class="text-slate-900">{{ item.quantity }}x</b> {{ item.product?.name }}</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 mt-2">
                    <button @click="updateStatus(order.id, 'processing')" class="bg-amber-500 text-white py-3 rounded-xl font-bold text-[10px] uppercase">Nhận đơn</button>
                    <button @click="updateStatus(order.id, 'cancelled')" class="bg-slate-100 text-slate-400 py-3 rounded-xl font-bold text-[10px] uppercase">Hủy</button>
                </div>
            </div>
        </div>
      </div>

      <div class="flex flex-col gap-4">
        <h2 class="flex items-center gap-2 px-2 font-black text-blue-600 uppercase text-xs">
            <span class="p-2 bg-blue-100 rounded-lg">👨‍🍳</span> Chế biến ({{ processingOrders.length }})
        </h2>
        <div class="space-y-3 overflow-y-auto h-[80vh] pr-2 custom-scroll">
            <div v-for="order in processingOrders" :key="order.id" class="bg-blue-600 rounded-3xl p-5 shadow-xl text-white">
                <div class="flex justify-between items-start mb-2">
                    <span class="font-black text-xl uppercase"> {{ order.table?.table_number }}</span>
                    <span class="animate-pulse bg-blue-400 px-2 py-1 rounded-full text-[9px] font-black italic">COOKING</span>
                </div>

                <div class="my-3 py-3 border-t border-blue-500/30 space-y-2">
                    <div v-for="item in order.items" :key="item.id" class="flex justify-between text-[11px]">
                        <span><b>{{ item.quantity }}x</b> {{ item.product?.name }}</span>
                    </div>
                </div>

                <button @click="updateStatus(order.id, 'completed')" class="w-full bg-white text-blue-600 py-4 rounded-2xl font-black text-[10px] uppercase shadow-lg">Xong & Giao món</button>
            </div>
        </div>
      </div>

      <div class="flex flex-col gap-4">
        <div class="flex justify-between items-center px-2">
            <h2 class="flex items-center gap-2 font-black text-emerald-600 uppercase text-xs">
                <span class="p-2 bg-emerald-100 rounded-lg">✅</span> Hoàn tất ({{ completedOrders.length }})
            </h2>
            <button @click="toggleSelectAll(completedOrders)" class="text-[9px] font-bold bg-white px-2 py-1 rounded border">Chọn hết</button>
        </div>
        <div class="space-y-3 overflow-y-auto h-[80vh] pr-2 custom-scroll">
            <div v-for="order in completedOrders" :key="order.id" class="bg-white rounded-3xl p-5 border border-emerald-100 shadow-sm relative group">
                <input type="checkbox" :value="order.id" v-model="selectedOrders" class="absolute top-5 right-5 w-4 h-4 accent-emerald-500 cursor-pointer z-10" />
                
                <div class="flex justify-between items-center mb-1">
                    <span class="text-slate-800 font-black text-sm uppercase"> {{ order.table?.table_number }}</span>
                    <span class="text-[9px] font-bold text-slate-400 pr-6">{{ new Date(order.updated_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) }}</span>
                </div>

                <div class="mt-2 py-2 border-t border-slate-50 space-y-1 opacity-60 italic">
                    <div v-for="item in order.items" :key="item.id" class="flex justify-between text-[10px]">
                        <span>{{ item.quantity }}x {{ item.product?.name }}</span>
                    </div>
                </div>
                
                <div class="grid grid-cols-3 gap-2 mt-3">
                    <button @click="handleInvoice(order.id, 'view')" class="bg-slate-100 py-3 rounded-xl hover:bg-slate-200">👁️</button>
                    <button @click="handleInvoice(order.id, 'download')" class="bg-slate-900 text-white py-3 rounded-xl text-[9px] font-bold">📥</button>
                    <button @click="handleInvoice(order.id, 'print')" class="bg-emerald-500 text-white py-3 rounded-xl hover:bg-emerald-600">🖨️</button>
                </div>
                <button @click="updateStatus(order.id, 'archived')" class="w-full mt-3 text-[9px] font-black text-slate-300 uppercase hover:text-slate-500 italic border-t pt-2 text-center">Lưu trữ đơn này</button>
            </div>
        </div>
      </div>

      <div class="flex flex-col gap-4">
        <div class="flex justify-between items-center px-2">
            <h2 class="flex items-center gap-2 font-black text-red-600 uppercase text-xs">
                <span class="p-2 bg-red-100 rounded-lg">🚫</span> Đã hủy ({{ cancelledOrders.length }})
            </h2>
            <button @click="toggleSelectAll(cancelledOrders)" class="text-[9px] font-bold bg-white px-2 py-1 rounded border">Chọn hết</button>
        </div>
        <div class="space-y-3 overflow-y-auto h-[80vh] pr-2 custom-scroll">
            <div v-for="order in cancelledOrders" :key="order.id" class="bg-white opacity-70 rounded-3xl p-5 border border-red-50 relative">
                <input type="checkbox" :value="order.id" v-model="selectedOrders" class="absolute top-5 right-5 w-4 h-4 accent-red-500 cursor-pointer z-10" />
                
                <div class="flex justify-between items-center mb-2">
                    <span class="text-slate-500 font-bold text-sm uppercase"> {{ order.table?.table_number }}</span>
                    <button @click="updateStatus(order.id, 'pending')" class="text-[9px] font-black text-blue-600 underline uppercase pr-6">Khôi phục</button>
                </div>
                
                <div v-for="item in order.items" :key="item.id" class="text-[10px] text-slate-400">
                    {{ item.quantity }}x {{ item.product?.name }}
                </div>
                
                <button @click="updateStatus(order.id, 'archived')" class="w-full text-[9px] font-black text-slate-300 uppercase hover:text-red-400 italic border-t mt-3 pt-2 text-center">Xóa vĩnh viễn</button>
            </div>
        </div>
      </div>

    </div>

    <div v-if="showInvoiceModal" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
        <div class="bg-white w-full max-w-2xl h-[90vh] rounded-[2.5rem] overflow-hidden flex flex-col shadow-2xl">
            <div class="p-6 border-b flex justify-between items-center">
                <h3 class="font-black text-slate-800 uppercase text-sm tracking-widest">Xem trước hóa đơn</h3>
                <button @click="showInvoiceModal = false" class="w-10 h-10 flex items-center justify-center bg-slate-100 rounded-full hover:bg-red-500 hover:text-white transition-all">&times;</button>
            </div>
            <iframe :src="currentInvoiceUrl" class="flex-1 w-full bg-slate-100" frameborder="0"></iframe>
            <div class="p-6 bg-slate-50 flex justify-end">
                <button @click="showInvoiceModal = false" class="px-8 py-3 bg-slate-900 text-white rounded-2xl font-bold uppercase text-xs tracking-widest">Đóng</button>
            </div>
        </div>
    </div>

  </div>
</template>

<style scoped>
.custom-scroll::-webkit-scrollbar { width: 4px; }
.custom-scroll::-webkit-scrollbar-track { background: transparent; }
.custom-scroll::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
.custom-scroll::-webkit-scrollbar-thumb:hover { background: #cbd5e1; }
</style>