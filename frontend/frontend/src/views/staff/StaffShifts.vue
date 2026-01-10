<script setup>
import { ref, onMounted, computed } from 'vue';
import axiosClient from '../../api/axios';

// --- 1. QUẢN LÝ THỜI GIAN ---
const getMonday = (d) => {
    d = new Date(d);
    const day = d.getDay();
    const diff = d.getDate() - day + (day === 0 ? -6 : 1);
    return new Date(d.setDate(diff));
};

// Khởi tạo tuần xem: Ưu tiên tuần Admin đang active hoặc tuần hiện tại
const startDate = ref(getMonday(localStorage.getItem('current_active_week') || new Date()));
const schedules = ref([]);
const shifts = ref([]);
const loading = ref(false);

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

// --- 2. FETCH DATA ---
const fetchData = async () => {
    loading.value = true;
    try {
        const currentMondayStr = daysInWeek.value[0].fullDate;
        // Sử dụng chung endpoint với Page 2 để đảm bảo đồng bộ tham số
        const [resShifts, resMySchedules] = await Promise.all([
            axiosClient.get('/shifts'),
            axiosClient.get(`/my-work-schedules?date=${currentMondayStr}`)
        ]);
        
        shifts.value = resShifts.data;
        schedules.value = Array.isArray(resMySchedules.data) ? resMySchedules.data : [];
    } catch (err) {
        console.error("Lỗi tải lịch làm việc:", err);
    } finally {
        loading.value = false;
    }
};

// --- 3. LOGIC HIỂN THỊ ---
const getScheduleInCell = (date, shiftId) => {
    return schedules.value.find(s => 
        String(s.work_date) === String(date) && 
        Number(s.shift_id) === Number(shiftId)
    );
};

const changeWeek = (offset) => {
    const newDate = new Date(startDate.value);
    newDate.setDate(startDate.value.getDate() + offset);
    startDate.value = newDate;
    fetchData();
};

onMounted(() => {
    fetchData();
    // Lắng nghe nếu Admin chốt lịch (cập nhật current_active_week)
    window.addEventListener('storage', (e) => {
        if (e.key === 'current_active_week') {
            startDate.value = new Date(e.newValue);
            fetchData();
        }
    });
});
</script>

<template>
    <div class="p-6 bg-slate-50 min-h-screen font-sans text-slate-900">
        <div class="max-w-6xl mx-auto">
            
            <div class="flex justify-between items-end mb-8">
                <div>
                    <h1 class="text-3xl font-black text-slate-800 uppercase italic tracking-tight">Lịch làm của tôi</h1>
                    <div class="flex items-center gap-3 mt-2">
                        <button @click="changeWeek(-7)" class="p-1.5 bg-white border rounded-lg hover:bg-slate-100 transition-colors">◀</button>
                        <p class="text-[11px] font-black text-emerald-600 uppercase tracking-widest bg-emerald-50 px-4 py-1.5 rounded-full border border-emerald-100">
                            Tuần: {{ daysInWeek[0].displayDate }} - {{ daysInWeek[6].displayDate }}
                        </p>
                        <button @click="changeWeek(7)" class="p-1.5 bg-white border rounded-lg hover:bg-slate-100 transition-colors">▶</button>
                    </div>
                </div>

                <div class="flex flex-col gap-2 bg-white p-4 rounded-2xl shadow-sm border border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 bg-emerald-500 rounded-full"></span>
                        <span class="text-[9px] font-black text-slate-500 uppercase">Đã chốt chính thức</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 bg-indigo-400 rounded-full"></span>
                        <span class="text-[9px] font-black text-slate-500 uppercase">Đang chờ duyệt</span>
                    </div>
                </div>
            </div>

            <div class="bg-white p-8 rounded-[3rem] shadow-2xl border border-white overflow-hidden relative">
                <div v-if="loading" class="absolute inset-0 bg-white/60 backdrop-blur-sm z-50 flex items-center justify-center rounded-[3rem]">
                    <div class="w-8 h-8 border-4 border-emerald-500 border-t-transparent rounded-full animate-spin"></div>
                </div>

                <div class="overflow-x-auto">
                    <div class="grid grid-cols-8 gap-4 min-w-[900px]">
                        <div class="flex items-center justify-center border-b pb-4">
                            <span class="text-[9px] font-black text-slate-300 uppercase rotate-[-15deg]">Thời gian</span>
                        </div>
                        
                        <div v-for="day in daysInWeek" :key="day.fullDate" class="text-center pb-4 border-b border-slate-50">
                            <span class="block text-[10px] font-black text-slate-400 uppercase">{{ day.displayDay }}</span>
                            <span class="text-lg font-black text-slate-800 italic">{{ day.displayDate }}</span>
                        </div>

                        <template v-for="shift in shifts" :key="shift.id">
                            <div class="flex flex-col justify-center pr-4 border-r border-slate-100 py-6 text-center">
                                <span class="text-xs font-black text-slate-800 uppercase italic leading-tight">{{ shift.name }}</span>
                                <span class="text-[9px] font-bold text-slate-400 mt-1">{{ shift.start_time.substring(0,5) }} - {{ shift.end_time.substring(0,5) }}</span>
                            </div>

                            <div v-for="day in daysInWeek" :key="day.fullDate + shift.id" class="p-1">
                                <template v-if="getScheduleInCell(day.fullDate, shift.id)">
                                    <div :class="[
                                        getScheduleInCell(day.fullDate, shift.id).status === 'approved' 
                                        ? 'bg-emerald-500 shadow-emerald-100' 
                                        : 'bg-indigo-400 shadow-indigo-100'
                                    ]"
                                    class="w-full h-24 rounded-2xl shadow-lg flex flex-col items-center justify-center text-white transition-all hover:scale-[1.02] cursor-default">
                                        <span class="text-xl font-black mb-1">
                                            {{ getScheduleInCell(day.fullDate, shift.id).status === 'approved' ? '✓' : '●' }}
                                        </span>
                                        <span class="text-[8px] font-black uppercase tracking-tighter text-white/90">
                                            {{ getScheduleInCell(day.fullDate, shift.id).status === 'approved' ? 'Chính thức' : 'Chờ duyệt' }}
                                        </span>
                                    </div>
                                </template>
                                
                                <div v-else class="w-full h-24 rounded-2xl border-2 border-dashed border-slate-100 flex items-center justify-center opacity-30">
                                    <span class="text-[10px] font-bold text-slate-300 italic uppercase">Trống</span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
            
            <p class="text-center mt-6 text-[10px] font-bold text-slate-400 uppercase tracking-widest italic">
                Lưu ý: Bạn chỉ có thể đăng ký ca làm tại mục "Lịch đăng ký"
            </p>
        </div>
    </div>
</template>

<style scoped>
.overflow-x-auto { scrollbar-width: none; }
.overflow-x-auto::-webkit-scrollbar { display: none; }
</style>