<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - Quản lý Nhà hàng</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/icon-192.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-3xl shadow-xl border border-slate-100 overflow-hidden">
        <div class="bg-slate-900 px-8 py-10 text-center relative overflow-hidden">
            <div class="w-16 h-16 bg-white rounded-2xl p-2 mx-auto flex items-center justify-center mb-4 relative z-10 shadow-lg">
                <img src="{{ asset('images/logo.png') }}" alt="WRAITH COFFEE" class="w-12 h-12 object-contain">
            </div>
            <h1 class="text-2xl font-black text-white relative z-10">WRAITH COFFEE</h1>
            <p class="text-slate-400 font-medium mt-1 relative z-10">Hệ thống quản lý nội bộ</p>
        </div>
        <div class="p-8">
            <form action="{{ route('login.post') }}" method="POST" class="space-y-5">
                @csrf
                @if($errors->any())
                    <div class="bg-red-50 text-red-500 p-3 rounded-xl text-sm font-semibold border border-red-100">{{ $errors->first() }}</div>
                @endif
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:outline-none focus:border-orange-500">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Mật khẩu</label>
                    <input type="password" name="password" required class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:outline-none focus:border-orange-500">
                </div>
                <button type="submit" class="w-full bg-orange-500 text-white font-bold py-3.5 rounded-xl hover:bg-orange-600 transition-all shadow-lg">Đăng nhập</button>
            </form>
        </div>
    </div>
</body>
</html>
