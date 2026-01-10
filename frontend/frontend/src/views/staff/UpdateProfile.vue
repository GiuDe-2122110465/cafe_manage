<script setup>
import { ref, computed, onMounted } from 'vue';
import axiosClient from '../../api/axios';

const loading = ref(false);
const processing = ref(false);
const showPassword = ref(false);
const confirmPassword = ref('');

// Form data
const form = ref({
    name: '',
    username: '',
    email: '',
    phone: '',
    current_password: '', // Mật khẩu hiện tại để xác thực
    password: ''          // Mật khẩu mới
});

// Lấy thông tin cá nhân khi vào trang
const fetchProfile = async () => {
    loading.value = true;
    try {
        const res = await axiosClient.get('/user');
        form.value = {
            name: res.data.name || '',
            username: res.data.username || '',
            email: res.data.email || '',
            phone: res.data.phone || '',
            current_password: '',
            password: ''
        };
    } catch (err) {
        console.error("Lỗi tải thông tin cá nhân:", err);
    } finally {
        loading.value = false;
    }
};

// Đánh giá độ mạnh mật khẩu mới
const passwordStrength = computed(() => {
    const pwd = form.value.password;
    if (!pwd) return { label: '', color: 'bg-slate-200', width: '0%', text: 'text-slate-400' };
    if (pwd.length < 6) return { label: 'Yếu', color: 'bg-red-500', width: '30%', text: 'text-red-500' };
    if (pwd.length < 10) return { label: 'Vừa', color: 'bg-amber-500', width: '60%', text: 'text-amber-500' };
    return { label: 'Mạnh', color: 'bg-emerald-500', width: '100%', text: 'text-emerald-500' };
});

const handleSubmit = async () => {
    // Logic kiểm tra khi người dùng muốn đổi mật khẩu
    if (form.value.password || form.value.current_password) {
        if (!form.value.current_password) {
            alert("Vui lòng nhập mật khẩu hiện tại để xác nhận thay đổi!");
            return;
        }
        if (form.value.password.length < 6) {
            alert("Mật khẩu mới phải có ít nhất 6 ký tự!");
            return;
        }
        if (form.value.password !== confirmPassword.value) {
            alert("Xác nhận mật khẩu mới không trùng khớp!");
            return;
        }
        if (form.value.password === form.value.current_password) {
            alert("Mật khẩu mới không được trùng với mật khẩu cũ!");
            return;
        }
    }

    processing.value = true;
    try {
        await axiosClient.put('/my-profile', form.value);
        alert("Cập nhật hồ sơ thành công!");
        
        // Reset các trường mật khẩu
        form.value.current_password = '';
        form.value.password = '';
        confirmPassword.value = '';
        showPassword.value = false;
    } catch (err) {
        alert("Lỗi: " + (err.response?.data?.message || "Mật khẩu hiện tại không chính xác"));
    } finally {
        processing.value = false;
    }
};

onMounted(() => fetchProfile());
</script>

