<script setup>
import { ref, onMounted } from 'vue';
import axiosClient from '../../api/axios';

const categories = ref([]);
const loading = ref(true);
const isEditing = ref(false);

// Form dữ liệu
const categoryForm = ref({
  id: null,
  name: ''
});

// 1. Lấy danh sách danh mục
const fetchCategories = async () => {
  try {
    loading.value = true;
    const res = await axiosClient.get('/categories');
    categories.value = res.data;
  } catch (err) {
    console.error("Lỗi lấy danh mục:", err);
  } finally {
    loading.value = false;
  }
};

// 2. Xử lý Thêm hoặc Cập nhật
const handleSubmit = async () => {
  if (!categoryForm.value.name) return alert("Vui lòng nhập tên danh mục");

  try {
    if (isEditing.value) {
      // Gửi request cập nhật (Cần bổ sung hàm update ở Page 1 nếu chưa có)
      await axiosClient.put(`/admin/categories/${categoryForm.value.id}`, {
        name: categoryForm.value.name
      });
      alert("Cập nhật thành công");
    } else {
      // Gửi request thêm mới (Khớp với Page 1 store)
      await axiosClient.post('/admin/categories', {
        name: categoryForm.value.name
      });
      alert("Thêm danh mục thành công");
    }
    resetForm();
    fetchCategories();
  } catch (err) {
    alert(err.response?.data?.message || "Có lỗi xảy ra");
  }
};

// 3. Xử lý Xóa
const deleteCategory = async (id) => {
  if (!confirm("Bạn có chắc chắn muốn xóa danh mục này?")) return;
  try {
    await axiosClient.delete(`/admin/categories/${id}`);
    fetchCategories();
  } catch (err) {
    alert("Không thể xóa danh mục này");
  }
};

// 4. Chuẩn bị dữ liệu để Sửa
const editCategory = (item) => {
  isEditing.value = true;
  categoryForm.value = { ...item };
};

const resetForm = () => {
  isEditing.value = false;
  categoryForm.value = { id: null, name: '' };
};

onMounted(() => fetchCategories());
</script>

<template>
  <div class="p-6 bg-slate-50 min-h-screen">
    <div class="max-w-4xl mx-auto">
      <h1 class="text-2xl font-black text-slate-800 uppercase italic mb-8">Quản lý danh mục</h1>

      <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-slate-100 mb-8">
        <form @submit.prevent="handleSubmit" class="flex gap-4">
          <div class="flex-1">
            <input 
              v-model="categoryForm.name" 
              type="text" 
              placeholder="Nhập tên danh mục (VD: Cà phê pha máy)" 
              class="w-full px-5 py-4 bg-slate-50 border-0 rounded-2xl focus:ring-2 focus:ring-blue-500 outline-none font-bold text-sm"
            />
          </div>
          <button 
            type="submit" 
            class="px-8 py-4 bg-blue-600 text-white rounded-2xl font-black text-xs uppercase tracking-widest hover:bg-slate-900 transition-all shadow-lg shadow-blue-100"
          >
            {{ isEditing ? 'Cập nhật' : '+ Thêm mới' }}
          </button>
          <button 
            v-if="isEditing" 
            @click="resetForm" 
            type="button" 
            class="px-6 py-4 bg-slate-200 text-slate-600 rounded-2xl font-black text-xs uppercase"
          >
            Hủy
          </button>
        </form>
      </div>

      <div class="bg-white rounded-[2rem] shadow-sm border border-slate-100 overflow-hidden">
        <table class="w-full text-left">
          <thead>
            <tr class="bg-slate-50 text-[10px] uppercase font-black text-slate-400 tracking-widest border-b">
              <th class="px-8 py-4">Tên danh mục</th>
              <th class="px-8 py-4">Slug (Đường dẫn)</th>
              <th class="px-8 py-4 text-right">Thao tác</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-50">
            <tr v-for="cat in categories" :key="cat.id" class="hover:bg-slate-50/50 transition-all group">
              <td class="px-8 py-5 font-bold text-slate-700">{{ cat.name }}</td>
              <td class="px-8 py-5 text-slate-400 text-sm italic">{{ cat.slug }}</td>
              <td class="px-8 py-5 text-right space-x-2">
                <button @click="editCategory(cat)" class="p-2 text-blue-500 hover:bg-blue-50 rounded-lg transition-all">✏️</button>
                <button @click="deleteCategory(cat.id)" class="p-2 text-red-500 hover:bg-red-50 rounded-lg transition-all">🗑️</button>
              </td>
            </tr>
            <tr v-if="categories.length === 0 && !loading">
              <td colspan="3" class="px-8 py-10 text-center text-slate-400 font-bold uppercase text-xs">Chưa có danh mục nào</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>