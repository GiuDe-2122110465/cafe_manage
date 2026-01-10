<script setup>
import { ref, onMounted } from 'vue';
import axiosClient from '../../api/axios';

const userList = ref([]);
const loading = ref(true);
const processing = ref(false);

const fetchUsers = async () => {
  try {
    loading.value = true;
    const res = await axiosClient.get('/admin/users/staff'); 
    userList.value = Array.isArray(res.data) ? res.data : [];
  } catch (err) {
    console.error("Lỗi:", err);
  } finally {
    loading.value = false;
  }
};

const autoCreateStaff = async () => {
  if (processing.value) return;
  processing.value = true;
  
  // Tính toán username tiếp theo dựa trên danh sách hiện tại
  const staffNumbers = userList.value
    .map(u => {
      const match = u.username?.match(/staff(\d+)/);
      return match ? parseInt(match[1]) : 0;
    });
  const nextNumber = staffNumbers.length > 0 ? Math.max(...staffNumbers) + 1 : 1;
  const nextUsername = `staff${nextNumber}`;

  const payload = {
    username: nextUsername,
    name: `Nhân viên ${nextNumber}`,
    password: '111111',
    role: 'staff',
    email: `${nextUsername}@system.com`,
    phone: ''
  };

  try {
    const res = await axiosClient.post('/admin/users/staff', payload);
    
    // FIX: Kiểm tra xem API trả về object user hay trả về message
    // Nếu API trả về { message: '...', user: {...} }, hãy dùng res.data.user
    const newUser = res.data?.id ? res.data : (res.data?.user || payload);
    
    userList.value.unshift(newUser);
    alert(`Đã cấp thành công tài khoản: ${newUser.username}`);
  } catch (err) {
    console.error(err);
    alert(err.response?.data?.message || "Lỗi khi tạo tài khoản");
  } finally {
    processing.value = false;
  }
};

const updateRole = async (user, newRole) => {
  if (user.role === newRole) return;
  try {
    await axiosClient.put(`/admin/users/staff/${user.id}`, { ...user, role: newRole });
    user.role = newRole;
    alert("Chuyển vai trò thành công!");
  } catch (err) {
    alert(err.response?.data?.message || "Lỗi phân quyền");
    fetchUsers();
  }
};

const deleteUser = async (id) => {
  if (!confirm('Xác nhận xóa nhân sự này?')) return;
  try {
    await axiosClient.delete(`/admin/users/staff/${id}`);
    userList.value = userList.value.filter(u => u.id !== id);
  } catch (err) {
    alert(err.response?.data?.message || 'Lỗi khi xóa');
  }
};

const roleStyles = {
  admin: 'bg-red-100 text-red-600 border-red-200',
  cashier: 'bg-emerald-100 text-emerald-600 border-emerald-200',
  staff: 'bg-slate-100 text-slate-500 border-slate-200'
};

onMounted(() => fetchUsers());
</script>

<template>
  <div class="p-6 bg-slate-50 min-h-screen font-sans">
    <div class="max-w-6xl mx-auto">
      <div class="flex justify-between items-end mb-8">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase italic">Quản trị nhân sự</h1>
          <p class="text-slate-400 text-xs font-bold uppercase tracking-widest mt-1">Hệ thống cấp tài khoản tự động</p>
        </div>
        <button 
          @click="autoCreateStaff" 
          :disabled="processing"
          class="bg-blue-600 text-white px-8 py-4 rounded-2xl font-black text-xs uppercase tracking-widest shadow-xl active:scale-95 disabled:opacity-50 transition-all"
        >
          {{ processing ? 'Đang tạo...' : '+ Cấp nhanh TK Staff' }}
        </button>
      </div>

      <div class="bg-white rounded-[2.5rem] shadow-sm border border-slate-100 overflow-hidden">
        <table class="w-full text-left">
          <thead>
            <tr class="bg-slate-50 text-[10px] uppercase font-black text-slate-400 tracking-widest border-b">
              <th class="px-8 py-6">Nhân sự</th>
              <th class="px-6 py-6">Thông tin liên lạc</th>
              <th class="px-6 py-6">Phân quyền (Role)</th>
              <th class="px-8 py-6 text-center">Thao tác</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-50">
            <tr v-for="user in userList" :key="user.id" class="hover:bg-blue-50/20 transition-all">
              <td class="px-8 py-6">
                <div class="flex items-center gap-4">
                  <div :class="['w-10 h-10 rounded-xl flex items-center justify-center font-black text-xs', 
                                user.role === 'admin' ? 'bg-red-500 text-white' : 'bg-slate-100 text-slate-400']">
                    {{ user.username?.substring(0,2).toUpperCase() || '??' }}
                  </div>
                  <div>
                    <span class="font-black text-slate-800 block text-sm">{{ user.username || 'N/A' }}</span>
                    <span class="text-xs text-slate-400 font-bold italic">{{ user.name || 'Chưa đặt tên' }}</span>
                  </div>
                </div>
              </td>
              
              <td class="px-6 py-6 text-xs font-bold text-slate-500">
                <div>{{ user.email || 'N/A' }}</div>
                <div class="text-blue-500">{{ user.phone || 'Trống' }}</div>
              </td>

              <td class="px-6 py-6">
                <select 
                  @change="updateRole(user, $event.target.value)"
                  :value="user.role"
                  :class="['text-[10px] font-black uppercase px-3 py-1.5 rounded-lg border focus:outline-none transition-colors cursor-pointer', roleStyles[user.role] || '']"
                >
                  <option value="admin">Quản trị (Admin)</option>
                  <option value="cashier">Thu ngân (Cashier)</option>
                  <option value="staff">Nhân viên (Staff)</option>
                </select>
              </td>

              <td class="px-8 py-6 text-center">
                <button @click="deleteUser(user.id)" class="p-2.5 text-slate-300 hover:text-red-500 transition-colors">
                  🗑️
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>