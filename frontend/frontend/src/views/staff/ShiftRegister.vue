<script setup>
import { ref, onMounted, computed, watch } from 'vue';
import axiosClient from '../../api/axios';

// --- 1. QUẢN LÝ THỜI GIAN ---
const getMonday = (d) => {
    d = new Date(d);
    const day = d.getDay();
    const diff = d.getDate() - day + (day === 0 ? -6 : 1);
    return new Date(d.setDate(diff));
};

// Khởi tạo từ localStorage hoặc ngày hiện tại
const startDate = ref(getMonday(localStorage.getItem('user_view_week') || new Date()));
const loading = ref(false);
const processing = ref(false);

const daysInWeek = computed(() => {
    const days = [];
    for (let i = 0; i < 7; i++) {
        const date = new Date(startDate.value);
        date.setDate(startDate.value.getDate() + i);
        const fullDate = date.toISOString().split('T')[0];
        days.push({
            fullDate,
            displayDay: date.toLocaleDateString('vi-VN', { weekday: 'short' }),
            displayDate: `${String(date.getDate()).padStart(2, '0')}/${String(date.getMonth() + 1).padStart(2, '0')}`
        });
    }
    return days;
});

// --- 2. TRẠNG THÁI DỮ LIỆU ---
const shifts = ref([]); 
const selectedCells = ref({});
const registeredSchedules = ref([]); 

// Kiểm tra xem tuần này đã qua so với tuần hiện tại thực tế chưa
const isPastWeek = computed(() => {
    const currentMonday = getMonday(new Date());
    return startDate.value < currentMonday;
});

// --- 3. ACTIONS ---
const fetchData = async () => {
    loading.value = true;
    try {
        const currentMonday = daysInWeek.value[0].fullDate;
        const [resShifts, resMySchedules] = await Promise.all([
            axiosClient.get('/shifts'),
            axiosClient.get(`/my-work-schedules?date=${currentMonday}`)
        ]);
        
        shifts.value = resShifts.data;
        registeredSchedules.value = Array.isArray(resMySchedules.data) ? resMySchedules.data : [];
    } catch (err) {
        console.error("Lỗi tải dữ liệu:", err);
    } finally {
        loading.value = false;
    }
};

const changeWeek = (offset) => {
    const newDate = new Date(startDate.value);
    newDate.setDate(startDate.value.getDate() + offset);
    startDate.value = newDate;
    localStorage.setItem('user_view_week', newDate.toISOString());
    selectedCells.value = {}; // Reset các ô đang chọn khi đổi tuần
    fetchData();
};

const isAlreadyRegistered = (date, shiftId) => {
    return registeredSchedules.value.some(s => 
        String(s.work_date) === String(date) && String(s.shift_id) === String(shiftId)
    );
};

const toggleCell = (date, shiftId) => {
    if (isAlreadyRegistered(date, shiftId) || isPastWeek.value) return;
    const key = `${date}_${shiftId}`;
    if (selectedCells.value[key]) delete selectedCells.value[key];
    else selectedCells.value[key] = { work_date: date, shift_id: Number(shiftId) };
};

const handleBulkRegister = async () => {
    const registrations = Object.values(selectedCells.value);
    if (registrations.length === 0) return;
    
    processing.value = true;
    try {
        await axiosClient.post('/work-schedules/bulk-register', { schedules: registrations });
        alert("Đăng ký thành công!");
        selectedCells.value = {}; 
        await fetchData();
    } catch (err) {
        alert("Lỗi: " + (err.response?.data?.message || "Lỗi kết nối"));
    } finally {
        processing.value = false;
    }
};

// --- 4. ĐỒNG BỘ KHI ADMIN CHỐT ---
onMounted(() => {
    fetchData();
    window.addEventListener('storage', (event) => {
        if (event.key === 'current_active_week' && event.newValue) {
            startDate.value = new Date(event.newValue);
            localStorage.setItem('user_view_week', event.newValue);
            selectedCells.value = {};
            fetchData();
        }
    });
});
</script>

