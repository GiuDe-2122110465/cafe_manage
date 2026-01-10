import { createRouter, createWebHistory } from 'vue-router'

const routes = [
  // --- USER/CUSTOMER ROUTES (Giao diện khách hàng) ---
  {
    path: '/',
    redirect: '/menu/table/1' // Cập nhật redirect về quầy như bạn muốn
  },
  {
    path: '/menu/table/:id',
    name: 'CustomerMenu',
    component: () => import('../views/CustomerMenu.vue')
  },
  {
  path: '/menu/table/:id/orders',
  name: 'orders',
  component: () => import('../views/Order.vue')
},
  {
    path: '/menu/table/:id/cart',
    name: 'CartView',
    component: () => import('../views/CartView.vue')
  },
  
  // ĐƯA TRANG SUCCESS RA NGOÀI NÀY ĐỂ KHÔNG BỊ DÍNH LAYOUT NHÂN VIÊN
  {
    path: '/menu/table/:id/success',
    name: 'OrderSuccess',
    component: () => import('../views/SuccessView.vue')
  },

  // --- LOGIN ---
  {
    path: '/login',
    name: 'Login',
    component: () => import('../views/Login.vue')
  },

  // --- ADMIN SYSTEM (Layout có Sidebar dành cho Admin) ---
{
  path: '/admin',
  component: () => import('../layouts/AdminLayout.vue'),
  beforeEnter: (to, from, next) => {
    const role = localStorage.getItem('USER_ROLE');
    if (role === 'admin') next();
    else next('/login');
  },
  children: [
    {
      path: '',
      redirect: { name: 'AdminDashboard' }
    },
   
    {
      path: 'products',
      name: 'AdminProducts',
      component: () => import('../views/admin/ProductManager.vue')
    },
    {
      path: 'orders',
      name: 'AdminOrders',
      component: () => import('../views/admin/OrderHistory.vue')
    },
    // --- CẬP NHẬT PHẦN REPORT TẠI ĐÂY ---
    {
      path: 'Review',
      name: 'AdminReport',
      // Chuyển hướng mặc định về trang khách hàng khi bấm vào route cha
      redirect: { name: 'AdminReportCustomer' }, 
      children: [
        {
          path: 'customer',
          name: 'AdminReportCustomer',
          component: () => import('../views/admin/Review/Customer.vue')
        },
        {
          path: 'staff',
          name: 'AdminReportInternal',
          component: () => import('../views/admin/Review/Staff.vue')
        }
      ]
    },
    // ----------------------------------
    {
      path: 'shift', // Khuyên dùng chữ thường cho đồng nhất: 'shift'
      name: 'AdminShift',
      component: () => import('../views/admin/Shift.vue')
    },
    {
      path: 'staff',
      name: 'AdminStaff',
      component: () => import('../views/admin/Staff.vue')
    },
    {
      path: 'table',
      name: 'AdminTable',
      component: () => import('../views/admin/Table.vue')
    },
    {
      path: 'category',
      name: 'AdminCategory',
      component: () => import('../views/admin/Category.vue')
    }
  ]
},

  // --- STAFF SYSTEM (Layout có Sidebar dành cho Nhân viên) ---
  {
    path: '/staff',
    component: () => import('../layouts/StaffLayout.vue'),
    beforeEnter: (to, from, next) => {
      const role = localStorage.getItem('USER_ROLE');
      if (role === 'staff' || role === 'cashier' || role === 'admin') next();
      else next('/login');
    },
    children: [
      {
        path: '',
        redirect: to => {
          const role = localStorage.getItem('USER_ROLE');
          return role === 'cashier' ? '/staff/orders' : '/staff/shifts';
        }
      },
      // --- NHÓM CHỨC NĂNG FULL (Chỉ Cashier/Admin) ---
      {
        path: 'orders',
        name: 'StaffOrders',
        component: () => import('../views/staff/StaffDashboard.vue'),
        beforeEnter: (to, from, next) => {
          const role = localStorage.getItem('USER_ROLE');
          (role === 'cashier' || role === 'admin') ? next() : next('/staff/shifts');
        }
      },
      {
        path: 'tables',
        name: 'StaffTables',
        component: () => import('../views/staff/StaffTables.vue'),
        beforeEnter: (to, from, next) => {
          const role = localStorage.getItem('USER_ROLE');
          (role === 'cashier' || role === 'admin') ? next() : next('/staff/shifts');
        }
      },
      {
        path: 'HistoryOrder',
        name: 'HistoryOrder',
        component: () => import('../views/staff/OrderHistory.vue'),
        beforeEnter: (to, from, next) => {
          const role = localStorage.getItem('USER_ROLE');
          (role === 'cashier' || role === 'admin') ? next() : next('/staff/shifts');
        }
      },
      // --- NHÓM CHỨC NĂNG CHUNG (Cả Staff và Cashier) ---
      {
        path: 'shifts',
        name: 'StaffShifts',
        component: () => import('../views/staff/StaffShifts.vue')
      },
      {
        path: 'shiftsRegister',
        name: 'ShiftsRegister',
        component: () => import('../views/staff/ShiftRegister.vue')
      },
      {
        path: 'review',
        name: 'StaffReview',
        component: () => import('../views/staff/StaffReview.vue')
      },
      {
        path: 'UpdateProfile',
        name: 'UpdateProfile',
        component: () => import('../views/staff/UpdateProfile.vue')
      }
    ]
  }
]


const router = createRouter({
  history: createWebHistory(),
  routes
})

export default router