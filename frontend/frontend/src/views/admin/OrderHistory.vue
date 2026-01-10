<script setup>
import { ref, onMounted, computed } from 'vue';
import axiosClient from '../../api/axios';

const historyOrders = ref([]);
const loading = ref(true);
const showInvoiceModal = ref(false);
const currentInvoiceUrl = ref('');

// --- STATE QUẢN LÝ CHỌN (CHECKBOX) ---
const selectedIds = ref([]);

// --- CÁC BIẾN LỌC (FILTERS) ---
const filterDate = ref(''); 
const filterTable = ref('');
const filterStatus = ref('all');

const number_format = (val) => new Intl.NumberFormat('vi-VN').format(val);

// Fetch dữ liệu từ Backend
const fetchHistory = async () => {
  try {
    loading.value = true;
    selectedIds.value = []; // Reset chọn khi load lại
    const res = await axiosClient.get('/admin/orders'); 
    const allData = Array.isArray(res.data) ? res.data : (res.data.data || []);
    historyOrders.value = allData; 
  } catch (err) {
    console.error("Lỗi lấy dữ liệu lịch sử:", err);
  } finally {
    loading.value = false;
  }
};

// --- LOGIC XÓA ---
const deleteOrder = async (id) => {
  if (!confirm('Bạn có chắc chắn muốn xóa vĩnh viễn đơn hàng này?')) return;
  try {
    await axiosClient.delete(`/admin/orders/${id}`);
    historyOrders.value = historyOrders.value.filter(o => o.id !== id);
    selectedIds.value = selectedIds.value.filter(sid => sid !== id);
  } catch (err) {
    alert("Lỗi: Không thể xóa đơn hàng này.");
  }
};

const bulkDelete = async () => {
  if (!confirm(`Bạn có chắc muốn xóa ${selectedIds.value.length} đơn hàng đã chọn?`)) return;
  try {
    await axiosClient.post('/admin/orders/bulk-delete', { ids: selectedIds.value });
    historyOrders.value = historyOrders.value.filter(o => !selectedIds.value.includes(o.id));
    selectedIds.value = [];
  } catch (err) {
    alert("Lỗi khi xóa hàng loạt.");
  }
};

// --- LOGIC CHỌN TẤT CẢ ---
const isAllSelected = computed(() => {
  return filteredOrders.value.length > 0 && selectedIds.value.length === filteredOrders.value.length;
});

const toggleSelectAll = () => {
  if (isAllSelected.value) {
    selectedIds.value = [];
  } else {
    selectedIds.value = filteredOrders.value.map(o => o.id);
  }
};

// --- ĐỊNH DẠNG ---
const formatStatusLabel = (status) => {
  const labels = {
    'completed': 'Thành công',
    'archived': 'Lưu kho',
    'cancelled': 'Đã hủy',
    'pending': 'Chờ xử lý',
    'processing': 'Đang nấu'
  };
  return labels[status] || status;
};

// --- LOGIC LỌC TỔNG HỢP ---
const filteredOrders = computed(() => {
  return historyOrders.value.filter(order => {
    const matchDate = !filterDate.value || order.created_at.startsWith(filterDate.value);
    const tableNum = order.table?.table_number?.toString().toLowerCase() || '';
    const matchTable = !filterTable.value || tableNum.includes(filterTable.value.toLowerCase());
    
    let matchStatus = true;
    if (filterStatus.value !== 'all') {
      matchStatus = (filterStatus.value === 'completed') 
        ? ['completed', 'archived'].includes(order.status)
        : order.status === filterStatus.value;
    }
    return matchDate && matchTable && matchStatus;
  });
});

const totalRevenue = computed(() => {
  return filteredOrders.value
    .filter(o => ['completed', 'archived'].includes(o.status))
    .reduce((sum, o) => sum + parseFloat(o.total_amount || 0), 0);
});

