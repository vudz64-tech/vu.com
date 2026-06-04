let revChartInstance = null; 
let orderChartInstance = null; // Thêm biến cho biểu đồ thứ 2
let currentView = localStorage.getItem('adminCurrentTab') || 'dashboard';
let currentEditMenuId = null;
let currentInventoryId = null;

// --- 1. ĐIỀU HƯỚNG TAB ---
function switchView(view) {
    currentView = view;
    localStorage.setItem('adminCurrentTab', view);

    document.querySelectorAll('.sidebar-item').forEach(item => item.classList.remove('active'));
    
    const activeBtn = Array.from(document.querySelectorAll('.sidebar-item')).find(btn => 
        btn.getAttribute('onclick')?.includes(`'${view}'`)
    );
    if(activeBtn) activeBtn.classList.add('active');

    document.querySelectorAll('main > div[id$="Screen"]').forEach(s => s.classList.add('hidden'));
    const screens = { dashboard: 'dashboardScreen', orders: 'ordersScreen', menu: 'menuScreen', inventory: 'inventoryScreen', accounts: 'accountsScreen' };
    if(document.getElementById(screens[view])) document.getElementById(screens[view]).classList.remove('hidden');

    document.getElementById('pageTitle').textContent = { dashboard: 'Tổng quan', orders: 'Đơn hàng', menu: 'Thực đơn', inventory: 'Kho', accounts: 'Tài khoản' }[view] || 'Quản lý';

    if (view === 'orders') renderOrdersTable();
    if (view === 'dashboard') updateDashboard();
    if (view === 'menu') renderMenuTable();
    if (view === 'inventory') renderInventory();
    if (view === 'accounts') renderAccountsTable();
    
    lucide.createIcons();
}

// --- 2. TỔNG QUAN (DASHBOARD CÓ 2 BIỂU ĐỒ) ---
function updateDashboard() {
    const today = new Date().toISOString().split('T')[0];
    const lowStock = menuItems.filter(i => (i.stock || 0) < 5).length;
    const pending = ordersList.filter(o => o.order_status === 'pending').length;
    const todayOrders = ordersList.filter(o => o.order_date?.startsWith(today)).length;
    const todayRevenue = ordersList.filter(o => o.order_date?.startsWith(today) && o.order_status === 'completed').reduce((sum, o) => sum + (o.total_amount || 0), 0);

    document.getElementById('todayRevenue').textContent = todayRevenue.toLocaleString() + '₫';
    document.getElementById('todayOrders').textContent = todayOrders;
    document.getElementById('pendingOrders').textContent = pending;
    document.getElementById('lowStockCount').textContent = lowStock;

    // Biểu đồ 1: Doanh thu (Đường)
    const ctxRev = document.getElementById('revenueChartCanvas');
    if (ctxRev) {
        if (revChartInstance) revChartInstance.destroy();
        revChartInstance = new Chart(ctxRev, {
            type: 'line',
            data: { 
                // Thay thế nhãn và dữ liệu giả bằng biến từ PHP
                labels: typeof orderChartLabels !== 'undefined' ? orderChartLabels : ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'], 
                datasets: [{ 
                    label: 'Doanh Thu (VNĐ)', 
                    data: typeof revenueChartData !== 'undefined' ? revenueChartData : [0, 0, 0, 0, 0, 0, 0], 
                    borderColor: '#E31C23', tension: 0.3, fill: true, backgroundColor: 'rgba(227, 28, 35, 0.1)' 
                }] 
            },
            options: { responsive: true, plugins: { legend: { display: false } } }
        });
    }

    // Biểu đồ 2: Số lượng đơn hàng (Cột)
    const ctxOrder = document.getElementById('orderChartCanvas');
    if (ctxOrder) {
        if (orderChartInstance) orderChartInstance.destroy();
        orderChartInstance = new Chart(ctxOrder, {
            type: 'bar',
            data: {
                // Dữ liệu này được PHP bơm vào qua biến toàn cục orderChartLabels, orderChartData
                labels: typeof orderChartLabels !== 'undefined' ? orderChartLabels : ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'],
                datasets: [{ label: 'Số đơn hàng', data: typeof orderChartData !== 'undefined' ? orderChartData : [10, 15, 8, 20, 18, 25, 30], backgroundColor: '#10b981', borderRadius: 6 }]
            },
            options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
        });
    }
}

