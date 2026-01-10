<script setup>
import { ref, onMounted } from 'vue';
import axiosClient from '../../api/axios';

const products = ref([]);
const categories = ref([]);
const showModal = ref(false);
const isSubmitting = ref(false);
// Form mặc định
const initialForm = { id: null, name: '', price: '', category_id: '', description: '', image: null };
const form = ref({ ...initialForm });

const fetchDataTable = async () => {
    try {
        const [resProd, resCate] = await Promise.all([
            axiosClient.get('/menu'),        // Công khai
            axiosClient.get('/categories')  // Công khai
        ]);
        products.value = resProd.data;
        categories.value = resCate.data;
    } catch (err) {
        console.error("Lỗi tải dữ liệu:", err.response?.data);
    }
};

const handleFile = (e) => { 
    form.value.image = e.target.files[0]; 
};

const saveProduct = async () => {
    isSubmitting.value = true;
    
    // Sử dụng FormData để gửi kèm file ảnh
    const formData = new FormData();
    formData.append('name', form.value.name);
    formData.append('price', form.value.price);
    formData.append('category_id', form.value.category_id);
    formData.append('description', form.value.description || '');
    
    // Chỉ append ảnh nếu người dùng chọn file mới
    if (form.value.image instanceof File) {
        formData.append('image', form.value.image);
    }

    try {
        if (form.value.id) {
            // SỬA LỖI 404: Thêm /admin/ và dùng kỹ thuật Method Spoofing cho Laravel
            formData.append('_method', 'POST'); 
            await axiosClient.post(`/admin/products/${form.value.id}`, formData);
        } else {
            // SỬA LỖI 404: Thêm /admin/
            await axiosClient.post('/admin/products', formData);
        }
        
        showModal.value = false;
        await fetchDataTable(); // Load lại danh sách
        alert("Thành công!");
    } catch (err) { 
        console.error("Lỗi API:", err.response?.data);
        alert(err.response?.data?.message || "Lỗi khi lưu dữ liệu!"); 
    } finally {
        isSubmitting.value = false;
    }
};

const deleteProduct = async (id) => {
    if (confirm(" Bạn chắc chắn xóa chứ?")) {
        try {
            const res = await axiosClient.delete(`/admin/products/${id}`);
            alert(res.data.message);  
            fetchDataTable();
        } catch (err) {
            console.error(err);
            alert("Lỗi khi xóa sản phẩm!");
        }
    }
};

onMounted(fetchDataTable);
</script>

<template>
  <div class="p-4 md:p-8 bg-slate-50 min-h-screen">
    <div class="max-w-6xl mx-auto flex justify-between items-end mb-10">
      <div>
        <p class="text-[10px] font-black text-slate-400 uppercase tracking-[0.3em] mb-1">Hệ thống quản trị</p>
        <h1 class="text-4xl font-black text-slate-900 uppercase tracking-tighter">Thực đơn quán</h1>
      </div>
      <button @click="showModal = true; form = { id: null, name: '', price: '', category_id: '', description: '', image: null }" 
              class="bg-orange-600 text-white px-6 py-4 rounded-[1.5rem] font-black uppercase text-[10px] tracking-widest shadow-lg shadow-orange-100 active:scale-95 transition-all">
        + Thêm món mới
      </button>
    </div>

    <div class="max-w-6xl mx-auto grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <div v-for="p in products" :key="p.id" 
           class="bg-white rounded-[2.5rem] p-5 shadow-sm border border-slate-100 flex flex-col group transition-all hover:shadow-md">
        
        <div class="relative mb-4 overflow-hidden rounded-[2rem]">
          <img :src="`http://127.0.0.1:8000/storage/${p.image}`" 
               class="w-full h-48 object-cover transition-transform group-hover:scale-105 duration-500">
          <div class="absolute top-4 right-4 bg-white/90 backdrop-blur px-3 py-1 rounded-full font-black text-xs">
            {{ p.price.toLocaleString() }}đ
          </div>
        </div>

        <div class="px-2 flex-1">
          <h3 class="font-black text-slate-800 uppercase text-lg leading-tight mb-2">{{ p.name }}</h3>
          <p class="text-slate-400 text-xs line-clamp-2 mb-6 font-medium">{{ p.description || 'Chưa có mô tả cho món này...' }}</p>
        </div>

        <div class="flex gap-2">
          <button @click="form = {...p}; showModal = true" 
                  class="flex-1 bg-slate-900 text-white py-4 rounded-2xl font-black uppercase text-[9px] tracking-widest active:scale-95 transition-all">
            Chỉnh sửa
          </button>
          <button @click="deleteProduct(p.id)" 
                  class="w-14 bg-red-50 text-red-500 rounded-2xl flex items-center justify-center active:scale-95 transition-all">
            🗑️
          </button>
        </div>
      </div>
    </div>

    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="showModal = false"></div>
        
        <div class="bg-white p-8 rounded-[3rem] w-full max-w-lg relative shadow-2xl border border-slate-100 overflow-y-auto max-h-[90vh]">
            <h2 class="text-2xl font-black mb-8 uppercase tracking-tighter text-slate-900">
                {{ form.id ? 'Cập nhật món' : 'Tạo món mới' }}
            </h2>
            
            <div class="space-y-4">
                <div>
                    <label class="text-[10px] font-black uppercase text-slate-400 ml-4 mb-2 block">Tên sản phẩm</label>
                    <input v-model="form.name" placeholder="Ví dụ: Cà phê Muối" class="w-full bg-slate-50 border-none p-4 rounded-2xl focus:ring-2 focus:ring-orange-500 font-bold">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-400 ml-4 mb-2 block">Giá bán (VNĐ)</label>
                        <input v-model="form.price" type="number" class="w-full bg-slate-50 border-none p-4 rounded-2xl focus:ring-2 focus:ring-orange-500 font-bold">
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-400 ml-4 mb-2 block">Danh mục</label>
                        <select v-model="form.category_id" class="w-full bg-slate-50 border-none p-4 rounded-2xl focus:ring-2 focus:ring-orange-500 font-bold">
                            <option value="">Chọn loại</option>
                            <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="text-[10px] font-black uppercase text-slate-400 ml-4 mb-2 block">Mô tả ngắn</label>
                    <textarea v-model="form.description" rows="3" class="w-full bg-slate-50 border-none p-4 rounded-2xl focus:ring-2 focus:ring-orange-500 font-bold"></textarea>
                </div>

                <div>
                    <label class="text-[10px] font-black uppercase text-slate-400 ml-4 mb-2 block">Hình ảnh sản phẩm</label>
                    <input type="file" @change="handleFile" class="text-xs font-bold text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-[10px] file:font-black file:uppercase file:bg-orange-50 file:text-orange-700">
                </div>
            </div>

            <div class="flex gap-3 mt-10">
                <button @click="showModal = false" class="flex-1 bg-slate-100 text-slate-500 py-4 rounded-2xl font-black uppercase text-[10px] tracking-widest">Đóng</button>
                <button @click="saveProduct" :disabled="isSubmitting"
                        class="flex-[2] bg-orange-600 text-white py-4 rounded-2xl font-black uppercase text-[10px] tracking-widest shadow-lg shadow-orange-100">
                    {{ isSubmitting ? 'Đang lưu...' : 'Xác nhận lưu' }}
                </button>
            </div>
        </div>
    </div>
  </div>
</template>