// --- XỬ LÝ HÓA ĐƠN ---
const handleInvoice = async (id, action) => {
  try {
    loading.value = true;
    
    // Sử dụng axiosClient thay vì window.location để có Token Authentication
    const response = await axiosClient.get(`/admin/orders/${id}/invoice`, {
      params: { view: 'true' },
      responseType: 'blob', // Quan trọng: Yêu cầu nhận dữ liệu dạng file
    });

    // Tạo một đường dẫn tạm thời cho file PDF
    const blob = new Blob([response.data], { type: 'application/pdf' });
    const fileURL = window.URL.createObjectURL(blob);

    if (action === 'view') {
      currentInvoiceUrl.value = fileURL;
      showInvoiceModal.value = true;
    } else if (action === 'print') {
      const printWindow = window.open(fileURL, '_blank');
      printWindow.onload = () => {
        printWindow.print();
        // Giải phóng bộ nhớ sau khi in
        // window.URL.revokeObjectURL(fileURL); 
      };
    } else {
      // Tải về (Download)
      const link = document.createElement('a');
      link.href = fileURL;
      link.download = `HoaDon_DonHang_${id}.pdf`;
      link.click();
    }
  } catch (err) {
    console.error("Lỗi hóa đơn:", err);
    alert("Không thể tải hóa đơn. Vui lòng kiểm tra quyền Admin hoặc đăng nhập lại.");
  } finally {
    loading.value = false;
  }
};

onMounted(() => fetchHistory());
</script>

