<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import axiosClient from '../api/axios';

const username = ref(''); 
const password = ref(''); 
const router = useRouter();
const loading = ref(false);

const handleLogin = async () => {
    if (!username.value || !password.value) {
        alert('Vui lòng nhập đầy đủ Tên đăng nhập và Mật khẩu');
        return;
    }

    loading.value = true;
    try {
        // CẬP NHẬT: Gửi "username" thay vì "name" để khớp với logic Backend mới
        const response = await axiosClient.post('/login', {
            username: username.value, 
            password: password.value
        });
        
        const token = response.data.access_token; 
        const userData = response.data.user;

        // Lưu thông tin vào Storage
        localStorage.setItem('AUTH_TOKEN', token);
        localStorage.setItem('USER_ROLE', userData.role);
        localStorage.setItem('USER_NAME', userData.name); // Vẫn lưu 'name' để hiển thị lời chào
        
        alert(`Chào ${userData.name}!`);
        
        // Điều hướng
        if (userData.role === 'admin') {
            router.push('/admin/products'); 
        } else {
            router.push('/staff/orders'); 
        }

    } catch (error) {
        // Hiển thị lỗi từ server hoặc lỗi mặc định
        alert('Lỗi: ' + (error.response?.data?.message || 'Sai tài khoản hoặc mật khẩu'));
    } finally {
        loading.value = false;
    }
};
</script>

<template>
    <div class="min-h-screen flex items-center justify-center bg-gray-100 p-4 font-sans">
        <div class="bg-white p-8 rounded-[2rem] shadow-xl w-full max-w-md border-t-8 border-orange-500">
            <h2 class="text-3xl font-black text-center text-gray-800 mb-2 italic tracking-tighter">CAFE GENIUS</h2>
            <p class="text-center text-slate-400 text-xs font-bold uppercase tracking-widest mb-8">Hệ thống quản lý nội bộ</p>

            <div class="space-y-5" @keyup.enter="handleLogin">
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1 mb-1">Tên tài khoản (Username)</label>
                    <input 
                        v-model="username" 
                        type="text" 
                        class="w-full px-5 py-3 bg-slate-50 border border-slate-100 rounded-2xl focus:ring-2 focus:ring-orange-500 focus:bg-white outline-none transition-all font-bold text-slate-700" 
                        placeholder="" 
                    />
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1 mb-1">Mật khẩu</label>
                    <input 
                        v-model="password" 
                        type="password" 
                        class="w-full px-5 py-3 bg-slate-50 border border-slate-100 rounded-2xl focus:ring-2 focus:ring-orange-500 focus:bg-white outline-none transition-all font-bold text-slate-700" 
                        placeholder="••••••" 
                    />
                </div>
                <button 
                    @click="handleLogin" 
                    :disabled="loading" 
                    class="w-full bg-orange-500 text-white font-black py-4 rounded-2xl hover:bg-slate-900 active:scale-95 transition-all shadow-lg shadow-orange-100 disabled:bg-slate-300 uppercase text-xs tracking-[0.2em]"
                >
                    {{ loading ? 'Đang xác thực...' : 'Đăng nhập ngay' }}
                </button>
            </div>
        </div>
    </div>
</template>