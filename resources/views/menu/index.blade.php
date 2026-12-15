@php
    $productCatalog = [];
    foreach ($categories as $category) {
        foreach ($category->products as $product) {
            $sizes = $product->options
                ->where('type', 'size')
                ->values()
                ->map(fn ($o) => [
                    'id' => (int) $o->id,
                    'name' => $o->name,
                    'type' => $o->type,
                    'price_adjustment' => (float) $o->price_adjustment,
                ])
                ->all();

            $toppings = $product->options
                ->where('type', 'topping')
                ->values()
                ->map(fn ($o) => [
                    'id' => (int) $o->id,
                    'name' => $o->name,
                    'type' => $o->type,
                    'price_adjustment' => (float) $o->price_adjustment,
                ])
                ->all();

            $productCatalog[(int) $product->id] = [
                'id' => (int) $product->id,
                'name' => $product->name,
                'description' => $product->description,
                'price' => (float) $product->price,
                'image' => $product->image ? asset('storage/' . $product->image) : '',
                'in_stock' => $product->hasSufficientStock(1),
                'sizes' => $sizes,
                'toppings' => $toppings,
            ];
        }
    }
    $firstCategoryId = $categories->first()?->id ? (int) $categories->first()->id : null;
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Menu - {{ $table->name }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/icon-192.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        function menuApp() {
            return {
                products: @js($productCatalog),
                checkoutUrl: @js(route('menu.checkout', $qr_token)),
                csrfToken: @js(csrf_token()),
                cart: [],
                isCheckingOut: false,
                checkoutError: '',
                checkoutSuccess: '',
                activeCategory: @js($firstCategoryId),
                optionModalOpen: false,
                cartModalOpen: false,
                currentProduct: null,
                selectedSizeId: null,
                selectedToppingIds: [],
                modalQuantity: 1,
                itemNote: '',

                openOptionModal(productId) {
                    const product = this.products[productId];
                    if (!product || !product.in_stock) return;

                    this.currentProduct = product;
                    this.selectedSizeId = product.sizes.length > 0 ? Number(product.sizes[0].id) : null;
                    this.selectedToppingIds = [];
                    this.modalQuantity = 1;
                    this.itemNote = '';
                    this.optionModalOpen = true;
                },

                incrementModalQty() {
                    if (this.modalQuantity < 50) {
                        this.modalQuantity += 1;
                    }
                },

                decrementModalQty() {
                    if (this.modalQuantity > 1) {
                        this.modalQuantity -= 1;
                    }
                },

                getOptionPrice() {
                    if (!this.currentProduct) return 0;
                    let total = Number(this.currentProduct.price || 0);

                    if (this.selectedSizeId !== null) {
                        const size = this.currentProduct.sizes.find(s => Number(s.id) === Number(this.selectedSizeId));
                        if (size) {
                            total += Number(size.price_adjustment || 0);
                        }
                    }

                    const selectedToppings = new Set(this.selectedToppingIds.map(Number));
                    for (const topping of this.currentProduct.toppings) {
                        if (selectedToppings.has(Number(topping.id))) {
                            total += Number(topping.price_adjustment || 0);
                        }
                    }

                    return Math.max(0, total);
                },

                addToCartWithOptions() {
                    if (!this.currentProduct || !this.currentProduct.in_stock) return;

                    const unitPrice = this.getOptionPrice();
                    const optionIds = [];
                    const optionNames = [];

                    if (this.selectedSizeId !== null) {
                        const size = this.currentProduct.sizes.find(s => Number(s.id) === Number(this.selectedSizeId));
                        if (size) {
                            optionIds.push(Number(size.id));
                            optionNames.push(size.name);
                        }
                    }

                    const selectedToppings = new Set(this.selectedToppingIds.map(Number));
                    for (const topping of this.currentProduct.toppings) {
                        if (selectedToppings.has(Number(topping.id))) {
                            optionIds.push(Number(topping.id));
                            optionNames.push(topping.name);
                        }
                    }

                    const cleanNote = this.itemNote.trim();
                    const sortedOptionIds = [...optionIds].sort((a, b) => a - b);
                    const signature = `${this.currentProduct.id}|${sortedOptionIds.join(',')}|${cleanNote}`;

                    const existing = this.cart.find(item => item.signature === signature);
                    if (existing) {
                        existing.quantity = Math.min(50, existing.quantity + this.modalQuantity);
                    } else {
                        this.cart.push({
                            cart_item_id: `${this.currentProduct.id}_${Date.now()}_${Math.random().toString(36).slice(2, 7)}`,
                            signature: signature,
                            id: Number(this.currentProduct.id),
                            name: this.currentProduct.name,
                            price: unitPrice,
                            quantity: this.modalQuantity,
                            option_ids: sortedOptionIds,
                            options_summary: optionNames.join(', '),
                            note: cleanNote,
                        });
                    }

                    this.checkoutError = '';
                    this.optionModalOpen = false;
                },

                incrementCartItem(cartItemId) {
                    const item = this.cart.find(i => i.cart_item_id === cartItemId);
                    if (item && item.quantity < 50) {
                        item.quantity += 1;
                    }
                },

                decrementCartItem(cartItemId) {
                    const item = this.cart.find(i => i.cart_item_id === cartItemId);
                    if (!item) return;
                    if (item.quantity > 1) {
                        item.quantity -= 1;
                    } else {
                        this.removeFromCart(cartItemId);
                    }
                },

                removeFromCart(cartItemId) {
                    this.cart = this.cart.filter(item => item.cart_item_id !== cartItemId);
                    if (this.cart.length === 0) {
                        this.cartModalOpen = false;
                        this.checkoutError = '';
                    }
                },

                get cartItemCount() {
                    return this.cart.reduce((total, item) => total + Number(item.quantity || 0), 0);
                },

                get cartTotal() {
                    return this.cart.reduce((total, item) => total + (Number(item.price) * Number(item.quantity)), 0);
                },

                formatCurrency(value) {
                    return new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(Number(value || 0));
                },

                formatAdjustment(value) {
                    const num = Number(value || 0);
                    if (num === 0) return '+0đ';
                    return (num > 0 ? '+' : '') + this.formatCurrency(num);
                },

                checkout() {
                    if (this.cart.length === 0 || this.isCheckingOut) return;

                    this.isCheckingOut = true;
                    this.checkoutError = '';
                    this.checkoutSuccess = '';

                    const payload = {
                        cart: this.cart.map(item => ({
                            id: item.id,
                            quantity: item.quantity,
                            option_ids: item.option_ids,
                            note: item.note || null,
                        })),
                    };

                    fetch(this.checkoutUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify(payload),
                    })
                    .then(async (res) => {
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            let message = data.message || 'Có lỗi xảy ra, vui lòng thử lại.';
                            if (data.errors) {
                                const firstErr = Object.values(data.errors).flat()[0];
                                if (firstErr) message = firstErr;
                            }
                            throw new Error(message);
                        }
                        return data;
                    })
                    .then((data) => {
                        if (data.success) {
                            this.cart = [];
                            this.cartModalOpen = false;
                            this.checkoutSuccess = 'Đã gửi yêu cầu đặt món tới bếp!';
                            alert('Đã gửi yêu cầu đặt món tới bếp!');
                        } else {
                            throw new Error(data.message || 'Có lỗi xảy ra, vui lòng thử lại.');
                        }
                    })
                    .catch((error) => {
                        this.checkoutError = error?.message || 'Không thể kết nối máy chủ, vui lòng thử lại.';
                        alert(this.checkoutError);
                    })
                    .finally(() => {
                        this.isCheckingOut = false;
                    });
                },
            };
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#f97316">
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').catch(() => {});
            });
        }
    </script>