<template>
    <div class="p-6 bg-slate-50 min-h-screen font-sans text-slate-900">
        <div class="max-w-6xl mx-auto">
            
            <div class="flex justify-between items-center mb-8 bg-white p-5 rounded-3xl shadow-sm border border-slate-100">
                <div>
                    <h1 class="text-2xl font-black text-slate-800 uppercase italic">Lịch đăng ký</h1>
                    <div class="flex items-center gap-3 mt-1">
                        <button @click="changeWeek(-7)" class="p-1 hover:text-indigo-600">◀</button>
                        <span class="text-xs font-bold text-indigo-600 uppercase tracking-widest bg-indigo-50 px-3 py-1 rounded-full">
                            Tuần: {{ daysInWeek[0].displayDate }} - {{ daysInWeek[6].displayDate }}
                        </span>
                        <button @click="changeWeek(7)" class="p-1 hover:text-indigo-600">▶</button>
                    </div>
                </div>

                <div class="flex gap-2">
                    <button v-if="!isPastWeek" @click="handleBulkRegister" 
                        :disabled="processing || Object.keys(selectedCells).length === 0"
                        class="bg-slate-900 text-white px-8 py-3 rounded-2xl font-black text-xs uppercase hover:bg-indigo-600 disabled:opacity-20 transition-all shadow-lg">
                        {{ processing ? 'Đang gửi...' : 'Xác nhận đăng ký' }}
                    </button>
                    <div v-else class="bg-amber-100 text-amber-700 px-6 py-3 rounded-2xl font-bold text-xs uppercase flex items-center">
                        🔒 Tuần đã qua / Đã khóa
                    </div>
                </div>
            </div>

            <div class="bg-white p-8 rounded-[3rem] shadow-2xl border border-white overflow-x-auto relative">
                <div v-if="loading" class="absolute inset-0 bg-white/60 backdrop-blur-sm z-50 flex items-center justify-center rounded-[3rem]">
                    <div class="w-8 h-8 border-4 border-slate-800 border-t-transparent rounded-full animate-spin"></div>
                </div>

                <div class="grid grid-cols-8 gap-4 min-w-[900px]">
                    <div class="flex items-center justify-center border-b pb-4 text-[9px] font-black text-slate-300 uppercase rotate-[-15deg]">Ca học</div>
                    
                    <div v-for="day in daysInWeek" :key="day.fullDate" class="text-center pb-4 border-b border-slate-50">
                        <span class="block text-[10px] font-black text-slate-400 uppercase">{{ day.displayDay }}</span>
                        <span class="text-lg font-black text-slate-800 italic">{{ day.displayDate }}</span>
                    </div>

                    <template v-for="shift in shifts" :key="shift.id">
                        <div class="flex flex-col justify-center pr-4 border-r border-slate-100 py-4 text-center">
                            <span class="text-xs font-black text-slate-800 uppercase italic leading-tight">{{ shift.name }}</span>
                            <span class="text-[9px] font-bold text-slate-400">{{ shift.start_time.substring(0,5) }} - {{ shift.end_time.substring(0,5) }}</span>
                        </div>

                        <div v-for="day in daysInWeek" :key="day.fullDate + shift.id" class="p-1">
                            <button @click="toggleCell(day.fullDate, shift.id)"
                                :disabled="isPastWeek && !isAlreadyRegistered(day.fullDate, shift.id)"
                                :class="[
                                    isAlreadyRegistered(day.fullDate, shift.id) 
                                        ? 'bg-emerald-500 border-emerald-600 text-white shadow-lg' 
                                        : selectedCells[`${day.fullDate}_${shift.id}`]
                                            ? 'bg-slate-800 border-slate-800 text-white scale-95 shadow-inner'
                                            : isPastWeek 
                                                ? 'bg-slate-100 border-slate-200 text-slate-300 cursor-not-allowed'
                                                : 'bg-slate-50 border-slate-100 text-slate-300 hover:border-indigo-300 group'
                                ]"
                                class="w-full h-20 rounded-2xl border-2 transition-all duration-200 flex flex-col items-center justify-center">
                                
                                <span v-if="isAlreadyRegistered(day.fullDate, shift.id)" class="text-[10px] font-black uppercase">Đã đăng ký</span>
                                <span v-else-if="selectedCells[`${day.fullDate}_${shift.id}`]" class="text-[10px] font-black uppercase">Chọn</span>
                                <span v-else-if="!isPastWeek" class="text-lg font-light group-hover:scale-125 transition-transform">+</span>
                                <span v-else class="text-[10px] text-slate-300 italic">Trống</span>
                            </button>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</template>