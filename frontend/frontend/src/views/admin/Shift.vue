<script setup>
import { ref, computed, onMounted } from 'vue';
import axiosClient from '../../api/axios';

// --- 1. QUẢN LÝ THỜI GIAN ---
const getMonday = (d) => {
    d = new Date(d);
    const day = d.getDay();
    const diff = d.getDate() - day + (day === 0 ? -6 : 1);
    return new Date(d.setDate(diff));
};

// Khởi tạo ngày bắt đầu từ localStorage hoặc ngày hiện tại
const startDate = ref(getMonday(localStorage.getItem('admin_view_week') || new Date()));
const isWeekFinalized = ref(false); 
const loading = ref(false);
const MAX_STAFF = 7;

// Computed tính toán danh sách 7 ngày trong tuần dựa trên startDate
const daysInWeek = computed(() => {
    const days = [];
    for (let i = 0; i < 7; i++) {
        const d = new Date(startDate.value);
        d.setDate(startDate.value.getDate() + i);
        days.push({ 
            fullDate: d.toISOString().split('T')[0], 
            displayDay: d.toLocaleDateString('vi-VN', { weekday: 'long' }), 
            displayDate: `${String(d.getDate()).padStart(2, '0')}/${String(d.getMonth() + 1).padStart(2, '0')}`,
        });
    }
    return days;
});

// --- 2. STATE DỮ LIỆU ---
const allStaffs = ref([]);
const rawRegistrations = ref([]); // Chứa nguyện vọng (Bảng 1)
const allRegistrations = ref([]); // Chứa lịch chính thức (Bảng 2)
const shifts = ref([]);

// --- 3. API ACTIONS ---
const fetchData = async () => {
    loading.value = true;
    try {
        const currentMonday = daysInWeek.value[0].fullDate;
        
        // Gửi currentMonday lên để Backend lọc đúng dữ liệu của tuần đang xem
        const [resStaff, resRegs, resShifts, resFinalized] = await Promise.all([
            axiosClient.get('/admin/all-staff'),
            axiosClient.get(`/admin/registrations?date=${currentMonday}`),
            axiosClient.get('/shifts'),
            axiosClient.get(`/admin/get-finalized-schedule?date=${currentMonday}`).catch(() => ({ data: [] }))
        ]);

        allStaffs.value = resStaff.data;
        shifts.value = resShifts.data.map(s => ({
            ...s,
            color: s.id === 1 ? 'amber' : (s.id === 2 ? 'orange' : 'indigo')
        }));

        // Cập nhật Bảng 1: Nguyện vọng của nhân viên
        // Trong hàm fetchData của Page 1
rawRegistrations.value = resRegs.data.map(r => ({
    user_id: r.user_id, 
    name: r.user?.name || 'N/A', 
    date: r.work_date, 
    shift_id: r.shift_id,
    status: r.status // Lấy thêm status để nếu muốn bạn có thể đổi màu sắc ở Bảng 1
}));

        // Cập nhật Bảng 2: Kết quả phân công
        if (resFinalized.data && resFinalized.data.length > 0) {
            // Nếu tuần này đã chốt lịch trong DB
            isWeekFinalized.value = true;
            allRegistrations.value = resFinalized.data.map(r => ({
                work_date: r.work_date, 
                shift_id: r.shift_id,
                user_id: r.user_id, 
                user_name: r.user?.name || (r.name || 'N/A')
            }));
        } else {
            // Nếu tuần này chưa chốt
            isWeekFinalized.value = false;
            allRegistrations.value = []; 
        }
    } catch (err) { 
        console.error("Lỗi tải dữ liệu:", err); 
    } finally { 
        loading.value = false; 
    }
};

// Hàm điều hướng tuần (Trở về / Tiếp)
const changeWeek = (offsetDays) => {
    const newDate = new Date(startDate.value);
    newDate.setDate(startDate.value.getDate() + offsetDays);
    startDate.value = newDate;
    localStorage.setItem('admin_view_week', newDate.toISOString());
    fetchData();
};

// --- 4. LOGIC XẾP CA ---
// Tại Page 2, sửa lại hàm này một chút:
const autoAssignShifts = () => {
    if (isWeekFinalized.value) return;
    
    // Xóa lịch đang tạm xếp trước khi chạy tự động để tránh nhân đôi dữ liệu
    allRegistrations.value = []; 

    daysInWeek.value.forEach(day => {
        shifts.value.forEach(shift => {
            let candidates = rawRegistrations.value
                .filter(r => r.date === day.fullDate && r.shift_id === shift.id)
                .map(r => ({ id: r.user_id, name: r.name }));
            
            let count = 0;
            while (count < MAX_STAFF && candidates.length > 0) {
                const chosen = candidates.shift();
                
                // Kiểm tra xem nhân viên này đã có trong ô này chưa (phòng hờ)
                const isExist = allRegistrations.value.some(existing => 
                    existing.work_date === day.fullDate && 
                    existing.shift_id === shift.id && 
                    existing.user_id === chosen.id
                );

                if (!isExist) {
                    allRegistrations.value.push({
                        work_date: day.fullDate, 
                        shift_id: shift.id,
                        user_id: chosen.id, 
                        user_name: chosen.name
                    });
                    count++;
                }
            }
        });
    });
};

