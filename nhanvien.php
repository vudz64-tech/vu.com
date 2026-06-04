<?php
session_start();
// BẢO VỆ TRANG: Chỉ nhân viên hoặc quản lý mới được vào
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['staff', 'admin'])) {
    header("Location: index.php");
    exit();
}
require_once 'config/db.php';

$sql = "SELECT id, name, category, price, stock, image FROM products WHERE is_active = 1";
$result = $conn->query($sql);
$products = [];

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $row['price'] = (int)$row['price'];
        $row['stock'] = (int)$row['stock'];
        $row['cat'] = $row['category'];
        $row['id'] = (string)$row['id'];
        $row['image_url'] = !empty($row['image']) ? $row['image'] : '🍔';
        $products[] = $row;
    }
}
$json_products = json_encode($products);
?>
<!doctype html>
<html lang="vi">
 <head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Jollibee - POS Thu Ngân</title>
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
  <script src="https://cdn.jsdelivr.net/npm/lucide@0.263.0/dist/umd/lucide.min.js"></script>
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #fffbf5; overflow: hidden; }
    .jollibee-gradient { background: linear-gradient(135deg, #E31C23 0%, #FFD700 50%, #E31C23 100%); }
    .pos-scroll::-webkit-scrollbar { width: 6px; height: 6px; }
    .pos-scroll::-webkit-scrollbar-thumb { background-color: #fca5a5; border-radius: 10px; }
    .pos-scroll::-webkit-scrollbar-track { background-color: transparent; }
    .fade-in { animation: fadeIn 0.3s ease-out; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
  </style>
 </head>
 <body class="h-screen w-screen flex flex-col">
  
  <header class="bg-[#E31C23] text-white px-6 py-3 flex items-center justify-between shadow-md z-10 shrink-0">
   <div class="flex items-center gap-3">
    <span class="text-3xl">🐔</span>
    <div>
        <h1 class="text-xl font-black tracking-wide">JOLLIBEE POS</h1>
        <p class="text-[11px] font-medium opacity-80 uppercase tracking-wider">Hệ thống thu ngân</p>
    </div>
   </div>
   <div class="flex items-center gap-4">
    <div class="bg-black/20 px-4 py-1.5 rounded-full flex items-center gap-2">
        <i data-lucide="clock" class="w-4 h-4"></i>
        <span id="timeDisplay" class="font-bold text-sm">--:--</span>
    </div>
    <div class="w-px h-6 bg-white/30"></div>
    <div class="flex items-center gap-2">
        <div class="text-right">
            <p class="text-sm font-bold"><?php echo $_SESSION['name'] ?? 'Nhân viên'; ?></p>
            <p class="text-[10px] opacity-80 uppercase"><?php echo $_SESSION['role'] === 'admin' ? 'Quản lý' : 'Staff'; ?></p>
        </div>
        <div class="w-10 h-10 bg-white text-red-600 rounded-full flex items-center justify-center font-bold shadow-sm">👤</div>
    </div>
    <div class="w-px h-6 bg-white/30"></div>
    <button onclick="showOrders()" class="bg-yellow-400 hover:bg-yellow-500 text-red-800 px-4 py-2 rounded-xl font-bold text-sm flex items-center gap-2 transition shadow-sm">
        <i data-lucide="clipboard-list" class="w-4 h-4"></i> Đơn Hàng
    </button>
    <button onclick="handleLogout()" class="bg-red-700 hover:bg-red-800 border border-red-500 px-4 py-2 rounded-xl font-bold text-sm flex items-center gap-2 transition">
        <i data-lucide="log-out" class="w-4 h-4"></i> Thoát
    </button>
   </div>
  </header>

  <main class="flex-1 flex overflow-hidden p-4 gap-4">
   <section class="flex-1 flex flex-col bg-white rounded-2xl shadow-sm border border-red-100 overflow-hidden">
    <div class="bg-red-50/50 p-4 border-b border-red-100 flex gap-3 overflow-x-auto pos-scroll shrink-0">
     <button class="cat-btn active px-5 py-2 rounded-full font-bold text-sm bg-red-600 text-white shadow-md" onclick="filterCategory(this, 'all')">🍽️ Tất Cả</button> 
     <button class="cat-btn px-5 py-2 rounded-full font-bold text-sm bg-white text-gray-600 border border-gray-200 hover:border-red-300" onclick="filterCategory(this, 'ga-ran')">🍗 Gà Rán</button> 
     <button class="cat-btn px-5 py-2 rounded-full font-bold text-sm bg-white text-gray-600 border border-gray-200 hover:border-red-300" onclick="filterCategory(this, 'combo')">📦 Combo</button> 
     <button class="cat-btn px-5 py-2 rounded-full font-bold text-sm bg-white text-gray-600 border border-gray-200 hover:border-red-300" onclick="filterCategory(this, 'my-y')">🍝 Mỳ Ý</button> 
     <button class="cat-btn px-5 py-2 rounded-full font-bold text-sm bg-white text-gray-600 border border-gray-200 hover:border-red-300" onclick="filterCategory(this, 'trang-mieng')">🍰 Tráng Miệng</button>
    </div>
    
    <div class="flex-1 overflow-y-auto pos-scroll p-4 bg-gray-50/50">
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4" id="productsGrid"></div>
    </div>
   </section>

   <section class="w-[360px] flex flex-col bg-white rounded-2xl shadow-md border-2 border-red-100 overflow-hidden shrink-0">
    <div class="bg-red-50 p-4 border-b border-red-100 flex items-center gap-2">
        <i data-lucide="shopping-cart" class="text-red-600"></i>
        <h2 class="font-black text-red-800 text-lg">Giỏ Hàng Đang Tạo</h2>
    </div>
    <div class="flex-1 overflow-y-auto pos-scroll p-4" id="cartItems"></div>
    
    <div class="bg-gray-50 p-4 border-t border-gray-200 space-y-3 shrink-0">
     <div class="flex justify-between items-center text-sm font-semibold text-gray-600">
      <span>Tạm tính:</span> <span id="subtotal">0₫</span>
     </div>
     <div class="flex justify-between items-center text-sm font-semibold text-gray-600">
      <span>Giảm giá (₫):</span> 
      <input type="number" id="discountInput" min="0" value="0" class="w-24 px-2 py-1 border border-gray-300 rounded-lg text-right" onchange="updateTotal()" onkeyup="updateTotal()">
     </div>
     <div class="pt-3 border-t border-gray-200 flex justify-between items-center">
      <span class="font-bold text-gray-800">TỔNG CỘNG:</span> <span id="totalDisplay" class="text-2xl font-black text-red-600">0₫</span>
     </div>
     <div class="flex gap-2 pt-2">
      <button class="px-4 py-3 bg-white border-2 border-gray-200 text-gray-600 font-bold rounded-xl hover:bg-gray-100" onclick="clearCart()">Xóa</button> 
      <button class="flex-1 jollibee-gradient text-white font-black text-lg py-3 rounded-xl shadow-md hover:shadow-lg active:scale-95 transition" onclick="checkout()">Thanh Toán</button>
     </div>
    </div>
   </section>
  </main>

  <div id="paymentModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 hidden fade-in">
   <div class="bg-white rounded-3xl w-full max-w-md overflow-hidden shadow-2xl">
    <div class="bg-red-600 text-white px-6 py-4 flex justify-between items-center">
     <h3 class="font-black text-lg flex items-center gap-2"><i data-lucide="credit-card"></i> Xác Nhận Thanh Toán</h3>
     <button onclick="closePayment()"><i data-lucide="x"></i></button>
    </div>
    <div class="p-6 space-y-5">
        <div class="bg-red-50 border-2 border-red-100 p-4 rounded-2xl text-center">
            <p class="text-sm font-bold text-red-800">SỐ TIỀN CẦN THU</p>
            <p class="text-4xl font-black text-red-600" id="paymentTotal">0₫</p>
        </div>
        <div class="space-y-3">
            <input type="text" id="customerName" placeholder="Tên khách hàng" class="w-full px-4 py-3 border border-gray-300 rounded-xl"> 
            <input type="tel" id="customerPhone" placeholder="Số điện thoại" class="w-full px-4 py-3 border border-gray-300 rounded-xl">
            <input type="text" id="orderTable" placeholder="Số bàn (VD: Bàn 12)" class="w-full px-4 py-3 border border-gray-300 rounded-xl">
        </div>
        <button onclick="processPayment()" class="w-full jollibee-gradient text-white font-black text-xl py-4 rounded-xl shadow-lg active:scale-95 transition">XÁC NHẬN HOÀN TẤT</button>
    </div>
   </div>
  </div>

  <div id="ordersModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 hidden fade-in">
   <div class="bg-white rounded-3xl w-full max-w-4xl max-h-[85vh] flex flex-col overflow-hidden shadow-2xl">
    <div class="bg-gray-100 px-6 py-4 flex justify-between items-center border-b">
     <h3 class="font-black text-xl text-gray-800">📋 Quản lý Đơn Hàng (POS)</h3>
     <button onclick="closeOrders()"><i data-lucide="x"></i></button>
    </div>
    <div class="p-6 flex-1 overflow-y-auto pos-scroll bg-gray-50" id="ordersList"></div>
   </div>
  </div>
  
  <script>
    const products = <?php echo $json_products; ?>;
    let cart = [];
    let orders = [];

    function renderProducts(category) {
      const grid = document.getElementById('productsGrid');
      const filtered = category === 'all' ? products : products.filter(p => p.cat === category);
      
      grid.innerHTML = filtered.map(p => `
        <div class="bg-white rounded-2xl p-4 shadow-sm border-2 border-transparent hover:border-red-400 hover:shadow-md cursor-pointer transition flex flex-col items-center text-center group" onclick="addToCart('${p.id}')">
          <div class="w-20 h-20 mb-3 flex items-center justify-center overflow-hidden rounded-xl">
             ${p.image_url.startsWith('http') 
                ? `<img src="${p.image_url}" class="w-full h-full object-contain transform group-hover:scale-110 transition" onerror="this.src='https://placehold.co/100x100?text=Food'">` 
                : `<span class="text-5xl transform group-hover:scale-110 transition">${p.image_url}</span>`
             }
          </div>
          <div class="font-bold text-gray-800 text-sm mb-1 line-clamp-2 h-10">${p.name}</div>
          <div class="font-black text-red-600 text-lg">${(p.price / 1000).toFixed(0)}K₫</div>
          <div class="text-[10px] text-gray-400 font-semibold mt-1 bg-gray-100 px-2 py-0.5 rounded-full">Kho: ${p.stock}</div>
        </div>
      `).join('');
    }

    function filterCategory(btn, cat) {
      document.querySelectorAll('.cat-btn').forEach(b => {
          b.classList.remove('bg-red-600', 'text-white', 'shadow-md');
          b.classList.add('bg-white', 'text-gray-600');
      });
      btn.classList.remove('bg-white', 'text-gray-600');
      btn.classList.add('bg-red-600', 'text-white', 'shadow-md');
      renderProducts(cat);
    }

    function addToCart(id) {
      const prod = products.find(p => p.id === id);
      const existing = cart.find(c => c.id === id);
      if (existing) existing.qty++;
      else cart.push({ ...prod, qty: 1 });
      renderCart();
    }

    function renderCart() {
      const container = document.getElementById('cartItems');
      if (cart.length === 0) {
        container.innerHTML = `<div class="h-full flex flex-col items-center justify-center text-gray-400 opacity-60"><i data-lucide="shopping-basket" class="w-16 h-16 mb-2"></i><p class="font-bold">Chưa có món nào</p></div>`;
      } else {
        container.innerHTML = cart.map((item, idx) => `
          <div class="bg-white border-2 border-red-50 rounded-xl p-3 mb-3 shadow-sm hover:border-red-200 transition">
            <div class="flex justify-between items-start mb-2">
                <div class="font-bold text-gray-800 text-sm leading-tight pr-2">${item.name}</div>
                <button onclick="removeCart(${idx})" class="text-red-400 hover:text-red-600"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
            </div>
            <div class="flex justify-between items-center">
              <div class="flex items-center gap-1 bg-gray-100 rounded-lg p-1">
                <button class="w-7 h-7 bg-white rounded-md font-bold" onclick="changeQty(${idx}, -1)">−</button>
                <span class="w-8 text-center font-bold text-sm">${item.qty}</span>
                <button class="w-7 h-7 bg-white rounded-md font-bold" onclick="changeQty(${idx}, 1)">+</button>
              </div>
              <div class="font-black text-red-600 text-sm">${((item.price * item.qty) / 1000).toFixed(0)}K₫</div>
            </div>
          </div>
        `).join('');
      }
      lucide.createIcons();
      updateTotal();
    }

    function changeQty(idx, delta) {
      cart[idx].qty += delta;
      if (cart[idx].qty <= 0) cart.splice(idx, 1);
      renderCart();
    }

    function removeCart(idx) { cart.splice(idx, 1); renderCart(); }

    function updateTotal() {
      const subtotal = cart.reduce((sum, item) => sum + item.price * item.qty, 0);
      const discount = parseInt(document.getElementById('discountInput').value) || 0;
      const total = Math.max(0, subtotal - discount);
      document.getElementById('subtotal').textContent = subtotal.toLocaleString() + '₫';
      document.getElementById('totalDisplay').textContent = total.toLocaleString() + '₫';
      document.getElementById('paymentTotal').textContent = total.toLocaleString() + '₫';
    }

    function clearCart() { if (cart.length > 0 && confirm('Xóa giỏ hàng?')) { cart = []; renderCart(); } }

    function checkout() { if (!cart.length) return showNotification('Giỏ hàng trống!'); document.getElementById('paymentModal').classList.remove('hidden'); }

    // ĐÃ CẬP NHẬT: Gửi thêm table_number lên API
    async function processPayment() {
      const name = document.getElementById('customerName').value.trim() || 'Khách Tại Quầy';
      const phone = document.getElementById('customerPhone').value.trim() || '';
      const table = document.getElementById('orderTable').value.trim() || 'Mang về'; // Lấy số bàn

      const subtotal = cart.reduce((sum, item) => sum + item.price * item.qty, 0);
      const discount = parseInt(document.getElementById('discountInput').value) || 0;
      const total = Math.max(0, subtotal - discount);

      showNotification('⏳ Đang lưu hóa đơn...');
      try {
          const checkoutCart = cart.map(item => ({ id: item.id, name: item.name, price: item.price, quantity: item.qty, selectedOption: 'Không' }));
          const response = await fetch('api/checkout.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ name: name, phone: phone, total: total, cart: checkoutCart, table_number: table }) // Truyền số bàn
          });
          const result = await response.json();
          if(result.status === 'success') {
              showNotification('✅ Đã thanh toán hóa đơn: ' + result.order_id);
              closePayment();
              cart = [];
              document.getElementById('orderTable').value = '';
              renderCart();
              fetchRealtimeOrders();
          } else { showNotification('❌ Lỗi: ' + result.message); }
      } catch(e) { showNotification('❌ Lỗi kết nối Server'); }
    }

    async function fetchRealtimeOrders() {
        try {
            const response = await fetch('api/get_orders.php');
            const result = await response.json();
            if (result.status === 'success') {
                orders = result.data;
                if (!document.getElementById('ordersModal').classList.contains('hidden')) renderOrdersList();
            }
        } catch (error) { console.log("Lỗi đồng bộ:", error); }
    }

    function showOrders() { document.getElementById('ordersModal').classList.remove('hidden'); renderOrdersList(); }

    function renderOrdersList() {
      const list = document.getElementById('ordersList');
      if (!orders.length) {
        list.innerHTML = '<div class="text-center text-gray-400 py-10 font-bold">Không có đơn hàng</div>';
      } else {
        list.innerHTML = orders.map(o => {
          const isCompleted = o.order_status === 'completed';
          const statusBg = isCompleted ? 'bg-green-100 text-green-700' : 'bg-orange-100 text-orange-700';
          return `
            <div class="bg-white p-4 rounded-2xl border-2 border-gray-100 mb-4 shadow-sm">
              <div class="flex justify-between items-start mb-3 border-b pb-3">
                <div class="font-black text-gray-800 text-lg">
                    #${String(o.id).slice(-6)} 
                    <span class="text-red-600 ml-2">📍 ${o.table_number || 'Mang về'}</span>
                    <span class="text-sm font-semibold text-gray-500 ml-2">👤 ${o.customer_name}</span>
                </div>
                <div class="px-3 py-1 rounded-full ${statusBg} text-xs font-bold uppercase">${isCompleted ? 'Đã thanh toán' : 'Chờ xử lý'}</div>
              </div>
              <div class="text-sm text-gray-700 font-medium mb-3">🛒 ${o.order_items || 'Sản phẩm lỗi'}</div>
              <div class="flex justify-between items-center"><div class="text-xs font-bold text-blue-600 bg-blue-50 px-2 py-1 rounded-md">Tiền mặt</div><div class="font-black text-red-600 text-lg">${(o.total_amount).toLocaleString()}₫</div></div>
            </div>
          `;
        }).join('');
      }
    }

    function closePayment() { document.getElementById('paymentModal').classList.add('hidden'); }
    function closeOrders() { document.getElementById('ordersModal').classList.add('hidden'); }

   async function handleLogout() { 
        if (confirm('Thoát hệ thống?')) { 
            await fetch('api/logout.php'); 
            localStorage.clear(); // Khóa sổ bộ nhớ
            // Gắn thêm ?action=login để ép nó mở form đăng nhập
            window.location.href = 'index.php?action=login'; 
        } 
    }

    function showNotification(msg) {
      const n = document.createElement('div');
      n.className = 'fixed top-4 right-4 bg-gray-800 text-white px-6 py-3 rounded-xl shadow-2xl z-[100] font-bold text-sm flex items-center gap-2 fade-in border-l-4 border-red-500';
      n.innerHTML = msg;
      document.body.appendChild(n);
      setTimeout(() => { n.style.opacity = '0'; setTimeout(() => n.remove(), 300); }, 2500);
    }

    function updateTime() { document.getElementById('timeDisplay').textContent = new Date().toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' }); }

    renderProducts('all');
    renderCart();
    updateTime();
    setInterval(updateTime, 1000);
    lucide.createIcons();
    fetchRealtimeOrders();
    setInterval(fetchRealtimeOrders, 5000);
  </script>
 </body>
</html>