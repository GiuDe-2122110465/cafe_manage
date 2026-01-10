import axios from 'axios';

const axiosClient = axios.create({
    baseURL: 'http://127.0.0.1:8000/api',
});

axiosClient.interceptors.request.use(config => {
    const token = localStorage.getItem('AUTH_TOKEN');
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    
    // BẮT BUỘC: Để Laravel luôn trả về JSON thay vì Redirect khi có lỗi
    config.headers['Accept'] = 'application/json';
    
    return config;
});

export default axiosClient;