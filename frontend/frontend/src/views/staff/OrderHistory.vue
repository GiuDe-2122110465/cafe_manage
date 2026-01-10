<script setup>
import { ref, onMounted, computed } from 'vue';
import axiosClient from '../../api/axios';

const historyOrders = ref([]);
const loading = ref(true);
const showInvoiceModal = ref(false);
const currentInvoiceUrl = ref('');

// --- CÁC BIẾN LỌC (FILTERS) ---
const filterDate = ref(new Date().toISOString().substr(0, 10)); 
const filterTable = ref('');
const filterStatus = ref('all');

const number_format = (val) => new Intl.NumberFormat('vi-VN').format(val);

// 1. CẬP NHẬT FETCH HISTORY: Gọi đúng route quản trị đã định nghĩa ở Page 1
const fetchHistory = async () => {
    try {
        loading.value = true;
        // Route này khớp với Route::get('/', [OrderController::class, 'index']) trong group admin/orders
        const res = await axiosClient.get('/admin/orders'); 
        
        // Chỉ lấy những đơn đã kết thúc (Hoàn thành, Đã hủy, hoặc Đã lưu kho)
        historyOrders.value = res.data.filter(o => 
            ['completed', 'cancelled', 'archived'].includes(o.status)
        );
    } catch (err) {
        console.error("Lỗi lấy lịch sử:", err);
    } finally {
        loading.value = false;
    }
};

// 2. CẬP NHẬT ĐỊNH DẠNG TRẠNG THÁI: Hiển thị nhãn thân thiện
const formatStatusLabel = (status) => {
    switch (status) {
        case 'completed': return 'Thành công';
        case 'archived': return 'Đã lưu kho';
        case 'cancelled': return 'Đã hủy';
        default: return 'Không xác định';
    }
};

const getStatusClass = (status) => {
    if (['completed', 'archived'].includes(status)) return 'bg-emerald-50 text-emerald-600';
    return 'bg-red-50 text-red-600';
};

// --- LOGIC LỌC TỔNG HỢP ---
const filteredOrders = computed(() => {
    return historyOrders.value.filter(order => {
        const matchDate = !filterDate.value || order.created_at.startsWith(filterDate.value);
        const matchTable = !filterTable.value || order.table?.table_number.toLowerCase().includes(filterTable.value.toLowerCase());
        
        // Logic lọc status: Nếu chọn 'completed' thì bao gồm cả 'archived' vì bản chất đều là đơn thành công
        let matchStatus = true;
        if (filterStatus.value === 'completed') {
            matchStatus = ['completed', 'archived'].includes(order.status);
        } else if (filterStatus.value !== 'all') {
            matchStatus = order.status === filterStatus.value;
        }
        
        return matchDate && matchTable && matchStatus;
    });
});

const totalRevenue = computed(() => {
    return filteredOrders.value
        .filter(o => ['completed', 'archived'].includes(o.status)) // Doanh thu tính cả đơn lưu kho
        .reduce((sum, o) => sum + parseFloat(o.total_amount), 0);
});

// 3. CẬP NHẬT HANDLE INVOICE: Gọi route xuất hóa đơn admin
const handleInvoice = async (id, action) => {
    try {
        loading.value = true;
        // Khớp với Route::get('/{id}/invoice', ...) trong admin/orders
        const response = await axiosClient.get(`/admin/orders/${id}/invoice`, {
            params: { view: true },
            responseType: 'blob',
        });

        const blob = new Blob([response.data], { type: 'application/pdf' });
        const fileURL = URL.createObjectURL(blob);

        if (action === 'view') {
            currentInvoiceUrl.value = fileURL;
            showInvoiceModal.value = true;
        } else if (action === 'print') {
            const printWindow = window.open(fileURL, '_blank');
            printWindow?.print();
        } else {
            const link = document.createElement('a');
            link.href = fileURL;
            link.download = `HoaDon_Admin_${id}.pdf`;
            link.click();
        }
    } catch (err) {
        alert("Không thể truy xuất hóa đơn. Vui lòng thử lại.");
    } finally {
        loading.value = false;
    }
};

onMounted(() => fetchHistory());
</script>

