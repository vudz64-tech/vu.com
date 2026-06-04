<?php
// Ngăn chặn truy cập trực tiếp vào file này từ thanh địa chỉ
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    die('Không được phép truy cập trực tiếp!');
}
?>
<div class="sidebar flex flex-col h-full z-20">
  <div class="px-6 py-8 border-b border-[#1e293b] flex items-center gap-3">
   <div class="text-4xl">🐔</div>
   <div>
    <h1 class="text-xl font-black text-white tracking-tight">Jollibee</h1>
    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Hệ thống Quản lý</p>
   </div>
  </div>
  
  <nav class="flex-1 px-3 py-6 space-y-1 overflow-y-auto">
   <p class="px-4 text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-2">Báo cáo & Phân tích</p>
   <button onclick="switchView('dashboard')" class="sidebar-item active w-full text-left px-4 py-3 rounded-lg flex items-center gap-3 font-medium text-sm"> 
    <i data-lucide="layout-dashboard" class="w-5 h-5"></i> Tổng quan 
   </button> 
   
   <p class="px-4 text-[10px] font-bold text-gray-500 uppercase tracking-wider mt-6 mb-2">Hoạt động Cửa hàng</p>
   <button onclick="switchView('orders')" class="sidebar-item w-full text-left px-4 py-3 rounded-lg flex items-center gap-3 font-medium text-sm"> 
    <i data-lucide="shopping-bag" class="w-5 h-5"></i> Đơn Hàng 
   </button> 
   <button onclick="switchView('menu')" class="sidebar-item w-full text-left px-4 py-3 rounded-lg flex items-center gap-3 font-medium text-sm"> 
    <i data-lucide="coffee" class="w-5 h-5"></i> Thực đơn 
   </button> 
   <button onclick="switchView('inventory')" class="sidebar-item w-full text-left px-4 py-3 rounded-lg flex items-center gap-3 font-medium text-sm"> 
    <i data-lucide="package" class="w-5 h-5"></i> Kho nguyên liệu 
   </button> 
   
   <p class="px-4 text-[10px] font-bold text-gray-500 uppercase tracking-wider mt-6 mb-2">Hệ thống</p>
   <button onclick="switchView('accounts')" class="sidebar-item w-full text-left px-4 py-3 rounded-lg flex items-center gap-3 font-medium text-sm"> 
    <i data-lucide="users" class="w-5 h-5"></i> Tài khoản nội bộ 
   </button> 
  </nav>
  
  <div class="p-4 border-t border-[#1e293b]">
   <button onclick="handleLogout()" class="w-full text-left px-4 py-3 rounded-lg flex items-center gap-3 font-medium text-sm text-gray-400 hover:text-white hover:bg-red-600 transition-colors"> 
    <i data-lucide="log-out" class="w-5 h-5"></i> Đăng Xuất 
   </button>
  </div>
</div>