const saveSchedule = async () => {
    if (allRegistrations.value.length === 0) return alert("Vui lòng xếp lịch trước khi chốt!");
    if (!confirm("Xác nhận chốt lịch và mở tuần sau?")) return;
    
    try {
        await axiosClient.post('/admin/finalize-schedule', {
            schedules: allRegistrations.value,
            week_start: daysInWeek.value[0].fullDate
        });
        
        alert("Đã chốt lịch thành công!");
        
        // Tự động chuyển sang tuần kế tiếp
        changeWeek(7);
    } catch (err) { 
        alert("Lỗi lưu lịch: " + (err.response?.data?.message || "Server Error")); 
    }
};

const REGISTERED_LIST = computed(() => {
    const ids = new Set(rawRegistrations.value.map(r => r.user_id));
    return allStaffs.value.filter(s => ids.has(s.id));
});

const NOT_REGISTERED_YET = computed(() => {
    const ids = new Set(rawRegistrations.value.map(r => r.user_id));
    return allStaffs.value.filter(s => !ids.has(s.id));
});

onMounted(() => fetchData());
</script>

<template>
    <div class="p-6 bg-[#F0F2F5] min-h-screen font-sans text-slate-900">
        <div v-if="loading" class="fixed inset-0 bg-white/50 z-50 flex items-center justify-center font-bold">Đang tải...</div>
        
        <div class="max-w-[1700px] mx-auto">
            <div class="bg-white shadow-md rounded-t-xl border-b-2 border-indigo-800 p-4 flex justify-between items-center">
                <h1 class="text-[#2C3E50] text-xl font-bold uppercase flex items-center gap-3">
                    <span class="bg-indigo-800 text-white p-2 rounded-lg">📅</span>
                    Hệ thống điều phối lịch trực
                </h1>
                <div class="flex items-center gap-2">
                    <button @click="changeWeek(-7)" class="bg-[#34495E] text-white px-4 py-1.5 rounded text-sm hover:bg-slate-700"> < Trở về </button>
                    <button @click="startDate = getMonday(new Date()); fetchData()" class="bg-indigo-700 text-white px-4 py-1.5 rounded text-sm hover:bg-indigo-800">Tuần này</button>
                    <button @click="changeWeek(7)" class="bg-[#34495E] text-white px-4 py-1.5 rounded text-sm hover:bg-slate-700"> Tiếp > </button>
                </div>
            </div>

            <div class="flex gap-6 mt-6">
                <div class="w-72 flex flex-col gap-6">
                    <div class="bg-white rounded-xl shadow border border-indigo-100 overflow-hidden">
                        <div class="bg-indigo-50 p-3 border-b border-indigo-100 font-bold text-[11px] text-indigo-700 uppercase">
                            Nhân viên đã đăng ký ({{ REGISTERED_LIST.length }})
                        </div>
                        <div class="p-3 space-y-2 max-h-[400px] overflow-y-auto">
                            <div v-for="s in REGISTERED_LIST" :key="s.id" 
                                 :draggable="!isWeekFinalized" 
                                 @dragstart="(e) => e.dataTransfer.setData('staffId', s.id)"
                                 class="p-2.5 bg-white border border-slate-200 rounded-lg text-xs font-bold hover:border-indigo-500 cursor-grab active:cursor-grabbing">
                                {{ s.name }}
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-xl shadow border border-slate-200 opacity-75 overflow-hidden">
                        <div class="bg-slate-50 p-3 border-b border-slate-200 font-bold text-[11px] text-slate-500 uppercase">
                            Chưa đăng ký ({{ NOT_REGISTERED_YET.length }})
                        </div>
                        <div class="p-3 space-y-1">
                            <div v-for="s in NOT_REGISTERED_YET" :key="s.id" class="text-[10px] text-slate-400 p-2 italic border-b border-dashed">
                                {{ s.name }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex-1">
                    <section class="mb-8">
                        <div class="flex justify-between items-end mb-3">
                            <h2 class="text-xs font-black text-slate-400 uppercase tracking-widest italic">1. Nguyện vọng nhân viên đăng ký (Tuần: {{ daysInWeek[0].displayDate }} - {{ daysInWeek[6].displayDate }})</h2>
                            <button @click="autoAssignShifts" v-if="!isWeekFinalized" 
                                    class="bg-amber-500 text-white px-4 py-1.5 rounded-lg text-[10px] font-bold uppercase shadow-sm hover:bg-amber-600 transition-all">
                                ⚡ Tự động xếp ca từ nguyện vọng
                            </button>
                        </div>
                        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                            <table class="w-full border-collapse">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="w-24 p-2 border border-slate-200 text-[10px] text-slate-400 uppercase">Ca</th>
                                        <th v-for="day in daysInWeek" :key="day.fullDate" class="p-2 border border-slate-200 text-[10px] text-slate-500 uppercase font-black">
                                            {{ day.displayDay }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="shift in shifts" :key="shift.id">
                                        <td class="p-2 border border-slate-200 text-center font-bold text-[10px] text-slate-500 bg-slate-50/50">{{ shift.name }}</td>
                                        <td v-for="day in daysInWeek" :key="day.fullDate" class="p-2 border border-slate-200">
                                            <div class="flex flex-wrap gap-1">
                                                <span v-for="st in rawRegistrations.filter(r => r.date === day.fullDate && r.shift_id === shift.id)" 
      :class="[
          'text-[9px] px-1.5 py-0.5 rounded font-bold border',
          st.status === 'approved' ? 'bg-green-50 text-green-600 border-green-100' : 'bg-blue-50 text-blue-600 border-blue-100'
      ]">
    {{ st.name }}
</span>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section>
                        <h2 class="text-xs font-black text-indigo-600 uppercase tracking-widest mb-3">2. Bảng phân công chính thức (Kết quả)</h2>
                        <div class="bg-white shadow-2xl rounded-xl overflow-hidden border-2" :class="isWeekFinalized ? 'border-green-500' : 'border-indigo-600'">
                            <table class="w-full border-collapse table-fixed">
                                <thead>
                                    <tr class="bg-[#34495E] text-white">
                                        <th class="w-24 p-3 border border-slate-300 uppercase text-xs">Ca học</th>
                                        <th v-for="day in daysInWeek" :key="day.fullDate" class="p-3 border border-slate-300 text-center">
                                            <div class="text-[10px] opacity-80 uppercase font-normal">{{ day.displayDay }}</div>
                                            <div class="text-sm font-bold">{{ day.displayDate }}</div>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="shift in shifts" :key="shift.id">
                                        <td class="bg-slate-100 p-4 border border-slate-200 text-center font-black text-slate-700 text-xs uppercase">{{ shift.name }}</td>
                                        <td v-for="day in daysInWeek" :key="day.fullDate" 
                                            @dragover.prevent 
                                            @drop="(e) => {
                                                if(isWeekFinalized) return;
                                                const staffId = parseInt(e.dataTransfer.getData('staffId'));
                                                const staff = allStaffs.find(s => s.id === staffId);
                                                if(staff && !allRegistrations.find(r => r.work_date === day.fullDate && r.shift_id === shift.id && r.user_id === staffId)) {
                                                    allRegistrations.push({ work_date: day.fullDate, shift_id: shift.id, user_id: staff.id, user_name: staff.name });
                                                }
                                            }"
                                            class="p-2 border border-slate-200 min-h-[160px] align-top hover:bg-slate-50/50 transition-colors">
                                            
                                            <div class="space-y-1.5">
                                                <div v-for="staff in allRegistrations.filter(r => r.work_date === day.fullDate && r.shift_id === shift.id)" 
                                                     class="bg-[#7ED321] text-[#004D00] p-2.5 rounded-md text-[11px] font-black border-l-4 border-green-700 shadow-sm relative group">
                                                    {{ staff.user_name }}
                                                    <button v-if="!isWeekFinalized" @click="allRegistrations = allRegistrations.filter(r => r !== staff)" 
                                                            class="absolute -top-1 -right-1 bg-red-500 text-white w-4 h-4 rounded-full flex items-center justify-center opacity-0 group-hover:opacity-100 text-[8px]">✕</button>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-8 flex justify-end gap-3">
                            <button v-if="!isWeekFinalized" @click="allRegistrations = []" 
                                    class="px-6 py-3 border-2 border-slate-200 text-slate-500 font-bold rounded-xl text-xs uppercase hover:bg-slate-100">
                                Xóa dữ liệu bảng
                            </button>
                            <button @click="saveSchedule" v-if="!isWeekFinalized" 
                                    class="bg-indigo-600 text-white px-10 py-4 rounded-xl font-black uppercase text-sm shadow-xl hover:bg-indigo-700 transition-all">
                                Xác nhận chốt lịch & Mở tuần kế tiếp
                            </button>
                            <div v-else class="bg-green-100 text-green-700 px-10 py-4 rounded-xl border border-green-200 font-black uppercase text-sm flex items-center gap-2">
                                ✓ Tuần này đã hoàn tất chốt lịch
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </div>
</template>