// --- 3. QUẢN LÝ ĐƠN HÀNG ---
function renderOrdersTable() {
    const tbody = document.getElementById('ordersTableBody');
    if(!tbody) return;

    const filterVal = document.getElementById('orderStatusFilter')?.value || 'all';
    const filtered = ordersList.filter(o => filterVal === 'all' || o.order_status === filterVal);
    
    if (filtered.length === 0) {
        tbody.innerHTML = `<tr><td colspan="6" class="py-10 text-center text-gray-400 font-bold italic border-b">Chưa có đơn hàng nào</td></tr>`;
        return;
    }

    tbody.innerHTML = filtered.map(o => {
        const statusMap = {
            pending: { text: 'Chờ xử lý', class: 'bg-orange-100 text-orange-600 border-orange-200' },
            completed: { text: 'Hoàn thành', class: 'bg-green-100 text-green-600 border-green-200' },
            cancelled: { text: 'Đã hủy', class: 'bg-red-100 text-red-600 border-red-200' }
        };
        const status = statusMap[o.order_status] || { text: o.order_status, class: 'bg-gray-100 text-gray-600' };

        return `
        <tr class="hover:bg-gray-50 transition border-b border-gray-100">
            <td class="px-6 py-4 font-black text-gray-400 text-xs">#${String(o.id).padStart(5, '0')}</td>
            <td class="px-6 py-4 font-bold text-gray-800">${o.customer_name || 'Khách tại quầy'}</td>
            <td class="px-6 py-4 text-gray-500 text-sm">${o.customer_phone || '-'}</td>
            <td class="px-6 py-4 text-right font-black text-red-600">${(o.total_amount).toLocaleString()}₫</td>
            <td class="px-6 py-4 text-center">
                <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase border ${status.class}">
                    ${status.text}
                </span>
            </td>
            <td class="px-6 py-4 text-center">
                <div class="flex justify-center gap-2">
                    ${o.order_status === 'pending' ? `
                        <button onclick="updateOrderStatus('${o.id}', 'completed')" class="p-2 bg-green-50 text-green-600 rounded-lg hover:bg-green-600 hover:text-white transition shadow-sm" title="Hoàn thành">
                            <i data-lucide="check" class="w-4 h-4"></i>
                        </button>
                        <button onclick="updateOrderStatus('${o.id}', 'cancelled')" class="p-2 bg-red-50 text-red-600 rounded-lg hover:bg-red-600 hover:text-white transition shadow-sm" title="Hủy đơn">
                            <i data-lucide="ban" class="w-4 h-4"></i>
                        </button>
                    ` : `<span class="text-[10px] text-gray-300 font-bold uppercase italic">Đã chốt</span>`}
                </div>
            </td>
        </tr>`;
    }).join('');
    lucide.createIcons();
}

async function updateOrderStatus(orderId, newStatus) {
    const actionText = newStatus === 'completed' ? 'HOÀN THÀNH' : 'HỦY';
    if(!confirm(`Xác nhận ${actionText} đơn hàng #${orderId}?`)) return;

    try {
        const res = await fetch('api/manage_orders.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: orderId, status: newStatus })
        });
        const result = await res.json();
        if(result.status === 'success') {
            const order = ordersList.find(o => o.id == orderId);
            if(order) order.order_status = newStatus;
            renderOrdersTable();
            if(currentView === 'dashboard') updateDashboard();
        } else {
            alert('❌ Lỗi: ' + result.message);
        }
    } catch(e) { alert('❌ Lỗi kết nối API!'); }
}