</head>
<body class="bg-slate-50 pb-28 text-slate-800" x-data="menuApp()">

    <!-- Header Banner -->
    <header class="bg-orange-500 text-white p-6 rounded-b-3xl shadow-md relative overflow-hidden">
        <div class="relative z-10 flex justify-between items-center">
            <div class="flex items-center gap-3">
                <div class="bg-white rounded-2xl p-1.5 shadow-md flex-shrink-0">
                    <img src="{{ asset('images/logo.png') }}" alt="WRAITH COFFEE" class="w-9 h-9 object-contain">
                </div>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">WRAITH COFFEE</h1>
                    <p class="text-orange-100 mt-1 flex items-center gap-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.243-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        {{ $table->name }}
                    </p>
                </div>
            </div>
        </div>
        <div class="absolute -right-10 -top-10 w-40 h-40 bg-white/10 rounded-full blur-2xl"></div>
    </header>

    <!-- Success Notice -->
    <div x-show="checkoutSuccess" x-transition style="display: none;" class="mx-4 mt-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm font-medium flex justify-between items-center">
        <span x-text="checkoutSuccess"></span>
        <button @click="checkoutSuccess = ''" class="text-emerald-500 hover:text-emerald-700 font-bold px-2">&times;</button>
    </div>

    <!-- Category Tabs -->
    <div class="sticky top-0 z-30 bg-slate-50/90 backdrop-blur-md pt-4 pb-2 px-4 shadow-sm">
        <div class="flex overflow-x-auto gap-3 no-scrollbar pb-2">
            @foreach($categories as $category)
                <a href="#category-{{ $category->id }}"
                   @click="activeCategory = {{ (int) $category->id }}"
                   :class="activeCategory === {{ (int) $category->id }} ? 'bg-orange-500 text-white shadow-md' : 'bg-white text-slate-600 border border-slate-200'"
                   class="px-5 py-2 rounded-full whitespace-nowrap text-sm font-semibold transition-all duration-300">
                    {{ $category->name }}
                </a>
            @endforeach
        </div>
    </div>

    <!-- Product List -->
    <main class="px-4 mt-2 space-y-8">
        @foreach($categories as $category)
            <div id="category-{{ $category->id }}" class="scroll-mt-24 pt-2">
                <h2 class="text-xl font-bold mb-4 text-slate-800">{{ $category->name }}</h2>
                <div class="grid grid-cols-1 gap-4">
                    @foreach($category->products as $product)
                        @php
                            $inStock = $product->hasSufficientStock(1);
                        @endphp
                        <div class="bg-white p-3 rounded-2xl shadow-sm border border-slate-100 flex gap-4 transition-transform {{ $inStock ? 'active:scale-[0.98]' : 'opacity-70' }}">
                            <div class="relative flex-shrink-0">
                                @if($product->image)
                                    <img src="{{ asset('storage/' . $product->image) }}" class="w-28 h-28 rounded-xl object-cover shadow-sm border border-slate-100 {{ $inStock ? '' : 'grayscale' }}" alt="{{ $product->name }}">
                                @else
                                    <div class="w-28 h-28 bg-slate-50 rounded-xl flex items-center justify-center text-slate-300 border border-slate-100">
                                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                    </div>
                                @endif
                                @if(!$inStock)
                                    <span class="absolute top-1.5 left-1.5 bg-red-600 text-white text-[11px] font-bold px-2 py-0.5 rounded-full shadow">
                                        Hết hàng
                                    </span>
                                @endif
                            </div>

                            <div class="flex flex-col flex-1 justify-between py-1">
                                <div>
                                    <div class="flex items-start justify-between gap-2">
                                        <h3 class="font-bold text-slate-800 text-base leading-tight">{{ $product->name }}</h3>
                                        @if(!$inStock)
                                            <span class="shrink-0 bg-red-50 text-red-600 border border-red-200 text-[11px] font-semibold px-2 py-0.5 rounded-full">Hết nguyên liệu</span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-500 mt-1 line-clamp-2 leading-relaxed">{{ $product->description }}</p>
                                </div>
                                <div class="flex justify-between items-center mt-3">
                                    <span class="font-bold text-orange-500 text-lg"><span x-text="formatCurrency({{ (float) $product->price }})"></span></span>
                                    @if($inStock)
                                        <button type="button"
                                                @click="openOptionModal({{ (int) $product->id }})"
                                                class="bg-orange-100 text-orange-600 hover:bg-orange-200 px-4 py-1.5 rounded-full font-bold text-sm transition-colors">
                                            Chọn
                                        </button>
                                    @else
                                        <button type="button"
                                                disabled
                                                class="bg-slate-100 text-slate-400 px-4 py-1.5 rounded-full font-bold text-sm cursor-not-allowed">
                                            Hết hàng
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </main>

    <!-- Floating Cart Bar -->
    <div class="fixed bottom-4 left-4 right-4 z-40 transition-all duration-300 cursor-pointer"
         x-show="cart.length > 0"
         @click="cartModalOpen = true"
         style="display: none;">

        <div class="bg-slate-900 rounded-2xl p-4 flex justify-between items-center shadow-2xl">
            <div class="flex items-center gap-3">
                <div class="relative bg-slate-800 p-3 rounded-xl border border-slate-700">
                    <svg class="w-6 h-6 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                    <span class="absolute -top-2 -right-2 bg-orange-500 text-white text-xs font-bold w-6 h-6 flex items-center justify-center rounded-full shadow-md" x-text="cartItemCount"></span>
                </div>
                <div class="text-white">
                    <p class="text-xs text-slate-400 font-medium uppercase tracking-wider">Giỏ hàng</p>
                    <p class="font-bold text-lg" x-text="formatCurrency(cartTotal)"></p>
                </div>
            </div>
            <button type="button" class="bg-orange-500 hover:bg-orange-600 text-white px-5 py-2.5 rounded-xl font-bold shadow-lg shadow-orange-500/30 transition-all flex items-center gap-2">
                <span>Xem</span>
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </button>
        </div>
    </div>

    <!-- Options Modal -->
    <div x-show="optionModalOpen" class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 backdrop-blur-sm" style="display: none;">
        <div @click.away="optionModalOpen = false" x-show="optionModalOpen" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-full" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 translate-y-full" class="bg-white rounded-t-3xl p-6 w-full max-w-md max-h-[85vh] overflow-y-auto relative shadow-2xl pb-safe">

            <button type="button" @click="optionModalOpen = false" class="absolute top-5 right-5 text-slate-400 bg-slate-100 rounded-full p-1.5"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>

            <div class="flex items-center gap-4 mb-5 mt-2">
                <template x-if="currentProduct?.image">
                    <img :src="currentProduct?.image" class="w-20 h-20 rounded-2xl object-cover shadow-sm border border-slate-200">
                </template>
                <div>
                    <h3 class="text-xl font-black text-slate-800 mb-1" x-text="currentProduct?.name"></h3>
                    <p class="text-orange-500 font-bold text-lg" x-text="formatCurrency(currentProduct?.price)"></p>
                </div>
            </div>

            <div class="space-y-6">
                <!-- Dynamic Sizes -->
                <template x-if="currentProduct && currentProduct.sizes && currentProduct.sizes.length > 0">
                    <div>
                        <h4 class="font-bold text-sm text-slate-700 mb-3 uppercase tracking-wider flex justify-between">Kích cỡ</h4>
                        <div class="grid grid-cols-2 gap-3">
                            <template x-for="size in currentProduct.sizes" :key="size.id">
                                <label class="flex items-center justify-between p-3.5 border-2 rounded-xl cursor-pointer transition-colors" :class="Number(selectedSizeId) === Number(size.id) ? 'border-orange-500 bg-orange-50/50' : 'border-slate-100 hover:border-orange-200'">
                                    <div class="flex items-center gap-3">
                                        <input type="radio"
                                               name="product_size"
                                               :value="size.id"
                                               :checked="Number(selectedSizeId) === Number(size.id)"
                                               @change="selectedSizeId = Number(size.id)"
                                               class="w-5 h-5 text-orange-500 border-slate-300 focus:ring-orange-500">
                                        <span class="font-bold text-slate-700 text-sm" x-text="size.name"></span>
                                    </div>
                                    <span class="text-sm font-bold text-slate-500" x-text="formatAdjustment(size.price_adjustment)"></span>
                                </label>
                            </template>
                        </div>
                    </div>
                </template>

                <!-- Dynamic Toppings -->
                <template x-if="currentProduct && currentProduct.toppings && currentProduct.toppings.length > 0">
                    <div>
                        <h4 class="font-bold text-sm text-slate-700 mb-3 uppercase tracking-wider flex justify-between">Topping thêm <span class="text-slate-400 text-xs font-medium lowercase">Có thể chọn nhiều</span></h4>
                        <div class="space-y-3">
                            <template x-for="topping in currentProduct.toppings" :key="topping.id">
                                <label class="flex items-center justify-between p-3.5 border-2 border-slate-100 hover:border-orange-200 rounded-xl cursor-pointer hover:bg-orange-50/50 transition-colors">
                                    <div class="flex items-center gap-3">
                                        <input type="checkbox" x-model="selectedToppingIds" :value="topping.id" class="w-5 h-5 text-orange-500 rounded border-slate-300 focus:ring-orange-500">
                                        <span class="font-bold text-slate-700 text-sm" x-text="topping.name"></span>
                                    </div>
                                    <span class="text-sm font-bold text-slate-500" x-text="formatAdjustment(topping.price_adjustment)"></span>
                                </label>
                            </template>
                        </div>
                    </div>
                </template>

                <!-- Quantity Stepper -->
                <div class="flex items-center justify-between bg-slate-50 p-3.5 rounded-xl border border-slate-200">
                    <span class="font-bold text-sm text-slate-700 uppercase tracking-wider">Số lượng</span>
                    <div class="flex items-center gap-3">
                        <button type="button"
                                @click="decrementModalQty()"
                                :disabled="modalQuantity <= 1"
                                class="w-9 h-9 rounded-full bg-white border border-slate-200 text-slate-700 font-bold flex items-center justify-center hover:bg-slate-100 disabled:opacity-40">
                            -
                        </button>
                        <span class="font-black text-slate-800 w-6 text-center" x-text="modalQuantity"></span>
                        <button type="button"
                                @click="incrementModalQty()"
                                :disabled="modalQuantity >= 50"
                                class="w-9 h-9 rounded-full bg-orange-500 text-white font-bold flex items-center justify-center hover:bg-orange-600 disabled:opacity-40">
                            +
                        </button>
                    </div>
                </div>

                <!-- Note -->
                <div>
                    <h4 class="font-bold text-sm text-slate-700 mb-3 uppercase">Ghi chú</h4>
                    <textarea x-model="itemNote" maxlength="255" rows="2" class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:outline-none focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 transition-all font-medium placeholder:text-slate-400 text-sm" placeholder="Ghi chú thêm cho món (vd: ít ngọt, nhiều sữa)..."></textarea>
                </div>
            </div>

            <button type="button" @click="addToCartWithOptions()" class="w-full bg-orange-500 text-white font-bold py-4 rounded-xl mt-6 shadow-lg active:scale-[0.98] transition-all text-lg flex items-center justify-center gap-2">
                <span>Thêm vào giỏ</span>
                <span class="w-1.5 h-1.5 bg-white/50 rounded-full"></span>
                <span x-text="formatCurrency(getOptionPrice() * modalQuantity)"></span>
            </button>
        </div>
    </div>

    <!-- Cart Modal -->
    <div x-show="cartModalOpen" class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 backdrop-blur-sm" style="display: none;">
        <div @click.away="cartModalOpen = false" x-show="cartModalOpen" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-full" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 translate-y-full" class="bg-white rounded-t-3xl p-6 w-full max-w-md h-[80vh] flex flex-col relative shadow-2xl">

            <div class="flex justify-between items-center mb-4">
                <h3 class="text-2xl font-black text-slate-800">Giỏ hàng</h3>
                <button type="button" @click="cartModalOpen = false" class="text-slate-400 bg-slate-100 rounded-full p-1.5"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
            </div>

            <div x-show="checkoutError" style="display: none;" class="mb-4 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm font-medium" x-text="checkoutError"></div>

            <div class="flex-1 overflow-y-auto space-y-4 no-scrollbar pb-4">
                <template x-for="item in cart" :key="item.cart_item_id">
                    <div class="flex justify-between items-start border-b border-slate-100 pb-4 gap-3">
                        <div class="flex-1">
                            <h4 class="font-bold text-slate-800 text-base" x-text="item.name"></h4>
                            <p x-show="item.options_summary" class="text-xs text-slate-600 mt-1 font-medium" x-text="item.options_summary"></p>
                            <p x-show="item.note" class="text-xs text-slate-500 mt-0.5 italic" x-text="'Ghi chú: ' + item.note"></p>
                            <p class="text-orange-500 font-bold mt-1.5 text-sm" x-text="formatCurrency(item.price * item.quantity)"></p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <div class="flex items-center gap-1.5 bg-slate-100 rounded-xl p-1">
                                <button type="button"
                                        @click="decrementCartItem(item.cart_item_id)"
                                        class="w-7 h-7 rounded-lg bg-white text-slate-700 font-bold flex items-center justify-center shadow-sm hover:bg-slate-50">
                                    -
                                </button>
                                <span class="w-6 text-center font-bold text-sm text-slate-800" x-text="item.quantity"></span>
                                <button type="button"
                                        @click="incrementCartItem(item.cart_item_id)"
                                        :disabled="item.quantity >= 50"
                                        class="w-7 h-7 rounded-lg bg-white text-slate-700 font-bold flex items-center justify-center shadow-sm hover:bg-slate-50 disabled:opacity-40">
                                    +
                                </button>
                            </div>
                            <button type="button" @click="removeFromCart(item.cart_item_id)" class="text-red-400 hover:text-red-600 p-2 bg-red-50 hover:bg-red-100 rounded-xl transition-colors" title="Xóa món">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        </div>
                    </div>
                </template>
                <template x-if="cart.length === 0">
                    <div class="h-full flex flex-col items-center justify-center text-slate-400 space-y-4 mt-20">
                        <svg class="w-16 h-16 opacity-20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                        <p class="font-medium">Giỏ hàng trống</p>
                    </div>
                </template>
            </div>

            <div class="pt-4 border-t border-slate-100 mt-auto">
                <div class="flex justify-between items-end mb-4 px-2">
                    <span class="text-slate-500 font-bold">Tổng cộng</span>
                    <span class="text-3xl font-black text-slate-800" x-text="formatCurrency(cartTotal)"></span>
                </div>
                <button type="button" @click="checkout()" :disabled="isCheckingOut || cart.length === 0" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-bold py-4 rounded-xl shadow-lg transition-all flex items-center justify-center gap-2 text-lg disabled:opacity-50 disabled:active:scale-100 active:scale-[0.98]">
                    <span x-text="isCheckingOut ? 'Đang gửi bếp...' : 'Xác nhận Gọi Món'"></span>
                    <svg x-show="!isCheckingOut" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                </button>
            </div>
        </div>
    </div>
</body>
</html>
