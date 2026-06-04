<?php
session_start();
require_once 'config/db.php';

$sql = "SELECT * FROM products WHERE is_active = 1";
$result = $conn->query($sql);
$menu_items = [];

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $row['price'] = (int)$row['price'];
        $row['image'] = !empty($row['image']) ? $row['image'] : (!empty($row['icon']) ? $row['icon'] : '🍔');
        if (in_array($row['category'], ['ga-ran', 'my-y', 'combo'])) {
            $row['options'] = ['Nước ngọt', 'Nước cam', 'Cà phê'];
        } else {
            $row['options'] = [];
        }
        $menu_items[] = $row;
    }
}
$json_menu = json_encode($menu_items);
?>
<!doctype html>
<html lang="vi">
 <head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Jollibee - Đặt Hàng Trực Tuyến</title>
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
  <script src="https://cdn.jsdelivr.net/npm/lucide@0.263.0/dist/umd/lucide.min.js"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Inter', sans-serif; background-color: #f21313; color: #111827; }
    .jollibee-gradient { background: linear-gradient(135deg, #E31C23 0%, #FFD700 150%); }
    .jollibee-red-gradient { background: linear-gradient(135deg, #E31C23 0%, #b91c1c 100%); }
    .glass-nav { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(12px); border-bottom: 1px solid rgba(0,0,0,0.05); }
    .fade-in { animation: fadeIn 0.3s ease-out; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    .product-card { background: #ffffff; border-radius: 24px; transition: all 0.3s ease; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); border: 1px solid #F3F4F6; }
    .product-card:hover { transform: translateY(-8px); box-shadow: 0 20px 25px -5px rgba(227, 28, 35, 0.1); border-color: #fca5a5; }
    .product-img-wrap { transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
    .product-card:hover .product-img-wrap { transform: scale(1.15) rotate(2deg); }
    .btn-add-cart { background: #fff0f0; color: #E31C23; transition: all 0.2s ease; font-weight: 700; }
    .btn-add-cart:hover { background: #E31C23; color: #ffffff; box-shadow: 0 10px 15px -3px rgba(227, 28, 35, 0.3); }
    .btn-add-cart:active { transform: scale(0.95); }
    .hero-pattern { background-color: #fff1f2; background-image: radial-gradient(#fecdd3 2px, transparent 2px); background-size: 32px 32px; }
  </style>
 </head>
 <body class="pt-24 pb-12">

  <nav class="fixed top-0 left-0 w-full glass-nav z-50 h-20 flex items-center transition-all duration-300" id="navbar">
    <div class="container mx-auto px-6 flex justify-between items-center max-w-7xl">
        <div class="flex items-center gap-12">
            <div onclick="goToHome()" class="flex items-center gap-3 cursor-pointer group">
                <div class="w-10 h-10 bg-[#E31C23] rounded-xl flex items-center justify-center text-2xl shadow-md group-hover:animate-bounce">🐔</div>
                <h1 class="text-2xl font-black text-gray-900 tracking-tight group-hover:text-[#E31C23] transition-colors">Jollibee</h1>
            </div>
            <div class="hidden md:flex gap-8 font-bold text-sm text-gray-500">
                <button onclick="goToHome()" class="hover:text-[#E31C23] transition">Trang Chủ</button>
                <button onclick="goToMenu()" class="hover:text-[#E31C23] transition">Thực Đơn</button>
            </div>
        </div>

        <div class="flex items-center gap-5">
            <button onclick="goToCart()" class="relative p-2.5 bg-gray-100 rounded-full hover:bg-red-50 text-gray-700 hover:text-[#E31C23] transition-colors group">
                <i data-lucide="shopping-bag" class="w-5 h-5 group-hover:animate-bounce"></i>
                <span id="cartCount" class="absolute -top-1 -right-1 bg-[#E31C23] text-white text-[10px] w-5 h-5 flex items-center justify-center rounded-full font-bold border-2 border-white shadow-sm hidden">0</span>
            </button>
            <div class="w-px h-6 bg-gray-200 hidden md:block"></div>

            <div id="navGuest" class="flex gap-2">
                <button onclick="goToAuth('login')" class="font-bold text-gray-600 hover:text-[#E31C23] px-4 py-2.5 rounded-full hover:bg-gray-50 transition text-sm">Đăng Nhập</button>
                <button onclick="goToAuth('signup')" class="jollibee-red-gradient text-white px-6 py-2.5 rounded-full font-bold shadow-md hover:shadow-lg transition hover:-translate-y-1 text-sm">Tạo Tài Khoản</button>
            </div>

            <div id="navUser" class="hidden flex items-center gap-3 bg-white p-1.5 rounded-full border border-gray-200 shadow-sm hover:shadow-md transition">
                <button onclick="goToProfile()" class="flex items-center gap-2 pl-3">
                    <span id="navUserName" class="text-sm font-bold text-gray-700 hidden md:inline">User</span>
                    <div class="w-8 h-8 bg-red-100 text-[#E31C23] rounded-full flex items-center justify-center"><i data-lucide="user" class="w-4 h-4"></i></div>
                </button>
                <div class="w-px h-4 bg-gray-300"></div>
                <button onclick="handleLogout()" class="pr-3 text-gray-400 hover:text-red-600 transition hover:-translate-y-0.5" title="Đăng xuất"><i data-lucide="log-out" class="w-4 h-4"></i></button>
            </div>
        </div>
    </div>
  </nav>

  <main id="appContent" class="container mx-auto px-6 max-w-7xl">

    <div id="homeScreen" class="hidden fade-in space-y-16">
        <div class="w-full hero-pattern rounded-[2.5rem] overflow-hidden shadow-sm relative flex flex-col md:flex-row items-center border border-red-100 mt-4">
            <div class="p-10 md:p-20 md:w-1/2 relative z-10">
                <span class="inline-flex items-center gap-2 px-4 py-2 bg-red-100 text-[#E31C23] rounded-full font-black text-xs tracking-wider uppercase mb-6"><div class="w-2 h-2 bg-[#E31C23] rounded-full animate-pulse"></div> Siêu Ưu Đãi Tháng 4</span>
                <h2 class="text-5xl md:text-7xl font-black text-gray-900 mb-6 leading-[1.1] tracking-tight">Thưởng thức <br><span class="text-transparent bg-clip-text jollibee-red-gradient">Gà Giòn Vui Vẻ</span></h2>
                <p class="text-lg mb-8 text-gray-600 font-medium">Giảm ngay 40% cho đơn hàng đầu tiên qua Website. Vị ngon giòn rụm, giao hàng trong chớp mắt!</p>
                <div class="flex items-center gap-4">
                    <button onclick="goToMenu()" class="jollibee-red-gradient text-white px-8 py-4 rounded-full font-bold text-lg shadow-xl shadow-red-500/30 transition transform hover:-translate-y-1 flex items-center gap-2">
                        Đặt Món Ngay <i data-lucide="arrow-right" class="w-5 h-5"></i>
                    </button>
                    <div class="px-4 py-3 bg-white rounded-full font-bold text-gray-700 shadow-sm border border-gray-100">Mã: <span class="text-[#E31C23]">JOLLIBEE2024</span></div>
                </div>
            </div>
            <div class="md:w-1/2 w-full p-10 flex justify-center relative">
                <div class="absolute w-[400px] h-[400px] bg-gradient-to-tr from-yellow-300 to-red-400 rounded-full blur-[80px] opacity-40"></div>
                <div class="text-[200px] relative z-10 filter drop-shadow-2xl animate-bounce" style="animation-duration: 3s;">🍗</div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white rounded-3xl p-8 flex items-start gap-5 shadow-sm border border-gray-100 hover:-translate-y-1 transition duration-300">
                <div class="w-14 h-14 bg-red-50 text-[#E31C23] rounded-2xl flex items-center justify-center shrink-0"><i data-lucide="truck" class="w-7 h-7 animate-pulse"></i></div>
                <div><h3 class="font-bold text-lg text-gray-900 mb-1">Giao Hàng Siêu Tốc</h3><p class="text-sm text-gray-500 leading-relaxed">Đảm bảo món ăn nóng hổi đến tay bạn chỉ dưới 30 phút.</p></div>
            </div>
            <div class="bg-white rounded-3xl p-8 flex items-start gap-5 shadow-sm border border-gray-100 hover:-translate-y-1 transition duration-300">
                <div class="w-14 h-14 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center shrink-0"><i data-lucide="wallet" class="w-7 h-7 animate-pulse"></i></div>
                <div><h3 class="font-bold text-lg text-gray-900 mb-1">Thanh Toán Dễ Dàng</h3><p class="text-sm text-gray-500 leading-relaxed">Đa dạng hình thức: Tiền mặt, Thẻ tín dụng, Momo, ZaloPay.</p></div>
            </div>
            <div class="bg-white rounded-3xl p-8 flex items-start gap-5 shadow-sm border border-gray-100 hover:-translate-y-1 transition duration-300">
                <div class="w-14 h-14 bg-yellow-50 text-yellow-600 rounded-2xl flex items-center justify-center shrink-0"><i data-lucide="award" class="w-7 h-7 animate-pulse"></i></div>
                <div><h3 class="font-bold text-lg text-gray-900 mb-1">Tích Điểm Jollibee</h3><p class="text-sm text-gray-500 leading-relaxed">Tích lũy điểm thưởng để đổi lấy các phần quà hấp dẫn.</p></div>
            </div>
        </div>
    </div>

    <div id="menuScreen" class="hidden fade-in mt-8">
        <div class="flex flex-col lg:flex-row gap-10">
            <div class="lg:w-64 shrink-0">
                <div class="sticky top-28">
                    <h3 class="font-black text-2xl text-gray-900 mb-6">Thực Đơn</h3>
                    <div class="flex flex-col gap-2">
                        <button onclick="filterByCategory('all')" class="cat-btn active flex justify-between items-center px-5 py-3.5 rounded-2xl font-bold bg-[#E31C23] text-white transition-all shadow-md hover:-translate-y-0.5" data-cat="all"><span class="flex items-center gap-3">🍽️ Tất cả món</span><i data-lucide="chevron-right" class="w-4 h-4"></i></button>
                        <button onclick="filterByCategory('ga-ran')" class="cat-btn flex justify-between items-center px-5 py-3.5 rounded-2xl font-bold text-gray-600 bg-white border border-gray-100 hover:border-red-200 hover:text-[#E31C23] transition-all hover:-translate-y-0.5" data-cat="ga-ran"><span class="flex items-center gap-3">🍗 Gà Rán</span><i data-lucide="chevron-right" class="w-4 h-4 text-gray-300"></i></button>
                        <button onclick="filterByCategory('my-y')" class="cat-btn flex justify-between items-center px-5 py-3.5 rounded-2xl font-bold text-gray-600 bg-white border border-gray-100 hover:border-red-200 hover:text-[#E31C23] transition-all hover:-translate-y-0.5" data-cat="my-y"><span class="flex items-center gap-3">🍝 Mỳ Ý</span><i data-lucide="chevron-right" class="w-4 h-4 text-gray-300"></i></button>
                        <button onclick="filterByCategory('combo')" class="cat-btn flex justify-between items-center px-5 py-3.5 rounded-2xl font-bold text-gray-600 bg-white border border-gray-100 hover:border-red-200 hover:text-[#E31C23] transition-all hover:-translate-y-0.5" data-cat="combo"><span class="flex items-center gap-3">📦 Combo Nhóm</span><i data-lucide="chevron-right" class="w-4 h-4 text-gray-300"></i></button>
                        <button onclick="filterByCategory('trang-mieng')" class="cat-btn flex justify-between items-center px-5 py-3.5 rounded-2xl font-bold text-gray-600 bg-white border border-gray-100 hover:border-red-200 hover:text-[#E31C23] transition-all hover:-translate-y-0.5" data-cat="trang-mieng"><span class="flex items-center gap-3">🍰 Tráng Miệng</span><i data-lucide="chevron-right" class="w-4 h-4 text-gray-300"></i></button>
                    </div>
                </div>
            </div>

            <div class="flex-1">
                <div class="flex flex-col md:flex-row justify-between items-center mb-8 bg-white p-4 rounded-2xl border border-gray-100 shadow-sm gap-4">
                    <p class="text-sm font-medium text-gray-500">Hiển thị <span id="menuCount" class="font-bold text-gray-900">0</span> kết quả</p>
                    <div class="relative w-full md:w-80">
                        <i data-lucide="search" class="absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400 w-4 h-4"></i>
                        <input type="text" id="searchInput" placeholder="Tìm tên món ăn..." class="w-full pl-11 pr-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:border-[#E31C23] focus:ring-2 focus:ring-red-100 transition text-sm bg-gray-50 focus:bg-white" onkeyup="filterMenu()">
                    </div>
                </div>
                <div id="menuContainer" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-3 xl:grid-cols-4 gap-6"></div>
            </div>
        </div>
    </div>

    <div id="cartScreen" class="hidden fade-in mt-8">
        <div class="max-w-5xl mx-auto">
            <div class="flex items-center gap-4 mb-8">
                <button onclick="goToMenu()" class="w-10 h-10 bg-white rounded-full shadow-sm flex items-center justify-center text-gray-500 hover:text-[#E31C23] hover:shadow-md transition hover:-translate-y-1"><i data-lucide="arrow-left" class="w-5 h-5"></i></button>
                <h2 class="text-3xl font-black text-gray-900">Giỏ Hàng</h2>
            </div>
            <div class="flex flex-col lg:flex-row gap-8">
                <div class="flex-1">
                    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden min-h-[400px]">
                        <div id="emptyCart" class="p-20 flex flex-col items-center justify-center text-gray-400 h-full">
                            <div class="w-32 h-32 bg-gray-50 rounded-full flex items-center justify-center mb-6"><i data-lucide="shopping-cart" class="w-12 h-12 text-gray-300"></i></div>
                            <p class="text-xl font-bold text-gray-700 mb-2">Giỏ hàng rỗng</p>
                            <button onclick="goToMenu()" class="mt-4 px-8 py-3 bg-[#E31C23] text-white rounded-full font-bold shadow-md hover:bg-red-700 transition hover:-translate-y-1">Tiếp tục chọn món</button>
                        </div>
                        <div id="cartItems" class="divide-y divide-gray-50 p-4"></div>
                    </div>
                </div>
                <div class="lg:w-96 shrink-0" id="cartSummaryContainer">
                    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-8 sticky top-28">
                        <h3 class="font-black text-xl text-gray-900 mb-6 pb-4 border-b border-gray-100">Chi Tiết Hóa Đơn</h3>
                        <div class="space-y-4 text-sm text-gray-600 mb-6">
                            <div class="flex justify-between"><span>Tổng tiền món</span><span id="cartSubtotal" class="font-bold text-gray-900">0₫</span></div>
                            <div class="flex justify-between"><span>Phí giao hàng</span><span class="font-bold text-green-500">Miễn phí</span></div>
                        </div>
                        <div class="flex justify-between items-end mb-8 pt-4 border-t border-gray-100">
                            <span class="font-bold text-gray-900">Tổng thanh toán</span><span id="totalPrice" class="font-black text-3xl text-[#E31C23]">0₫</span>
                        </div>
                        <button onclick="goToCheckout()" class="w-full jollibee-red-gradient text-white py-4 rounded-2xl font-bold text-lg shadow-lg shadow-red-500/30 hover:shadow-xl hover:-translate-y-1 transition-all flex items-center justify-center gap-2">
                            LẬP ĐƠN HÀNG <i data-lucide="arrow-right" class="w-5 h-5"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="checkoutScreen" class="hidden fade-in mt-8">
        <div class="max-w-3xl mx-auto">
            <button onclick="goToCart()" class="text-gray-500 hover:text-[#E31C23] font-bold flex items-center gap-2 mb-6 transition"><i data-lucide="arrow-left" class="w-4 h-4"></i> Quay lại giỏ hàng</button>
            <h2 class="text-3xl font-black text-gray-900 mb-8">Thanh Toán Đơn Hàng</h2>
            
            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-8 mb-6">
                <div class="flex items-center gap-3 mb-6"><div class="w-8 h-8 bg-gray-900 text-white rounded-full flex items-center justify-center font-bold text-sm">1</div><h3 class="font-black text-xl text-gray-900">Thông tin người nhận</h3></div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div><label class="block font-semibold text-gray-700 text-sm mb-2">Họ và tên *</label><input type="text" id="checkoutName" class="w-full px-4 py-3.5 bg-gray-50 border border-gray-200 rounded-xl outline-none focus:border-[#E31C23] focus:bg-white transition"></div>
                    <div><label class="block font-semibold text-gray-700 text-sm mb-2">Số điện thoại *</label><input type="tel" id="checkoutPhone" class="w-full px-4 py-3.5 bg-gray-50 border border-gray-200 rounded-xl outline-none focus:border-[#E31C23] focus:bg-white transition"></div>
                    <div><label class="block font-semibold text-gray-700 text-sm mb-2">Số bàn (Nếu ăn tại quán)</label><input type="text" id="checkoutTable" placeholder="VD: Bàn 05" class="w-full px-4 py-3.5 bg-gray-50 border border-gray-200 rounded-xl outline-none focus:border-[#E31C23] focus:bg-white transition"></div>
                </div>
                </div>

            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-8 mb-6">
                <div class="flex items-center gap-3 mb-6"><div class="w-8 h-8 bg-gray-900 text-white rounded-full flex items-center justify-center font-bold text-sm">2</div><h3 class="font-black text-xl text-gray-900">Phương thức thanh toán</h3></div>
                <div class="border-2 border-[#E31C23] bg-red-50/50 rounded-xl p-5 flex items-start gap-4 cursor-pointer relative overflow-hidden hover:-translate-y-0.5 transition">
                    <div class="absolute top-0 right-0 bg-[#E31C23] text-white text-[10px] font-bold px-3 py-1 rounded-bl-lg">MẶC ĐỊNH</div>
                    <div class="mt-1 w-5 h-5 rounded-full border-4 border-[#E31C23] flex items-center justify-center"><div class="w-2.5 h-2.5 bg-[#E31C23] rounded-full animate-pulse"></div></div>
                    <div><p class="font-bold text-gray-900 mb-1">Thanh toán bằng Tiền mặt</p><p class="text-sm text-gray-500">Thanh toán trực tiếp tại quầy hoặc cho shipper khi nhận hàng.</p></div>
                </div>
            </div>

            <div class="bg-gray-900 text-white rounded-3xl shadow-xl p-8 flex flex-col md:flex-row justify-between items-center gap-6">
                <div>
                    <p class="text-gray-400 font-medium mb-1">Số tiền cần thanh toán</p>
                    <span id="checkoutTotal" class="text-4xl font-black text-white">0₫</span>
                    <p class="text-yellow-400 text-sm font-bold mt-1" id="checkoutPointsDisplay">+ Nhận 0 điểm Jollibee</p>
                </div>
                <div class="flex gap-3 w-full md:w-auto">
                    <button onclick="goToCart()" class="w-1/3 md:w-auto bg-red-50 text-[#E31C23] px-6 py-4 rounded-xl font-bold text-lg hover:bg-red-100 transition">Hủy</button>
                    <button onclick="handleConfirmCashOrder()" class="w-2/3 md:w-auto jollibee-red-gradient text-white px-10 py-4 rounded-xl font-bold text-lg shadow-lg hover:shadow-red-500/40 transition transform hover:-translate-y-1 flex items-center justify-center gap-2">
                        XÁC NHẬN <i data-lucide="check-circle" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div id="authScreen" class="hidden fade-in mt-16">
        <div class="max-w-md mx-auto bg-white rounded-[2.5rem] shadow-2xl border border-gray-100 overflow-hidden relative">
            <div class="absolute top-0 left-0 w-full h-2 jollibee-gradient"></div>
            <button onclick="goToHome()" class="absolute top-6 right-6 w-10 h-10 bg-gray-50 text-gray-400 hover:text-[#E31C23] hover:bg-red-50 rounded-full flex items-center justify-center transition z-10"><i data-lucide="x" class="w-5 h-5"></i></button>

            <div id="loginForm" class="p-10 sm:p-12 relative">
                <div class="text-center mb-10"><h2 class="text-3xl font-black text-gray-900 mb-2">Đăng Nhập</h2><p class="text-gray-500">Chào mừng bạn quay lại với Jollibee!</p></div>
                <div class="space-y-5">
                    <div><label class="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-2 ml-1">Email</label><input type="email" id="loginEmail" placeholder="ví dụ: abc@gmail.com" class="w-full px-5 py-4 bg-gray-50 border border-gray-200 rounded-2xl focus:bg-white focus:border-[#E31C23] focus:ring-4 focus:ring-red-50 outline-none transition font-medium"></div>
                    <div><label class="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-2 ml-1">Mật khẩu</label><input type="password" id="loginPassword" placeholder="••••••••" class="w-full px-5 py-4 bg-gray-50 border border-gray-200 rounded-2xl focus:bg-white focus:border-[#E31C23] focus:ring-4 focus:ring-red-50 outline-none transition font-medium"></div>
                    <button onclick="handleLogin()" class="w-full bg-[#E31C23] text-white py-4 rounded-2xl font-bold text-lg shadow-lg shadow-red-500/30 hover:shadow-xl hover:-translate-y-0.5 transition-all mt-2">VÀO HỆ THỐNG</button>
                </div>
                <p class="text-center mt-8 text-gray-500">Chưa có tài khoản? <button onclick="toggleAuthForm('signup')" class="text-[#E31C23] font-bold hover:underline">Tạo ngay</button></p>
            </div>
            
            <div id="signupForm" class="hidden p-10 sm:p-12 bg-gray-50/50 relative">
                <div class="text-center mb-8"><h2 class="text-3xl font-black text-gray-900 mb-2">Tạo Tài Khoản</h2><p class="text-gray-500">Đăng ký để nhận ưu đãi tức thì</p></div>
                <div class="space-y-4">
                    <input type="text" id="signupName" placeholder="Họ và Tên" class="w-full px-5 py-3.5 bg-white border border-gray-200 rounded-xl focus:border-[#E31C23] outline-none font-medium">
                    <input type="email" id="signupEmail" placeholder="Email" class="w-full px-5 py-3.5 bg-white border border-gray-200 rounded-xl focus:border-[#E31C23] outline-none font-medium">
                    <input type="tel" id="signupPhone" placeholder="Số điện thoại" class="w-full px-5 py-3.5 bg-white border border-gray-200 rounded-xl focus:border-[#E31C23] outline-none font-medium">
                    <input type="password" id="signupPassword" placeholder="Mật khẩu (Tối thiểu 6 ký tự)" class="w-full px-5 py-3.5 bg-white border border-gray-200 rounded-xl focus:border-[#E31C23] outline-none font-medium">
                    <button onclick="handleSignup()" class="w-full bg-[#E31C23] text-white py-4 rounded-xl font-bold text-lg shadow-md hover:bg-red-700 transition-all mt-2">ĐĂNG KÝ</button>
                </div>
                <p class="text-center mt-8 text-gray-500">Đã có tài khoản? <button onclick="toggleAuthForm('login')" class="text-[#E31C23] font-bold hover:underline">Đăng nhập</button></p>
            </div>
        </div>
    </div>

    <div id="profileScreen" class="hidden fade-in mt-8">
        <div class="max-w-4xl mx-auto px-4">
            <div class="jollibee-red-gradient rounded-3xl p-8 sm:p-10 text-white shadow-xl flex items-center justify-between gap-6 mb-8 relative overflow-hidden">
                <div class="flex items-center gap-6">
                    <div class="w-20 h-20 bg-white/20 border border-white/50 rounded-full flex items-center justify-center shadow-inner z-10 shrink-0">
                        <i data-lucide="user" class="text-white w-10 h-10"></i>
                    </div>
                    <div class="z-10">
                        <p class="text-white/80 font-bold text-xs tracking-widest uppercase mb-1">Thành viên Jollibee</p>
                        <h2 class="text-3xl sm:text-4xl font-black mb-1 text-white" id="profileName">Tên người dùng</h2>
                        <p class="text-white/90 font-medium" id="profileEmail">email@example.com</p>
                    </div>
                </div>
                <div class="bg-white/20 px-6 py-4 rounded-2xl border border-white/30 text-center z-10 hidden sm:block">
                    <p class="text-xs font-bold uppercase text-white/80 mb-1">Điểm tích lũy</p>
                    <p class="text-3xl font-black text-yellow-300" id="profilePoints">0</p>
                </div>
            </div>

            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6 sm:p-10">
                <h3 class="text-xl font-black text-gray-900 mb-8 flex items-center gap-3">
                    <i data-lucide="package" class="text-[#E31C23] w-6 h-6 animate-bounce"></i> Lịch sử đơn hàng
                </h3>
                <div id="profileOrdersList" class="space-y-5"></div>
                <div id="emptyProfileOrders" class="py-12 text-center text-gray-400">
                    <div class="w-20 h-20 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4 hover:scale-110 transition">
                        <i data-lucide="inbox" class="w-8 h-8 text-gray-300"></i>
                    </div>
                    <p class="font-bold text-gray-700 mb-1">Chưa có giao dịch</p>
                    <p class="text-sm">Bạn chưa đặt đơn hàng nào qua website.</p>
                </div>
            </div>
        </div>
    </div>

    <div id="successScreen" class="hidden fade-in mt-16">
        <div class="max-w-md mx-auto bg-white rounded-[2.5rem] p-12 text-center shadow-2xl border border-gray-100">
            <div class="w-24 h-24 bg-green-50 text-green-500 rounded-full flex items-center justify-center mx-auto mb-6"><i data-lucide="check" class="w-12 h-12 animate-bounce"></i></div>
            <h2 class="text-3xl font-black text-gray-900 mb-3">Thành Công!</h2>
            <p class="text-gray-500 mb-8 font-medium">Cảm ơn bạn. Đơn hàng đang được chuẩn bị. Vui lòng nhận món và thanh toán tại quầy thu ngân.</p>
            <div class="bg-gray-50 rounded-2xl p-6 mb-8 border border-gray-100">
                <p class="text-sm font-bold text-gray-400 uppercase tracking-widest mb-1">Thanh toán</p>
                <p id="successTotal" class="text-4xl font-black text-[#E31C23]">0₫</p>
            </div>
            <button onclick="goToHome()" class="w-full bg-[#E31C23] text-white py-4 rounded-2xl font-bold hover:bg-red-700 transition hover:-translate-y-1">Quay Lại Trang Chủ</button>
        </div>
    </div>

  </main>

  <script>
    const menuData = <?php echo $json_menu; ?>;
    let currentUser = null; let cart = []; let currentCategory = 'all'; let searchQuery = ''; let orders = [];

    function hideAllScreens() {
        ['homeScreen', 'menuScreen', 'authScreen', 'profileScreen', 'cartScreen', 'checkoutScreen', 'successScreen'].forEach(id => {
            document.getElementById(id).classList.add('hidden');
        });
    }

    function goToHome() { window.location.hash = 'home'; }
    function goToMenu() { window.location.hash = 'menu'; }
    function goToMenuAndFilter(cat) { currentCategory = cat; window.location.hash = 'menu'; }
    function goToCart() { window.location.hash = 'cart'; }
    
    function goToProfile() {
        if(!currentUser) { showNotification('Vui lòng đăng nhập!'); window.location.hash = 'auth-login'; return; }
        window.location.hash = 'profile';
    }
    
    function goToCheckout() {
        if(cart.length === 0) { showNotification('Giỏ hàng trống!'); window.location.hash = 'cart'; return; }
        if(!currentUser) { showNotification('⚠️ Vui lòng đăng nhập để thanh toán'); window.location.hash = 'auth-login'; return; }
        window.location.hash = 'checkout';
    }
    
    function goToAuth(type) { window.location.hash = 'auth-' + type; }
    
    function toggleAuthForm(type) {
        if(type === 'login') { document.getElementById('loginForm').classList.remove('hidden'); document.getElementById('signupForm').classList.add('hidden'); } 
        else { document.getElementById('loginForm').classList.add('hidden'); document.getElementById('signupForm').classList.remove('hidden'); }
    }

    function handleHashChange() {
        const hash = window.location.hash.replace('#', '') || 'home';
        hideAllScreens();
        
        if (hash === 'home') {
            document.getElementById('homeScreen').classList.remove('hidden');
        } 
        else if (hash === 'menu') {
            document.getElementById('menuScreen').classList.remove('hidden');
            filterByCategory(currentCategory);
        } 
        else if (hash === 'cart') {
            document.getElementById('cartScreen').classList.remove('hidden');
            renderCart();
        } 
        else if (hash === 'profile') {
            if(!currentUser) { window.location.hash = 'auth-login'; return; }
            document.getElementById('profileScreen').classList.remove('hidden');
            renderProfile();
        } 
        else if (hash === 'checkout') {
            if(cart.length === 0) { showNotification('Giỏ hàng trống!'); window.location.hash = 'cart'; return; }
            if(!currentUser) { window.location.hash = 'auth-login'; return; }
            document.getElementById('checkoutScreen').classList.remove('hidden');
            
            const total = cart.reduce((s, i) => s + (i.price * i.quantity), 0);
            document.getElementById('checkoutTotal').textContent = total.toLocaleString() + '₫';
            
            // Hiển thị điểm sẽ nhận được (10.000 = 1 điểm)
            const pointsEarned = Math.floor(total / 10000);
            document.getElementById('checkoutPointsDisplay').textContent = '+ Nhận ' + pointsEarned + ' điểm Jollibee';

            document.getElementById('checkoutName').value = currentUser.name || '';
            document.getElementById('checkoutPhone').value = currentUser.phone || '';
        } 
        else if (hash.startsWith('auth-')) {
            const type = hash.split('-')[1] || 'login';
            document.getElementById('authScreen').classList.remove('hidden');
            toggleAuthForm(type);
        } 
        else if (hash === 'success') {
            document.getElementById('successScreen').classList.remove('hidden');
        } 
        else {
            document.getElementById('homeScreen').classList.remove('hidden');
        }
        
        window.scrollTo({ top: 0, behavior: 'smooth' });
        lucide.createIcons();
    }

    window.addEventListener('hashchange', handleHashChange);

    window.addEventListener('scroll', () => {
        const nav = document.getElementById('navbar');
        if(window.scrollY > 20) { nav.classList.add('shadow-md'); nav.classList.replace('py-4', 'py-0'); } 
        else { nav.classList.remove('shadow-md'); nav.classList.replace('py-0', 'py-4'); }
    });

    function renderMenu() {
        const container = document.getElementById('menuContainer');
        let filtered = currentCategory === 'all' ? menuData : menuData.filter(i => i.category === currentCategory);
        if(searchQuery) filtered = filtered.filter(i => i.name.toLowerCase().includes(searchQuery.toLowerCase()));

        document.getElementById('menuCount').textContent = filtered.length;

        if(filtered.length === 0) { 
            container.innerHTML = `<div class="col-span-full py-20 text-center text-gray-400 font-bold"><div class="text-4xl mb-3">🔍</div>Không tìm thấy món ăn nào</div>`; return; 
        }

        container.innerHTML = filtered.map(item => `
            <div class="product-card group flex flex-col h-full">
                <div class="relative pt-[100%] bg-gray-50/50 rounded-t-[23px] overflow-hidden p-6 border-b border-gray-50">
                    <div class="absolute inset-0 flex items-center justify-center p-6 product-img-wrap text-8xl drop-shadow-md">
                        ${item.image && item.image.startsWith('http') ? `<img src="${item.image}" class="w-full h-full object-contain">` : item.image}
                    </div>
                </div>
                <div class="p-6 flex flex-col flex-1">
                    <h4 class="font-bold text-gray-900 text-lg mb-2 line-clamp-2">${item.name}</h4>
                    <p class="text-[#E31C23] font-black text-2xl mb-6 mt-auto">${item.price.toLocaleString()}₫</p>
                    <button onclick="addToCart(${item.id})" class="btn-add-cart w-full py-3.5 rounded-xl flex items-center justify-center gap-2 hover:-translate-y-1">
                        <i data-lucide="plus" class="w-4 h-4 stroke-[3]"></i> CHỌN MUA
                    </button>
                </div>
            </div>
        `).join('');
        lucide.createIcons();
    }

    function filterByCategory(cat) {
        currentCategory = cat;
        document.querySelectorAll('.cat-btn').forEach(btn => {
            btn.classList.remove('bg-[#E31C23]', 'text-white', 'shadow-md', 'hover:-translate-y-0.5');
            btn.classList.add('bg-white', 'text-gray-600');
            const icon = btn.querySelector('i');
            if(icon) { icon.classList.remove('text-white'); icon.classList.add('text-gray-300'); }
        });
        const activeBtn = document.querySelector(`[data-cat="${cat}"]`);
        if(activeBtn) {
            activeBtn.classList.remove('bg-white', 'text-gray-600');
            activeBtn.classList.add('bg-[#E31C23]', 'text-white', 'shadow-md', 'hover:-translate-y-0.5');
            const icon = activeBtn.querySelector('i');
            if(icon) { icon.classList.remove('text-gray-300'); icon.classList.add('text-white'); }
        }
        renderMenu();
    }

    function filterMenu() { searchQuery = document.getElementById('searchInput').value; renderMenu(); }

    function addToCart(id) {
        if(!currentUser) { showNotification('⚠️ Đăng nhập để chọn món'); setTimeout(() => goToAuth('login'), 1000); return; }
        const item = menuData.find(m => m.id == id);
        const existing = cart.find(c => c.id == id);
        if(existing) existing.quantity++;
        else cart.push({ ...item, quantity: 1, selectedOption: (item.options && item.options.length > 0) ? item.options[0] : 'Không' });
        updateCartCount(); showNotification('🛒 Đã thêm vào giỏ');
    }

    function updateCartCount() {
        const count = cart.reduce((s, i) => s + i.quantity, 0);
        const b = document.getElementById('cartCount');
        if(count > 0) { b.textContent = count; b.classList.remove('hidden'); b.classList.add('animate-bounce'); setTimeout(()=>b.classList.remove('animate-bounce'), 1000); } 
        else b.classList.add('hidden');
    }

    function renderCart() {
        const cItems = document.getElementById('cartItems'); const eCart = document.getElementById('emptyCart'); const cSummary = document.getElementById('cartSummaryContainer');
        if(cart.length === 0) { cItems.innerHTML = ''; eCart.classList.remove('hidden'); cSummary.classList.add('hidden'); } 
        else {
            eCart.classList.add('hidden'); cSummary.classList.remove('hidden');
            cItems.innerHTML = cart.map(item => `
                <div class="py-6 flex items-center gap-6 group hover:-translate-y-1 transition duration-300">
                    <div class="w-24 h-24 bg-gray-50 rounded-2xl flex items-center justify-center text-4xl shrink-0 border border-gray-100">
                        ${item.image && item.image.startsWith('http') ? `<img src="${item.image}" class="w-20 h-20 object-contain">` : item.image}
                    </div>
                    <div class="flex-1">
                        <div class="flex justify-between items-start mb-1">
                            <h4 class="font-bold text-lg text-gray-900 leading-tight pr-4">${item.name}</h4>
                            <button onclick="changeQty(${item.id}, -999)" class="text-gray-300 hover:text-[#E31C23] transition opacity-0 group-hover:opacity-100"><i data-lucide="x" class="w-5 h-5"></i></button>
                        </div>
                        <p class="text-[#E31C23] font-bold mb-3">${item.price.toLocaleString()}₫</p>
                        <div class="flex items-center w-max bg-gray-50 border border-gray-200 rounded-lg p-1">
                            <button onclick="changeQty(${item.id}, -1)" class="w-8 h-8 flex justify-center items-center font-bold text-gray-500 hover:bg-white hover:shadow-sm rounded transition">-</button>
                            <span class="w-10 text-center font-black text-sm">${item.quantity}</span>
                            <button onclick="changeQty(${item.id}, 1)" class="w-8 h-8 flex justify-center items-center font-bold text-gray-500 hover:bg-white hover:shadow-sm rounded transition">+</button>
                        </div>
                    </div>
                </div>
            `).join('');
            const sub = cart.reduce((s, i) => s + (i.price * i.quantity), 0);
            document.getElementById('cartSubtotal').textContent = sub.toLocaleString() + '₫';
            document.getElementById('totalPrice').textContent = sub.toLocaleString() + '₫';
        }
        lucide.createIcons();
    }

    function changeQty(id, delta) {
        const item = cart.find(c => c.id == id);
        if(item) { item.quantity += delta; if(item.quantity <= 0) cart = cart.filter(c => c.id != id); updateCartCount(); renderCart(); }
    }

    async function renderProfile() {
        if(!currentUser) return;
        document.getElementById('profileName').textContent = currentUser.name; 
        document.getElementById('profileEmail').textContent = currentUser.email;
        
        const container = document.getElementById('profileOrdersList');
        const emptyOrders = document.getElementById('emptyProfileOrders');
        
        container.innerHTML = '<p class="text-center text-gray-500 py-6 font-bold animate-pulse">⏳ Đang tải dữ liệu...</p>';
        emptyOrders.classList.add('hidden');

        try {
            const res = await fetch('api/get_my_orders.php');
            const result = await res.json();
            
            if(result.status === 'success' && result.data && result.data.length > 0) {
                emptyOrders.classList.add('hidden');
                
                // THUẬT TOÁN TÍNH ĐIỂM CHUẨN: Chỉ lấy đơn 'completed' (Hoàn thành)
                const totalPoints = result.data
                    .filter(o => o.status === 'completed')
                    .reduce((sum, o) => sum + Math.floor(o.total_amount / 10000), 0);
                
                // Đổ điểm thực tế ra màn hình
                document.getElementById('profilePoints').textContent = totalPoints;

                container.innerHTML = result.data.map(o => {
                    const isPending = o.status === 'pending';
                    const statusMap = { 'pending': 'Chờ xử lý', 'completed': 'Hoàn thành', 'cancelled': 'Đã hủy' };
                    const statusColors = { 'pending': 'bg-orange-100 text-orange-700', 'completed': 'bg-green-100 text-green-700', 'cancelled': 'bg-red-100 text-red-700' };
                    
                    return `
                    <div class="border border-gray-100 p-5 sm:p-6 rounded-2xl bg-gray-50 flex flex-col sm:flex-row justify-between items-start sm:items-center hover:bg-white hover:shadow-md transition-all duration-300 hover:-translate-y-1 gap-4">
                        <div>
                            <div class="flex items-center gap-3 mb-2">
                                <span class="font-black text-gray-900 text-lg">#${String(o.id).padStart(5, '0')}</span>
                                <span class="${statusColors[o.status] || 'bg-gray-200 text-gray-700'} px-2.5 py-1 rounded text-[10px] font-bold uppercase tracking-wider">${statusMap[o.status] || o.status}</span>
                                <span class="bg-gray-200 text-gray-700 px-2.5 py-1 rounded text-[10px] font-bold uppercase tracking-wider">📍 ${o.table_number || 'Mang về'}</span>
                            </div>
                            <p class="text-sm text-gray-500">${new Date(o.created_at).toLocaleString('vi-VN')}</p>
                        </div>
                        <div class="flex items-center gap-4 w-full sm:w-auto justify-between sm:justify-end">
                            <div class="font-black text-xl text-[#E31C23]">${Number(o.total_amount).toLocaleString()}₫</div>
                            ${isPending ? `<button onclick="cancelMyOrder('${o.id}')" class="bg-white border border-red-200 text-red-600 hover:bg-red-600 hover:text-white px-4 py-2 rounded-lg text-sm font-bold transition-colors shadow-sm hover:animate-pulse">Hủy đơn</button>` : ''}
                        </div>
                    </div>
                    `;
                }).join('');
            } else {
                document.getElementById('profilePoints').textContent = '0'; // Không có đơn = 0 điểm
                container.innerHTML = '';
                emptyOrders.classList.remove('hidden');
            }
        } catch(e) {
            document.getElementById('profilePoints').textContent = '0';
            container.innerHTML = '';
            emptyOrders.classList.remove('hidden');
        }
        lucide.createIcons();
    }

    async function cancelMyOrder(orderId) {
        if(!confirm('Bạn có chắc chắn muốn hủy đơn hàng này không?')) return;
        showNotification('⏳ Đang xử lý...');
        try {
            const res = await fetch('api/cancel_order.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id: orderId})
            });
            const result = await res.json();
            if(result.status === 'success') {
                showNotification('✅ Đã hủy đơn hàng thành công!');
                renderProfile(); 
            } else {
                showNotification('❌ ' + result.message);
            }
        } catch(e) {
            showNotification('❌ Lỗi kết nối máy chủ');
        }
    }

    async function handleLogin() {
        const email = document.getElementById('loginEmail').value.trim(); const password = document.getElementById('loginPassword').value;
        if(!email || !password) return showNotification('Nhập đủ thông tin');
        
        showNotification('⏳ Đang đăng nhập...');
        try {
            const res = await fetch('api/login.php', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({email, password}) });
            const result = await res.json();
            if(result.status === 'success') {
                localStorage.setItem('currentUser', JSON.stringify(result.user)); 
                localStorage.setItem('isLoggedIn', 'true');
                showNotification('✅ Đăng nhập thành công');
                
                setTimeout(() => { 
                    if(result.user.role === 'admin') window.location.href = 'quanly.php'; 
                    else if(result.user.role === 'staff') window.location.href = 'nhanvien.php'; 
                    else {
                        window.location.hash = 'home';
                        window.location.reload();
                    }
                }, 500);
            } else showNotification('❌ ' + result.message);
        } catch(e) { showNotification('❌ Lỗi server'); }
    }

    async function handleSignup() {
        const name = document.getElementById('signupName').value.trim(); const email = document.getElementById('signupEmail').value.trim(); const phone = document.getElementById('signupPhone').value.trim(); const password = document.getElementById('signupPassword').value;
        if(!name || !email || !password) return showNotification('⚠️ Điền đủ thông tin');
        try {
            const res = await fetch('api/register.php', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({name, email, phone, password}) });
            const result = await res.json();
            if(result.status === 'success') { showNotification('✅ Đăng ký thành công!'); setTimeout(()=>window.location.hash='auth-login', 1000); }
            else showNotification('❌ ' + result.message);
        } catch(e) { showNotification('Lỗi server'); }
    }

    async function handleLogout() {
        if(confirm('Thoát tài khoản?')) {
            try { await fetch('api/logout.php'); } catch(e) {}
            localStorage.clear();
            window.location.hash = 'auth-login';
            window.location.reload();
        }
    }

    function checkLoginStatus() {
        const isLogged = localStorage.getItem('isLoggedIn') === 'true';
        const user = localStorage.getItem('currentUser');
        if(isLogged && user) {
            currentUser = JSON.parse(user);
            document.getElementById('navGuest').classList.add('hidden'); document.getElementById('navUser').classList.remove('hidden');
            document.getElementById('navUserName').textContent = currentUser.name.split(' ').pop();
        } else {
            currentUser = null;
            document.getElementById('navGuest').classList.remove('hidden'); document.getElementById('navUser').classList.add('hidden');
        }
    }

    // ĐÃ CẬP NHẬT: Gửi thêm table_number lên API
    async function handleConfirmCashOrder() {
        const name = document.getElementById('checkoutName').value.trim(); 
        const phone = document.getElementById('checkoutPhone').value.trim();
        const table = document.getElementById('checkoutTable').value.trim() || 'Mang về'; // Lấy số bàn

        if(!name || !phone) return showNotification('Vui lòng điền người nhận');
        const total = cart.reduce((s, i) => s + (i.price * i.quantity), 0);
        showNotification('⏳ Đang xử lý...');
        try {
            const res = await fetch('api/checkout.php', { 
                method: 'POST', 
                headers: {'Content-Type':'application/json'}, 
                body: JSON.stringify({name, phone, total, cart, table_number: table}) // Truyền table_number
            });
            const result = await res.json();
            if(result.status === 'success') {
                document.getElementById('successTotal').textContent = total.toLocaleString() + '₫';
                cart = []; updateCartCount();
                
                // Cập nhật lại điểm ảo vào local storage cho đẹp

                window.location.hash = 'success';
            } else showNotification('❌ ' + result.message);
        } catch(e) { showNotification('Lỗi server'); }
    }

    function showNotification(msg) {
        const n = document.createElement('div');
        n.className = 'fixed bottom-8 right-8 bg-[#E31C23] text-white px-6 py-4 rounded-2xl shadow-2xl z-[100] font-bold text-sm fade-in flex items-center gap-3';
        n.innerHTML = `<span>${msg}</span>`; 
        document.body.appendChild(n);
        setTimeout(() => { n.style.opacity = '0'; n.style.transition = 'opacity 0.3s'; setTimeout(() => n.remove(), 300); }, 3000);
    }

    checkLoginStatus();
    lucide.createIcons();

    window.addEventListener('load', function() {
        const nav = document.getElementById('navbar');
        if(window.scrollY <= 20) nav.classList.add('py-4');
        if (window.location.search.includes('action=login')) {
            window.history.replaceState({}, document.title, window.location.pathname + '#auth-login');
        }
        handleHashChange();
    });
  </script>
 </body>
</html>