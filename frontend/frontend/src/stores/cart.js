import { defineStore } from 'pinia';

export const useCartStore = defineStore('cart', {
  state: () => ({
    items: [],
    table_id: null,
    // Lưu danh sách đơn hàng đã đặt và đang chờ xử lý
    orders: [] 
  }),
  
  getters: {
    totalItems: (state) => state.items.reduce((sum, item) => sum + item.quantity, 0),
    totalPrice: (state) => state.items.reduce((sum, item) => sum + (item.price * item.quantity), 0),
    // Lấy các đơn hàng chưa hoàn thành
    pendingOrders: (state) => state.orders.filter(o => o.status !== 'completed')
  },

  actions: {
    setTable(id) {
      this.table_id = id;
    },
    
    // Thêm đơn hàng mới vào hàng chờ sau khi checkout thành công
    addOrder(order) {
      this.orders.push({
        id: order.id,
        status: order.status || 'pending', // pending, processing, completed
        items: [...this.items],
        createdAt: new Date()
      });
      this.clearCart();
    },

    // Cập nhật trạng thái đơn hàng (gọi khi API thông báo hoàn thành)
    updateOrderStatus(orderId, newStatus) {
      const index = this.orders.findIndex(o => o.id === orderId);
      if (index !== -1) {
        this.orders[index].status = newStatus;
      }
    },

    addToCart(product) {
      const index = this.items.findIndex(i => i.id === product.id);
      if (index !== -1) {
        this.items[index] = { ...this.items[index], quantity: this.items[index].quantity + 1 };
      } else {
        this.items.push({ 
          id: product.id, name: product.name, price: product.price, 
          image: product.image, quantity: 1 
        });
      }
    },

    increaseQty(id) {
      const index = this.items.findIndex(i => i.id === id);
      if (index !== -1) this.items[index] = { ...this.items[index], quantity: this.items[index].quantity + 1 };
    },

    decreaseQty(id) {
      const index = this.items.findIndex(i => i.id === id);
      if (index !== -1) {
        if (this.items[index].quantity > 1) {
          this.items[index] = { ...this.items[index], quantity: this.items[index].quantity - 1 };
        } else {
          this.items.splice(index, 1);
        }
      }
    },

    clearCart() {
      this.items = [];
      // Xóa bộ nhớ trình duyệt nếu có dùng persist
      localStorage.removeItem('cart_storage_key'); 
    },
  },
  persist: true 
});