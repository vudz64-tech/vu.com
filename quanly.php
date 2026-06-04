<?php
session_start();
// BẢO VỆ TRANG: Chỉ Admin mới được vào
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}
require_once 'config/db.php';

// 1. Lấy dữ liệu sản phẩm (Xử lý thông minh Image vs Icon)
$products = [];
$res_prod = $conn->query("SELECT * FROM products WHERE is_active = 1");
if ($res_prod && $res_prod->num_rows > 0) {
   while($row = $res_prod->fetch_assoc()) {
    $row['price'] = (int)$row['price'];
    $row['stock'] = (int)$row['stock'];
    
    if (isset($row['image']) && !empty($row['image'])) {
        $row['image'] = $row['image']; 
    } elseif (isset($row['icon']) && !empty($row['icon'])) {
        $row['image'] = $row['icon'];
    } else {
        $row['image'] = '🍔'; // Mặc định
    }
    $products[] = $row;
   }
}

// 2. Lấy dữ liệu đơn hàng (JOIN để lấy tên/sđt khách hàng)
$orders = [];
$sql_orders = "SELECT o.*, u.name as customer_name, u.phone as customer_phone 
               FROM orders o 
               LEFT JOIN users u ON o.user_id = u.id 
               ORDER BY o.created_at DESC";
$res_orders = $conn->query($sql_orders);

if ($res_orders && $res_orders->num_rows > 0) {
    while($row = $res_orders->fetch_assoc()) {
        $row['order_status'] = $row['status']; // Đồng bộ key cho JS
        $row['order_date'] = $row['created_at'];
        $row['total_amount'] = (int)$row['total_amount'];
        $orders[] = $row;
    }
}

// 3. Lấy dữ liệu tài khoản nội bộ
$accounts = [];
$res_users = $conn->query("SELECT * FROM users");
if ($res_users && $res_users->num_rows > 0) {
    while($row = $res_users->fetch_assoc()) {
        $row['username'] = $row['name'];
        $row['account_status'] = $row['status'];
        unset($row['password']); 
        $accounts[] = $row;
    }
}