<template>
  <div class="p-6 bg-slate-50 min-h-screen font-sans">
    <div class="max-w-6xl mx-auto">
      
      <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-8 gap-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tighter">Lịch sử đơn hàng</h1>
        </div>
        <div class="bg-white px-6 py-4 rounded-3xl shadow-sm border border-slate-100 flex items-center gap-4">
            <div class="p-3 bg-emerald-100 rounded-2xl text-xl">💰</div>
            <div>
                <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest">Doanh thu lọc được</span>
                <span class="text-2xl font-black text-emerald-600">{{ number_format(totalRevenue) }}đ</span>
            </div>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="relative">
          <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">📅</span>
          <input type="date" v-model="filterDate" 
            class="w-full pl-11 pr-4 py-3 bg-white border border-slate-100 rounded-2xl shadow-sm focus:ring-2 focus:ring-blue-500 outline-none font-bold text-sm text-slate-700"/>
        </div>

        <div class="relative">
          <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">🔢</span>
          <input type="text" v-model="filterTable" placeholder="Tìm số bàn..."
            class="w-full pl-11 pr-4 py-3 bg-white border border-slate-100 rounded-2xl shadow-sm focus:ring-2 focus:ring-blue-500 outline-none font-bold text-sm text-slate-700"/>
        </div>

        <div class="relative">
          <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">📌</span>
          <select v-model="filterStatus"
            class="w-full pl-11 pr-4 py-3 bg-white border border-slate-100 rounded-2xl shadow-sm focus:ring-2 focus:ring-blue-500 outline-none font-bold text-sm text-slate-700 appearance-none">
            <option value="all">Tất cả trạng thái</option>
            <option value="completed">Đã hoàn thành</option>
            <option value="cancelled">Đã hủy đơn</option>
          </select>
        </div>

        <button @click="fetchHistory" class="bg-slate-800 text-white rounded-2xl font-bold text-xs uppercase tracking-widest hover:bg-black transition-all shadow-lg active:scale-95">
          Lấy dữ liệu mới 🔄
        </button>
      </div>

      <div class="bg-white rounded-[2.5rem] shadow-sm border border-slate-100 overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="bg-slate-50/50 text-[10px] uppercase font-bold text-slate-400 tracking-widest border-b border-slate-100">
                <th class="px-8 py-5">Đơn hàng</th>
                <th class="px-6 py-5">Vị trí</th>
                <th class="px-6 py-5 text-center">Trạng thái</th>
                <th class="px-6 py-5">Thanh toán</th>
                <th class="px-6 py-5 text-right">Tổng tiền</th>
                <th class="px-8 py-5 text-center">Hành động</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
              <tr v-for="order in filteredOrders" :key="order.id" class="hover:bg-slate-50/30 transition-colors group">
                <td class="px-8 py-5">
                    <span class="font-bold text-slate-400 block text-xs">#{{ order.id }}</span>
                    <span class="text-[10px] text-slate-400">{{ new Date(order.created_at).toLocaleDateString() }}</span>
                </td>
                <td class="px-6 py-5 font-black text-slate-700"> {{ order.table?.table_number }}</td>
                <td class="px-6 py-5 text-center">
                  <span :class="order.status === 'completed' ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-600'"
                        class="px-4 py-1.5 rounded-full text-[10px] font-black uppercase tracking-tighter">
                    {{ order.status === 'completed' ? 'Thành công' : 'Đã hủy' }}
                  </span>
                </td>
                <td class="px-6 py-5">
                  <div class="flex items-center gap-2">
                    <span class="text-[9px] font-bold uppercase px-2 py-1 bg-slate-100 rounded text-slate-500">{{ order.payment_method }}</span>
                    <span v-if="order.payment_status === 'paid'" class="w-2 h-2 rounded-full bg-emerald-500 shadow-[0_0_8px_rgba(16,185,129,0.5)]"></span>
                  </div>
                </td>
                <td class="px-6 py-5 text-right font-black text-slate-800">{{ number_format(order.total_amount) }}đ</td>
                <td class="px-8 py-5">
                  <div class="flex justify-center gap-2 opacity-40 group-hover:opacity-100 transition-opacity">
                    <button @click="handleInvoice(order.id, 'view')" class="p-2.5 bg-amber-50 text-amber-600 rounded-xl hover:bg-amber-100 transition-colors">👁️</button>
                    <button @click="handleInvoice(order.id, 'print')" class="p-2.5 bg-blue-50 text-blue-600 rounded-xl hover:bg-blue-100 transition-colors">🖨️</button>
                    <button @click="handleInvoice(order.id, 'download')" class="p-2.5 bg-slate-900 text-white rounded-xl hover:shadow-lg transition-all">📥</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        
        <div v-if="filteredOrders.length === 0" class="p-24 text-center">
           <div class="bg-slate-50 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-4 text-3xl">🔍</div>
           <p class="text-slate-400 font-bold uppercase text-[10px] tracking-widest">Không tìm thấy đơn hàng nào khớp với bộ lọc</p>
           <button @click="filterTable = ''; filterStatus = 'all'; filterDate = ''" class="mt-4 text-blue-500 text-xs font-bold underline">Xóa bộ lọc</button>
        </div>
      </div>
    </div>

    <div v-if="showInvoiceModal" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
        <div class="bg-white w-full max-w-2xl h-[90vh] rounded-[2.5rem] overflow-hidden flex flex-col shadow-2xl">
            <div class="p-6 border-b flex justify-between items-center bg-slate-50/50">
                <div>
                    <h3 class="font-black text-slate-800 uppercase text-xs tracking-widest">Chi tiết hóa đơn</h3>
                </div>
                <button @click="showInvoiceModal = false" class="w-10 h-10 flex items-center justify-center rounded-full bg-slate-100 text-slate-400 hover:bg-red-50 hover:text-red-500 transition-all text-2xl">&times;</button>
            </div>
            <iframe :src="currentInvoiceUrl" class="flex-1 w-full bg-slate-200" frameborder="0"></iframe>
            <div class="p-6 bg-white border-t flex justify-end">
                <button @click="showInvoiceModal = false" class="px-10 py-3 bg-slate-900 text-white rounded-2xl font-black uppercase text-[10px] tracking-widest">Đóng</button>
            </div>
        </div>
    </div>
  </div>
</template>