<template>
  <div class="p-6 bg-slate-50 min-h-screen font-sans text-slate-900">
    <div class="max-w-7xl mx-auto">
      
      <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-8 gap-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tighter">Quản lý Lịch sử</h1>
          <div class="flex items-center gap-3 mt-1">
             <p class="text-slate-400 text-sm font-bold uppercase tracking-widest">Dữ liệu đơn hàng</p>
             <button v-if="selectedIds.length > 0" @click="bulkDelete"
                class="bg-red-50 text-red-600 px-4 py-1.5 rounded-full text-[10px] font-black uppercase border border-red-100 hover:bg-red-600 hover:text-white transition-all">
                Xóa {{ selectedIds.length }} mục đã chọn 🗑️
             </button>
          </div>
        </div>
        <div class="bg-white px-8 py-5 rounded-[2rem] shadow-sm border border-slate-100 flex items-center gap-5 transition-all hover:shadow-md">
            <div class="w-12 h-12 bg-emerald-500 text-white rounded-2xl flex items-center justify-center text-xl">💰</div>
            <div>
                <span class="block text-[10px] font-black text-slate-400 uppercase tracking-[0.2em]">Doanh thu hiển thị</span>
                <span class="text-2xl font-black text-slate-800">{{ number_format(totalRevenue) }}đ</span>
            </div>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
        <div class="relative"><span class="absolute left-4 top-1/2 -translate-y-1/2">📅</span>
          <input type="date" v-model="filterDate" class="w-full pl-12 pr-4 py-4 bg-white border-0 rounded-2xl shadow-sm focus:ring-2 focus:ring-blue-500 outline-none font-bold text-sm"/>
        </div>
        <div class="relative"><span class="absolute left-4 top-1/2 -translate-y-1/2">🔢</span>
          <input type="text" v-model="filterTable" placeholder="Số bàn..." class="w-full pl-12 pr-4 py-4 bg-white border-0 rounded-2xl shadow-sm focus:ring-2 focus:ring-blue-500 outline-none font-bold text-sm"/>
        </div>
        <div class="relative"><span class="absolute left-4 top-1/2 -translate-y-1/2">📌</span>
          <select v-model="filterStatus" class="w-full pl-12 pr-4 py-4 bg-white border-0 rounded-2xl shadow-sm focus:ring-2 focus:ring-blue-500 outline-none font-bold text-sm appearance-none">
            <option value="all">Tất cả trạng thái</option>
            <option value="completed">Thành công (Xong/Kho)</option>
            <option value="cancelled">Đã hủy đơn</option>
            <option value="pending">Chờ xử lý</option>
          </select>
        </div>
        <button @click="fetchHistory" class="bg-blue-600 text-white rounded-2xl font-black text-[11px] uppercase tracking-[0.15em] hover:bg-blue-700 shadow-lg active:scale-95 transition-all">
          Làm mới dữ liệu 🔄
        </button>
      </div>

      <div class="bg-white rounded-[2.5rem] shadow-sm border border-slate-100 overflow-hidden min-h-[400px]">
        <div v-if="loading" class="flex flex-col items-center justify-center py-32">
            <div class="w-8 h-8 border-4 border-blue-500 border-t-transparent rounded-full animate-spin mb-4"></div>
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Đang tải...</p>
        </div>

        <div v-else class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="bg-slate-50/50 text-[10px] uppercase font-black text-slate-400 tracking-widest border-b border-slate-100">
                <th class="px-8 py-6 w-10">
                  <input type="checkbox" :checked="isAllSelected" @change="toggleSelectAll" 
                         class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer"/>
                </th>
                <th class="px-4 py-6">Mã Đơn</th>
                <th class="px-6 py-6">Thời gian</th>
                <th class="px-6 py-6">Vị trí</th>
                <th class="px-6 py-6 text-center">Trạng thái</th>
                <th class="px-6 py-6 text-right">Tổng tiền</th>
                <th class="px-8 py-6 text-center">Tác vụ</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
              <tr v-for="order in filteredOrders" :key="order.id" 
                  :class="selectedIds.includes(order.id) ? 'bg-blue-50/40' : 'hover:bg-slate-50/80'" 
                  class="transition-colors group">
                <td class="px-8 py-6">
                  <input type="checkbox" v-model="selectedIds" :value="order.id"
                         class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer"/>
                </td>
                <td class="px-4 py-6 font-black text-slate-800">#{{ order.id }}</td>
                <td class="px-6 py-6">
                    <span class="text-xs font-bold text-slate-600 block">{{ new Date(order.created_at).toLocaleDateString() }}</span>
                    <span class="text-[10px] text-slate-400 uppercase">{{ new Date(order.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) }}</span>
                </td>
                <td class="px-6 py-6">
                    <span class="inline-flex items-center justify-center px-3 py-1 bg-slate-100 rounded-lg text-xs font-black text-slate-700">
                        Bàn {{ order.table?.table_number || 'N/A' }}
                    </span>
                </td>
                <td class="px-6 py-6 text-center">
                  <span :class="['completed', 'archived'].includes(order.status) ? 'bg-emerald-50 text-emerald-600 border-emerald-100' : 'bg-red-50 text-red-600 border-red-100'"
                        class="px-4 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-tighter border">
                    {{ formatStatusLabel(order.status) }}
                  </span>
                </td>
                <td class="px-6 py-6 text-right font-black text-slate-900">
                  {{ number_format(order.total_amount) }}đ
                </td>
                <td class="px-8 py-6">
                  <div class="flex justify-center gap-2">
                    <button @click="handleInvoice(order.id, 'view')" class="p-2 bg-white border border-slate-100 rounded-xl hover:bg-amber-50 shadow-sm" title="Xem">👁️</button>
                    <button @click="handleInvoice(order.id, 'print')" class="p-2 bg-white border border-slate-100 rounded-xl hover:bg-blue-50 shadow-sm" title="In">🖨️</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        
        <div v-if="!loading && filteredOrders.length === 0" class="p-24 text-center">
            <div class="bg-slate-50 w-24 h-24 rounded-[2rem] flex items-center justify-center mx-auto mb-6 text-4xl">🔎</div>
            <p class="text-slate-500 font-black uppercase text-xs tracking-[0.2em]">Không tìm thấy đơn hàng nào</p>
            <button @click="filterTable = ''; filterStatus = 'all'; filterDate = ''" class="mt-5 px-6 py-2 border rounded-xl text-blue-500 font-black text-[10px] uppercase">Xóa bộ lọc</button>
        </div>
      </div>
    </div>

    <div v-if="showInvoiceModal" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/60 backdrop-blur-md p-4">
        <div class="bg-white w-full max-w-3xl h-[85vh] rounded-[3rem] overflow-hidden flex flex-col shadow-2xl">
            <div class="p-8 border-b flex justify-between items-center bg-white">
                <h3 class="font-black text-slate-800 uppercase text-sm tracking-widest">Chi tiết hóa đơn điện tử</h3>
                <button @click="showInvoiceModal = false" class="text-2xl hover:text-red-500 transition-colors">&times;</button>
            </div>
            <iframe :src="currentInvoiceUrl" class="flex-1 w-full bg-slate-50" frameborder="0"></iframe>
            <div class="p-8 bg-white border-t flex justify-end">
                <button @click="showInvoiceModal = false" class="px-12 py-4 bg-slate-900 text-white rounded-2xl font-black uppercase text-[11px] hover:bg-black transition-all">Đóng</button>
            </div>
        </div>
    </div>
  </div>
</template>