// 4. LẤY DỮ LIỆU BIỂU ĐỒ TỔNG ĐƠN HÀNG (7 ngày gần nhất)
$chart_labels = [];
$chart_order_counts = [];
$chart_revenue_data = []; // Mảng mới chứa doanh thu

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $chart_labels[] = date('d/m', strtotime($date));
    
    // Đếm số lượng đơn
    $res_orders = $conn->query("SELECT COUNT(*) as total FROM orders WHERE DATE(created_at) = '$date'");
    $chart_order_counts[] = $res_orders ? (int)$res_orders->fetch_assoc()['total'] : 0;
    
    // Tính tổng doanh thu (CHỈ TÍNH ĐƠN ĐÃ HOÀN THÀNH)
    $res_revenue = $conn->query("SELECT SUM(total_amount) as revenue FROM orders WHERE DATE(created_at) = '$date' AND status = 'completed'");
    $revenue = 0;
    if ($res_revenue) {
        $row = $res_revenue->fetch_assoc();
        $revenue = $row['revenue'] ? (int)$row['revenue'] : 0;
    }
    $chart_revenue_data[] = $revenue;
}
?>
<!doctype html>
<html lang="vi">
<head>
 <meta charset="UTF-8">
 <meta name="viewport" content="width=device-width, initial-scale=1.0">
 <title>Jollibee - Admin Dashboard</title>
 <script src="https://cdn.tailwindcss.com/3.4.17"></script>
 <script src="https://cdn.jsdelivr.net/npm/lucide@0.263.0/dist/umd/lucide.min.js"></script>
 <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
 <style>
   * { margin: 0; padding: 0; box-sizing: border-box; }
   body { font-family: 'Segoe UI', sans-serif; background: #b7190e; }
   .sidebar { width: 260px; background: #0f172a; border-right: 1px solid #1e293b; }
   .sidebar-item { transition: all 0.2s ease; color: #94a3b8; border-left: 4px solid transparent; cursor: pointer; }
   .sidebar-item.active { background: linear-gradient(90deg, rgba(227, 28, 35, 0.1) 0%, transparent 100%); color: #E31C23; border-left: 4px solid #E31C23; }
   .sidebar-item:hover:not(.active) { background: #1e293b; color: #1f7ddb; }
   .admin-card { background: white; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); border: 1px solid #e2e8f0; }
   .admin-table th { background: #6b3684; color: #475569; font-weight: 600; text-transform: uppercase; font-size: 0.75rem; padding: 1rem; }
   .admin-table td { color: #1e293b; border-bottom: 1px solid #f1f5f9; padding: 1rem; }
   .modal-overlay { background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); }
 </style>
</head>
<body class="h-screen w-screen flex overflow-hidden">

 <?php include 'includes/sidebar.php'; ?>
 
 <div class="flex-1 flex flex-col h-full overflow-hidden">
  <header class="bg-white h-16 border-b flex items-center justify-between px-8 shrink-0 shadow-sm z-20">
   <h2 id="pageTitle" class="text-xl font-bold text-gray-800">Tổng quan</h2>
   <div class="flex items-center gap-4">
     <button onclick="openModal('exportModal')" class="flex items-center gap-2 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 px-4 py-2 rounded-xl font-bold text-sm transition">
          <i data-lucide="download" class="w-4 h-4"></i> Xuất báo cáo
      </button>
      <div class="flex items-center gap-3 border-l pl-4">
        <div class="text-right">
          <p class="text-sm font-bold text-gray-800"><?php echo $_SESSION['name']; ?></p>
          <p class="text-xs text-gray-500">Quản trị viên</p>
        </div>
        <div class="relative group">
            <div class="w-10 h-10 bg-red-600 rounded-full flex items-center justify-center text-white font-bold cursor-pointer">AD</div>
            <div class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-xl border hidden group-hover:block overflow-hidden">
                <button onclick="handleLogout()" class="w-full text-left px-4 py-3 text-sm text-red-600 font-bold hover:bg-red-50 flex items-center gap-2">
                    <i data-lucide="log-out" class="w-4 h-4"></i> Đăng xuất
                </button>
            </div>
        </div>
      </div>
   </div>
  </header>
  
  <main class="flex-1 overflow-y-auto p-8 bg-[#f8fafc]">
   
   <div id="dashboardScreen" class="space-y-6">
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
       <div class="admin-card p-6 border-l-4 border-blue-500"><p class="text-gray-500 text-xs font-bold uppercase">Doanh thu hôm nay</p><h3 id="todayRevenue" class="text-2xl font-black mt-1">0₫</h3></div>
       <div class="admin-card p-6 border-l-4 border-green-500"><p class="text-gray-500 text-xs font-bold uppercase">Đơn hàng mới</p><h3 id="todayOrders" class="text-2xl font-black mt-1">0</h3></div>
       <div class="admin-card p-6 border-l-4 border-orange-500"><p class="text-gray-500 text-xs font-bold uppercase">Chờ xử lý</p><h3 id="pendingOrders" class="text-2xl font-black mt-1">0</h3></div>
       <div class="admin-card p-6 border-l-4 border-red-500"><p class="text-gray-500 text-xs font-bold uppercase">Sắp hết hàng</p><h3 id="lowStockCount" class="text-2xl font-black mt-1">0</h3></div>
    </div>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
       <div class="admin-card p-6">
          <h3 class="font-bold text-gray-800 mb-4">Biểu đồ doanh thu</h3>
          <canvas id="revenueChartCanvas"></canvas>
       </div>
       <div class="admin-card p-6">
          <h3 class="font-bold text-gray-800 mb-4">Số lượng đơn hàng (7 ngày)</h3>
          <canvas id="orderChartCanvas"></canvas>
       </div>
    </div>
   </div>

   <div id="menuScreen" class="hidden space-y-6">
    <div class="flex justify-between items-center">
        <div>
            <h3 class="text-2xl font-bold text-gray-800">Quản Lý Thực Đơn</h3>
            <p class="text-sm text-gray-500">Cập nhật món ăn và giá bán</p>
        </div>
        <button onclick="openMenuModal('add')" class="bg-red-600 hover:bg-red-700 text-white px-5 py-2.5 rounded-xl font-bold shadow-md transition flex items-center gap-2">
            <i data-lucide="plus" class="w-5 h-5"></i> Thêm món mới
        </button>
    </div>
    <div class="admin-card overflow-hidden">
        <table class="w-full admin-table border-collapse text-left">
            <thead><tr><th>Món ăn</th><th>Danh mục</th><th class="text-right">Giá</th><th class="text-center">Kho</th><th class="text-center">Hành động</th></tr></thead>
            <tbody id="menuTableBody"></tbody>
        </table>
    </div>
   </div>

   <div id="inventoryScreen" class="hidden space-y-6">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center"><i data-lucide="package"></i></div>
            <div><p class="text-xs text-gray-400 font-bold uppercase">Tổng chủng loại</p><h4 class="text-xl font-black text-gray-800" id="totalSku">0</h4></div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 bg-orange-50 text-orange-600 rounded-xl flex items-center justify-center"><i data-lucide="alert-circle"></i></div>
            <div><p class="text-xs text-gray-400 font-bold uppercase">Sắp hết hàng</p><h4 class="text-xl font-black text-orange-600" id="lowStockSku">0</h4></div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 bg-red-50 text-red-600 rounded-xl flex items-center justify-center"><i data-lucide="octagon-alert"></i></div>
            <div><p class="text-xs text-gray-400 font-bold uppercase">Đã hết hàng</p><h4 class="text-xl font-black text-red-600" id="outOfStockSku">0</h4></div>
        </div>
    </div>
    <div class="admin-card overflow-hidden">
        <div class="p-4 border-b border-gray-50 flex justify-between items-center bg-gray-50/50">
            <h4 class="font-bold text-gray-700 flex items-center gap-2"><i data-lucide="list"></i> Danh sách tồn kho</h4>
            <span class="text-[10px] bg-gray-200 px-2 py-1 rounded text-gray-500 font-bold">Cập nhật: <?php echo date('H:i'); ?></span>
        </div>
        <table class="w-full admin-table border-collapse text-left">
            <thead>
                <tr class="text-gray-400 text-[11px] uppercase tracking-widest">
                    <th class="px-6 py-4">Sản phẩm</th><th class="px-6 py-4 text-center">Tồn kho hiện tại</th><th class="px-6 py-4 text-center">Trạng thái</th><th class="px-6 py-4 text-center">Thao tác</th>
                </tr>
            </thead>
            <tbody id="inventoryTableBody"></tbody>
        </table>
    </div>
   </div>

   <div id="accountsScreen" class="hidden space-y-6">
    <div class="flex justify-between items-center">
        <h3 class="text-2xl font-bold text-gray-800">Tài khoản Nội bộ</h3>
        <button onclick="openModal('accountModal')" class="bg-red-600 hover:bg-red-700 text-white px-5 py-2.5 rounded-xl font-bold shadow-md transition flex items-center gap-2">
            <i data-lucide="user-plus" class="w-5 h-5"></i> Thêm nhân sự
        </button>
    </div>
    <div class="admin-card overflow-hidden">
        <table class="w-full admin-table border-collapse text-left">
            <thead><tr><th>Họ tên nhân viên</th><th>Email đăng nhập</th><th class="text-center">Chức vụ</th><th class="text-center">Trạng thái</th><th class="text-center">Hành động</th></tr></thead>
            <tbody id="accountsTableBody"></tbody>
        </table>
    </div>
   </div>

   <div id="ordersScreen" class="hidden space-y-6">
    <div class="flex items-center justify-between">
     <div>
         <h3 class="text-2xl font-bold text-gray-800">Quản Lý Đơn Hàng</h3>
     </div>
     <div class="flex gap-2">
        <select id="orderStatusFilter" onchange="renderOrdersTable()" class="px-4 py-2 border-2 border-gray-100 rounded-xl text-sm font-bold outline-none focus:border-red-500 transition shadow-sm">
            <option value="all">🎯 Tất cả trạng thái</option>
            <option value="pending">⏳ Chờ xử lý</option>
            <option value="completed">✅ Hoàn thành</option>
            <option value="cancelled">❌ Đã hủy</option>
        </select>
     </div>
    </div>
    <div class="admin-card overflow-hidden">
     <table class="w-full text-left admin-table border-collapse">
      <thead><tr class="bg-gray-50"><th class="px-6 py-4">Mã Đơn</th><th class="px-6 py-4">Khách Hàng</th><th class="px-6 py-4">SĐT</th><th class="px-6 py-4 text-right">Tổng Tiền</th><th class="px-6 py-4 text-center">Trạng Thái</th><th class="px-6 py-4 text-center">Hành Động</th></tr></thead>
      <tbody id="ordersTableBody"></tbody>
     </table>
    </div>
   </div>
  </main>
 </div>

 <div id="menuModal" class="fixed inset-0 z-50 hidden flex items-center justify-center modal-overlay opacity-0 transition-all duration-300">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden transform scale-95 transition-all duration-300">
        <div class="bg-gray-50 px-6 py-4 border-b flex justify-between items-center">
            <h3 id="menuModalTitle" class="font-bold text-lg text-gray-800">Cập nhật món ăn</h3>
            <button onclick="closeModal('menuModal')" class="text-gray-400 hover:text-red-500"><i data-lucide="x"></i></button>
        </div>
        <div class="p-6 space-y-4">
            <div><label class="block text-sm font-bold text-gray-700 mb-1">Tên món ăn</label><input type="text" id="menuName" class="w-full px-4 py-2 border-2 border-gray-100 rounded-lg focus:border-blue-500 outline-none transition" placeholder="Ví dụ: Gà rán 1 miếng"></div>
            <div><label class="block text-sm font-bold text-gray-700 mb-1">Danh mục</label><select id="menuCategory" class="w-full px-4 py-2 border-2 border-gray-100 rounded-lg focus:border-blue-500 outline-none transition"><option value="ga-ran">Gà rán</option><option value="my-y">Mỳ Ý</option><option value="combo">Combo</option><option value="trang-mieng">Tráng miệng</option></select></div>
            <div><label class="block text-sm font-bold text-gray-700 mb-1">Link hình ảnh (URL)</label><input type="text" id="menuImage" class="w-full px-4 py-2 border-2 border-gray-100 rounded-lg focus:border-blue-500 outline-none transition" placeholder="Dán link ảnh hoặc Icon"></div>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm font-bold text-gray-700 mb-1">Giá bán (₫)</label><input type="number" id="menuPrice" class="w-full px-4 py-2 border-2 border-gray-100 rounded-lg focus:border-blue-500 outline-none transition" placeholder="0"></div>
                <div><label class="block text-sm font-bold text-gray-700 mb-1">Số lượng tồn</label><input type="number" id="menuStock" class="w-full px-4 py-2 border-2 border-gray-100 rounded-lg focus:border-blue-500 outline-none transition" placeholder="10"></div>
            </div>
        </div>
        <div class="bg-gray-50 px-6 py-4 border-t flex justify-end gap-3">
            <button onclick="closeModal('menuModal')" class="px-5 py-2 text-sm font-bold text-gray-500 hover:text-gray-700">Hủy bỏ</button>
            <button onclick="submitMenu()" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-xl font-bold shadow-md transition">Lưu thay đổi</button>
        </div>
    </div>
 </div>

 <div id="inventoryModal" class="fixed inset-0 z-50 hidden flex items-center justify-center modal-overlay opacity-0 transition-all duration-300">
    <div class="bg-white rounded-3xl w-full max-w-sm overflow-hidden transform scale-95 transition-all p-8 shadow-2xl">
        <div class="text-center mb-6">
            <div class="w-16 h-16 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center mx-auto mb-4"><i data-lucide="package-plus" class="w-8 h-8"></i></div>
            <h3 class="font-black text-xl text-gray-800" id="invItemName">Sản phẩm</h3>
        </div>
        <div class="space-y-4">
            <div><label class="block text-center text-xs font-black text-gray-400 uppercase tracking-widest mb-2">Số lượng nhập thêm</label><input type="number" id="invQuantity" class="w-full px-4 py-4 border-2 border-blue-100 rounded-2xl text-center text-2xl font-black text-blue-600 focus:border-blue-500 outline-none transition" placeholder="+ 0"></div>
            <div class="flex gap-3">
                <button onclick="closeModal('inventoryModal')" class="flex-1 py-3 font-bold text-gray-400 hover:bg-gray-50 rounded-xl transition">Đóng</button>
                <button onclick="submitInventory()" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-black shadow-lg shadow-blue-200 transition">XÁC NHẬN</button>
            </div>
        </div>
    </div>
 </div>

 <div id="accountModal" class="fixed inset-0 z-50 hidden flex items-center justify-center modal-overlay opacity-0 transition-all duration-300">
    <div class="bg-white rounded-2xl w-full max-w-md p-8 shadow-2xl">
        <h3 class="font-black text-2xl text-gray-800 mb-6 flex items-center gap-3"><i data-lucide="shield-check" class="text-blue-600"></i> Thêm tài khoản</h3>
        <div class="space-y-4">
            <div><label class="block text-sm font-bold text-gray-700 mb-1">Họ và tên</label><input type="text" id="addUserName" class="w-full px-4 py-2 border-2 border-gray-100 rounded-xl outline-none focus:border-blue-500 transition"></div>
            <div><label class="block text-sm font-bold text-gray-700 mb-1">Email</label><input type="email" id="addUserEmail" class="w-full px-4 py-2 border-2 border-gray-100 rounded-xl outline-none focus:border-blue-500 transition"></div>
            <div><label class="block text-sm font-bold text-gray-700 mb-1">Mật khẩu</label><input type="password" id="addUserPass" class="w-full px-4 py-2 border-2 border-gray-100 rounded-xl outline-none focus:border-blue-500 transition"></div>
            <div><label class="block text-sm font-bold text-gray-700 mb-1">Phân quyền</label><select id="addUserRole" class="w-full px-4 py-2 border-2 border-gray-100 rounded-xl outline-none focus:border-blue-500 transition"><option value="staff">Nhân viên POS</option><option value="admin">Quản lý (Admin)</option></select></div>
        </div>
        <div class="flex justify-end gap-3 mt-8">
            <button onclick="closeModal('accountModal')" class="px-5 py-2 font-bold text-gray-400">Hủy</button>
            <button onclick="submitAddAccount()" class="bg-blue-600 text-white px-8 py-2 rounded-xl font-black shadow-lg transition">Tạo mới</button>
        </div>
    </div>
 </div>

 <div id="editAccountModal" class="fixed inset-0 z-50 hidden flex items-center justify-center modal-overlay opacity-0 transition-all duration-300">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-8 transform scale-95 transition-all">
        <div class="flex justify-between items-center mb-6">
            <h3 class="font-black text-2xl text-gray-800">Cập nhật nhân sự</h3>
            <button onclick="closeModal('editAccountModal')" class="text-gray-400 hover:text-red-500"><i data-lucide="x"></i></button>
        </div>
        <input type="hidden" id="editUserId">
        <div class="space-y-4">
            <div><label class="block text-sm font-bold text-gray-700 mb-1">Họ và tên</label>
                <input type="text" id="editUserName" class="w-full px-4 py-2 border-2 border-gray-100 rounded-xl focus:border-blue-500 outline-none"></div>
            
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm font-bold text-gray-700 mb-1">Vai trò</label>
                    <select id="editUserRole" class="w-full px-4 py-2 border-2 border-gray-100 rounded-xl focus:border-blue-500 outline-none">
                        <option value="staff">Nhân viên POS</option><option value="admin">Quản lý</option><option value="customer">Khách hàng</option>
                    </select>
                </div>
                <div><label class="block text-sm font-bold text-gray-700 mb-1">Trạng thái</label>
                    <select id="editUserStatus" class="w-full px-4 py-2 border-2 border-gray-100 rounded-xl focus:border-blue-500 outline-none">
                        <option value="active">🟢 Hoạt động</option><option value="locked">🔴 Khóa</option>
                    </select>
                </div>
            </div>

            <div><label class="block text-sm font-bold text-gray-700 mb-1">Mật khẩu mới (Để trống nếu giữ nguyên)</label>
                <input type="password" id="editUserPass" class="w-full px-4 py-2 border-2 border-gray-100 rounded-xl focus:border-blue-500 outline-none" placeholder="••••••••"></div>
        </div>
        <div class="flex gap-3 mt-8">
            <button onclick="closeModal('editAccountModal')" class="flex-1 py-3 font-bold text-gray-400">Hủy</button>
            <button onclick="submitEditAccount()" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-black shadow-lg transition">LƯU THAY ĐỔI</button>
        </div>
    </div>
 </div>

<script>
 let menuItems = <?php echo json_encode($products); ?>;
 let ordersList = <?php echo json_encode($orders); ?>;
 let accountsList = <?php echo json_encode($accounts); ?>;
 
 // Dữ liệu cho biểu đồ 7 ngày
 const orderChartLabels = <?php echo json_encode($chart_labels); ?>;
 const orderChartData = <?php echo json_encode($chart_order_counts); ?>;
 const revenueChartData = <?php echo json_encode($chart_revenue_data); ?>; // DÒNG MỚI THÊM
</script>
<script src="assets/js/admin.js?v=<?php echo time(); ?>"></script>
<div id="exportModal" class="fixed inset-0 z-50 hidden flex items-center justify-center modal-overlay opacity-0 transition-all duration-300">
    <div class="bg-white rounded-3xl w-full max-w-sm overflow-hidden transform scale-95 transition-all p-8 shadow-2xl">
        <div class="flex justify-between items-center mb-6">
            <h3 class="font-black text-xl text-gray-800">Chọn Kỳ Báo Cáo</h3>
            <button onclick="closeModal('exportModal')" class="text-gray-400 hover:text-red-500"><i data-lucide="x"></i></button>
        </div>
        <div class="space-y-3">
            <button onclick="downloadReport('today')" class="w-full text-left px-5 py-4 border-2 border-gray-100 rounded-xl font-bold text-gray-700 hover:border-red-500 hover:text-red-600 hover:bg-red-50 transition flex justify-between items-center group">
                Hôm nay <i data-lucide="download" class="w-4 h-4 opacity-0 group-hover:opacity-100 transition"></i>
            </button>
            <button onclick="downloadReport('week')" class="w-full text-left px-5 py-4 border-2 border-gray-100 rounded-xl font-bold text-gray-700 hover:border-red-500 hover:text-red-600 hover:bg-red-50 transition flex justify-between items-center group">
                7 Ngày qua <i data-lucide="download" class="w-4 h-4 opacity-0 group-hover:opacity-100 transition"></i>
            </button>
            <button onclick="downloadReport('month')" class="w-full text-left px-5 py-4 border-2 border-gray-100 rounded-xl font-bold text-gray-700 hover:border-red-500 hover:text-red-600 hover:bg-red-50 transition flex justify-between items-center group">
                Tháng này <i data-lucide="download" class="w-4 h-4 opacity-0 group-hover:opacity-100 transition"></i>
            </button>
            <button onclick="downloadReport('all')" class="w-full text-left px-5 py-4 border-2 border-gray-100 rounded-xl font-bold text-gray-700 hover:border-red-500 hover:text-red-600 hover:bg-red-50 transition flex justify-between items-center group">
                Tất cả thời gian <i data-lucide="download" class="w-4 h-4 opacity-0 group-hover:opacity-100 transition"></i>
            </button>
        </div>
    </div>
 </div>
</body>
</html>