// --- 4. THỰC ĐƠN ---
function renderMenuTable() {
    const tbody = document.getElementById('menuTableBody');
    if(!tbody) return;
    tbody.innerHTML = menuItems.map(i => `
        <tr class="hover:bg-gray-50 transition border-b border-gray-100">
            <td class="px-6 py-4 font-bold text-gray-800 flex items-center gap-3">
                <div class="w-10 h-10 bg-gray-100 rounded-lg overflow-hidden flex items-center justify-center shrink-0 border border-gray-200">
                    ${i.image && i.image.startsWith('http') ? `<img src="${i.image}" class="w-full h-full object-contain">` : `<span class="text-xl">${i.image || '🍔'}</span>`}
                </div>
                <span>${i.name}</span>
            </td>
            <td class="px-6 py-4 uppercase text-[10px] font-black text-gray-400 tracking-wider">${i.category}</td>
            <td class="px-6 py-4 text-right font-bold text-red-600">${(i.price).toLocaleString()}₫</td>
            <td class="px-6 py-4 text-center font-bold text-gray-700">${i.stock}</td>
            <td class="px-6 py-4 text-center">
                <button onclick="openMenuModal('edit', ${i.id})" class="bg-red-50 text-red-600 px-3 py-1.5 rounded-md hover:bg-red-600 hover:text-white transition font-bold text-xs mr-1 shadow-sm">Sửa</button>
                <button onclick="deleteMenuItem(${i.id})" class="bg-red-50 text-red-600 px-3 py-1.5 rounded-md hover:bg-red-600 hover:text-white transition font-bold text-xs shadow-sm">Xóa</button>
            </td>
        </tr>`).join('');
}

function openMenuModal(action, id = null) {
    currentEditMenuId = id;
    if (action === 'add') {
        document.getElementById('menuName').value = ''; document.getElementById('menuImage').value = '';
        document.getElementById('menuPrice').value = ''; document.getElementById('menuStock').value = '10';
        document.getElementById('menuModalTitle').textContent = 'Thêm món mới';
    } else {
        const item = menuItems.find(m => m.id == id);
        if(!item) return;
        document.getElementById('menuName').value = item.name; document.getElementById('menuCategory').value = item.category;
        document.getElementById('menuImage').value = item.image || ''; document.getElementById('menuPrice').value = item.price;
        document.getElementById('menuStock').value = item.stock; document.getElementById('menuModalTitle').textContent = 'Sửa: ' + item.name;
    }
    openModal('menuModal');
}