<template>
    <div class="p-6 bg-slate-50 min-h-screen font-sans flex items-center justify-center text-slate-900">
        <div class="w-full max-w-xl bg-white rounded-[3rem] shadow-2xl shadow-slate-200/60 border border-white p-10 relative">
            
            <div class="mb-10 flex flex-col items-center">
                <div class="w-20 h-20 bg-slate-900 text-white rounded-[2rem] flex items-center justify-center text-3xl font-black italic shadow-xl rotate-3 mb-4 uppercase">
                    {{ form.name ? form.name.charAt(0) : '?' }}
                </div>
                <h1 class="text-2xl font-black text-slate-800 uppercase italic tracking-tight">Thiết lập hồ sơ</h1>
                <p class="text-slate-400 text-[10px] font-bold uppercase tracking-widest mt-1">Quản lý thông tin & Bảo mật</p>
            </div>

            <div v-if="loading" class="text-center py-10 animate-pulse font-black italic text-slate-300">
                ĐANG TRUY XUẤT DỮ LIỆU...
            </div>

            <div v-else class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="space-y-2">
                        <label class="block text-[10px] font-black text-slate-400 uppercase ml-2 italic">Họ và tên</label>
                        <input v-model="form.name" type="text"
                            class="w-full bg-slate-50 border-2 border-transparent focus:border-slate-200 focus:bg-white rounded-2xl p-4 text-sm font-bold transition-all outline-none">
                    </div>
                    <div class="space-y-2">
                        <label class="block text-[10px] font-black text-slate-400 uppercase ml-2 italic">Tên đăng nhập</label>
                        <input v-model="form.username" type="text" readonly
                            class="w-full bg-slate-100 border-2 border-transparent rounded-2xl p-4 text-sm font-bold opacity-50 cursor-not-allowed outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="space-y-2">
                        <label class="block text-[10px] font-black text-slate-400 uppercase ml-2 italic">Email liên hệ</label>
                        <input v-model="form.email" type="email"
                            class="w-full bg-slate-50 border-2 border-transparent focus:border-slate-200 focus:bg-white rounded-2xl p-4 text-sm font-bold transition-all outline-none">
                    </div>
                    <div class="space-y-2">
                        <label class="block text-[10px] font-black text-slate-400 uppercase ml-2 italic">Số điện thoại</label>
                        <input v-model="form.phone" type="text"
                            class="w-full bg-slate-50 border-2 border-transparent focus:border-slate-200 focus:bg-white rounded-2xl p-4 text-sm font-bold transition-all outline-none">
                    </div>
                </div>

                <div class="pt-8 border-t-2 border-dashed border-slate-100 space-y-5">
                    <div class="flex items-center justify-between px-2">
                        <h3 class="text-[11px] font-black text-slate-800 uppercase tracking-widest flex items-center gap-2">
                            <span class="w-2 h-2 bg-indigo-500 rounded-full animate-pulse"></span> Xác thực bảo mật
                        </h3>
                        <button @click="showPassword = !showPassword" type="button" 
                            class="text-[9px] font-black text-slate-400 hover:text-indigo-600 uppercase transition-colors">
                            {{ showPassword ? 'Ẩn' : 'Hiện' }} mật khẩu
                        </button>
                    </div>

                    <div class="space-y-2 group">
                        <label class="block text-[9px] font-black text-indigo-500 uppercase ml-2">Mật khẩu hiện tại (Bắt buộc để thay đổi)</label>
                        <input v-model="form.current_password" :type="showPassword ? 'text' : 'password'" 
                            placeholder="Nhập mật khẩu đang dùng"
                            class="w-full bg-indigo-50/30 border-2 border-transparent focus:border-indigo-200 focus:bg-white rounded-2xl p-4 text-sm font-bold transition-all outline-none">
                    </div>

                    <div :class="{'opacity-30 grayscale pointer-events-none': !form.current_password}" class="space-y-4 transition-all duration-500">
                        
                        <div class="relative group">
                            <label class="block text-[9px] font-black text-emerald-500 uppercase ml-2">Mật khẩu mới</label>
                            <input v-model="form.password" :type="showPassword ? 'text' : 'password'" 
                                placeholder="Nhập mật khẩu mới"
                                class="w-full bg-slate-50 border-2 border-transparent focus:border-emerald-200 focus:bg-white rounded-2xl p-4 text-sm font-bold transition-all outline-none pr-20">
                            
                            <div v-if="form.password" class="absolute bottom-4 right-4 flex items-center gap-2">
                                <span class="text-[8px] font-black uppercase" :class="passwordStrength.text">{{ passwordStrength.label }}</span>
                                <div class="w-12 h-1 bg-slate-200 rounded-full overflow-hidden">
                                    <div class="h-full transition-all duration-500" :class="passwordStrength.color" :style="{width: passwordStrength.width}"></div>
                                </div>
                            </div>
                        </div>

                        <transition name="slide">
                            <div v-if="form.password" class="space-y-2">
                                <label class="block text-[9px] font-black text-emerald-500 uppercase ml-2 italic">Xác nhận mật khẩu mới</label>
                                <input v-model="confirmPassword" :type="showPassword ? 'text' : 'password'" 
                                    placeholder="Gõ lại mật khẩu mới"
                                    :class="[
                                        'w-full border-2 rounded-2xl p-4 text-sm font-bold transition-all outline-none',
                                        confirmPassword && form.password !== confirmPassword 
                                            ? 'bg-red-50 border-red-300' 
                                            : 'bg-slate-50 border-transparent focus:border-emerald-500 focus:bg-white'
                                    ]">
                                <p v-if="confirmPassword && form.password !== confirmPassword" class="text-[8px] font-bold text-red-500 mt-2 ml-2 uppercase italic">
                                    Mật khẩu xác nhận không khớp!
                                </p>
                            </div>
                        </transition>
                    </div>
                </div>

                <div class="pt-6">
                    <button @click="handleSubmit" :disabled="processing"
                        class="w-full py-5 bg-slate-900 text-white rounded-[2rem] text-[11px] font-black uppercase tracking-[0.2em] shadow-2xl hover:bg-indigo-600 active:scale-95 transition-all disabled:opacity-30">
                        <span v-if="!processing">Cập nhật hồ sơ</span>
                        <span v-else class="flex items-center justify-center gap-2">
                            <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            Đang xử lý...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Hiệu ứng trượt cho ô xác nhận mật khẩu */
.slide-enter-active, .slide-leave-active {
  transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
.slide-enter-from, .slide-leave-to {
  opacity: 0;
  transform: translateY(-15px);
}

::placeholder {
  font-weight: 700;
  color: #cbd5e1;
  text-transform: uppercase;
  font-size: 10px;
  letter-spacing: 0.05em;
}
</style>