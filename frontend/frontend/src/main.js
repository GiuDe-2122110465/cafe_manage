import { createApp } from 'vue'
import { createPinia } from 'pinia'
import piniaPluginPersistedstate from 'pinia-plugin-persistedstate' 
import App from './App.vue'
import router from './router'
import './style.css'

const app = createApp(App)

// Khởi tạo Pinia
const pinia = createPinia()

// Đăng ký Plugin lưu trữ dữ liệu bền vững (Persistence)
pinia.use(piniaPluginPersistedstate)

// SỬ DỤNG biến pinia đã có plugin (Bỏ dòng app.use(createPinia()) cũ)
app.use(pinia)
app.use(router)

app.mount('#app')
   //test momo:
// NGUYEN VAN A
// 9704 0000 0000 0018
// 03/07
// OTP

// test vnpay:
// (vnp_TmnCode): CGXZLS0Z
// (vnp_HashSecret): XNBCJFAKAZQSGTARRLGCHVZWCIOIGSHN
// Ngân hàng: NCB
// Số thẻ: 9704198526191432198
// Tên chủ thẻ:NGUYEN VAN A
// Ngày phát hành:07/15
// Mật khẩu OTP:123456