async function submitMenu() {
    const payload = {
        action: currentEditMenuId ? 'edit' : 'add', id: currentEditMenuId,
        name: document.getElementById('menuName').value.trim(), category: document.getElementById('menuCategory').value,
        price: parseInt(document.getElementById('menuPrice').value), stock: parseInt(document.getElementById('menuStock').value),
        image: document.getElementById('menuImage').value.trim() || '🍔'
    };
    if(!payload.name || isNaN(payload.price)) return alert('Vui lòng nhập đủ thông tin!');
    try {
        const res = await fetch('api/manage_menu.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
        if ((await res.json()).status === 'success') window.location.reload();
    } catch(e) { alert('Lỗi kết nối API'); }
}

async function deleteMenuItem(id) {
    if(!confirm('Xác nhận xóa món này?')) return;
    try {
        const res = await fetch('api/manage_menu.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'delete', id: id }) });
        if ((await res.json()).status === 'success') window.location.reload();
    } catch(e) { alert('Lỗi kết nối'); }
}

// --- 5. KHO HÀNG ---
function renderInventory() {
    const tbody = document.getElementById('inventoryTableBody');
    if(!tbody) return;
    const totalSku = menuItems.length;
    const lowStockSku = menuItems.filter(i => i.stock > 0 && i.stock < 10).length;
    const outOfStockSku = menuItems.filter(i => i.stock <= 0).length;

    if(document.getElementById('totalSku')) document.getElementById('totalSku').textContent = totalSku;
    if(document.getElementById('lowStockSku')) document.getElementById('lowStockSku').textContent = lowStockSku;
    if(document.getElementById('outOfStockSku')) document.getElementById('outOfStockSku').textContent = outOfStockSku;

    tbody.innerHTML = menuItems.map(i => {
        let statusHtml = i.stock <= 0 ? `<span class="px-3 py-1 rounded-full bg-red-100 text-red-700 border border-red-200 text-[10px] font-black uppercase">❌ Hết hàng</span>` : (i.stock < 10 ? `<span class="px-3 py-1 rounded-full bg-orange-100 text-orange-700 border border-orange-200 text-[10px] font-black uppercase">⚠️ Sắp hết</span>` : `<span class="px-3 py-1 rounded-full bg-green-100 text-green-700 border border-green-200 text-[10px] font-black uppercase">✅ Ổn định</span>`);
        return `
        <tr class="hover:bg-gray-50 transition border-b border-gray-50">
            <td class="px-6 py-4 flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-gray-100 flex items-center justify-center border border-gray-200 overflow-hidden shrink-0">${i.image && i.image.startsWith('http') ? `<img src="${i.image}" class="w-full h-full object-contain">` : `<span class="text-xl">${i.image || '📦'}</span>`}</div>
                <div><p class="font-bold text-gray-800">${i.name}</p><p class="text-[10px] text-gray-400 font-bold uppercase">${i.category}</p></div>
            </td>
            <td class="px-6 py-4 text-center"><span class="text-lg font-black ${i.stock < 10 ? 'text-red-600' : 'text-gray-700'}">${i.stock}</span><span class="text-[10px] text-gray-400 font-bold ml-1">ĐV</span></td>
            <td class="px-6 py-4 text-center">${statusHtml}</td>
            <td class="px-6 py-4 text-center">
                <button onclick="openInventoryModal(${i.id})" class="bg-white border-2 border-red-600 text-red-600 hover:bg-red-600 hover:text-white transition px-4 py-1.5 rounded-xl font-black text-xs shadow-sm">NHẬP KHO</button>
            </td>
        </tr>`;
    }).join('');
    lucide.createIcons();
}

function openInventoryModal(id) {
    currentInventoryId = id;
    const item = menuItems.find(m => m.id == id);
    document.getElementById('invItemName').textContent = 'Nhập kho: ' + item.name;
    document.getElementById('invQuantity').value = '';
    openModal('inventoryModal');
}

async function submitInventory() {
    const qty = parseInt(document.getElementById('invQuantity').value);
    if(!qty || qty <= 0) return alert('Số lượng không hợp lệ');
    try {
        const res = await fetch('api/manage_inventory.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: currentInventoryId, quantity: qty }) });
        if ((await res.json()).status === 'success') window.location.reload();
    } catch(e) { alert('Lỗi kết nối'); }
}

// --- 6. TÀI KHOẢN ---
function renderAccountsTable() {
    const tbody = document.getElementById('accountsTableBody');
    if(!tbody) return;
    tbody.innerHTML = accountsList.map(a => {
        const roleStyles = { admin: 'bg-purple-100 text-purple-700', staff: 'bg-red-100 text-red-700', customer: 'bg-gray-100 text-gray-600' };
        const roleLabel = a.role === 'admin' ? '👑 Admin' : (a.role === 'staff' ? '👤 Nhân viên' : '🛒 Khách');
        
        const statusHtml = a.account_status === 'locked' 
            ? `<span class="px-3 py-1 rounded-full bg-red-50 text-red-600 font-bold text-[10px] uppercase">🔴 Đã khóa</span>` 
            : `<span class="px-3 py-1 rounded-full bg-green-50 text-green-600 font-bold text-[10px] uppercase">🟢 Hoạt động</span>`;

        return `
        <tr class="hover:bg-gray-50 transition border-b border-gray-100">
            <td class="px-6 py-4 font-bold text-gray-800">${a.username}</td>
            <td class="px-6 py-4 text-gray-500 text-sm">${a.email}</td>
            <td class="px-6 py-4 text-center"><span class="px-3 py-1 rounded-full border border-transparent ${roleStyles[a.role]} font-bold text-[10px] uppercase">${roleLabel}</span></td>
            <td class="px-6 py-4 text-center">${statusHtml}</td>
            <td class="px-6 py-4 text-center">
                <button onclick="openEditAccountModal(${a.id})" class="bg-red-50 text-red-600 px-4 py-2 rounded-lg hover:bg-red-600 hover:text-white transition font-bold text-xs shadow-sm">
                    Sửa
                </button>
            </td>
        </tr>`;
    }).join('');
    lucide.createIcons();
}

function openEditAccountModal(userId) {
    const user = accountsList.find(u => u.id == userId);
    if(!user) return;
    document.getElementById('editUserId').value = user.id;
    document.getElementById('editUserName').value = user.username;
    document.getElementById('editUserRole').value = user.role;
    document.getElementById('editUserStatus').value = user.account_status || 'active'; 
    document.getElementById('editUserPass').value = '';
    openModal('editAccountModal');
}

async function submitEditAccount() {
    const payload = {
        action: 'update',
        id: document.getElementById('editUserId').value,
        name: document.getElementById('editUserName').value.trim(),
        role: document.getElementById('editUserRole').value,
        status: document.getElementById('editUserStatus').value, 
        password: document.getElementById('editUserPass').value
    };

    if(!payload.name) return alert('Họ tên không được trống!');

    try {
        const res = await fetch('api/manage_users.php', { 
            method: 'POST', 
            headers: { 'Content-Type': 'application/json' }, 
            body: JSON.stringify(payload) 
        });
        const result = await res.json();
        
        if(result.status === 'success') { 
            alert('✅ ' + result.message); 
            window.location.reload(); 
        } else { 
            alert('❌ Lỗi: ' + result.message); 
        }
    } catch(e) { 
        alert('❌ Lỗi kết nối API!'); 
    }
}

async function submitAddAccount() {
    const name = document.getElementById('addUserName').value;
    const email = document.getElementById('addUserEmail').value;
    const password = document.getElementById('addUserPass').value;
    const role = document.getElementById('addUserRole').value;
    if(!name || !email || !password) return alert('⚠️ Vui lòng điền đủ thông tin!');
    try {
        const response = await fetch('api/add_user.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ name, email, password, role }) });
        const result = await response.json();
        if(result.status === 'success') window.location.reload(); else alert(result.message);
    } catch(e) { alert('❌ Lỗi kết nối API!'); }
}

// Thay thế hàm exportReport() cũ bằng hàm này
function downloadReport(filter) {
    closeModal('exportModal');
    // Truyền filter (today, week, month) lên API
    window.location.href = 'api/export_report.php?filter=' + filter;
}

async function handleLogout() {
    if (confirm('Bạn có chắc chắn muốn đăng xuất?')) {
        try { 
            await fetch('api/logout.php'); 
        } catch(e) {}
        
        localStorage.removeItem('currentUser');
        localStorage.removeItem('isLoggedIn');
        window.location.href = 'index.php?action=login';
    }
}

function openModal(id) {
    const m = document.getElementById(id);
    if(!m) return;
    m.classList.remove('hidden');
    setTimeout(() => { m.classList.remove('opacity-0'); m.querySelector('div').classList.remove('scale-95'); }, 10);
}

function closeModal(id) {
    const m = document.getElementById(id);
    if(!m) return;
    m.classList.add('opacity-0');
    setTimeout(() => m.classList.add('hidden'), 300);
}

document.addEventListener("DOMContentLoaded", () => {
    switchView(currentView);
    lucide.createIcons();
});