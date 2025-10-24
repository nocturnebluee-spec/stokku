<?php
session_start();

// --- PENJAGA KEAMANAN & PENGAMBILAN DATA ---
if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
    header("Location: login.php");
    exit;
}
if (!in_array($_SESSION['user_role'], ['admin', 'kasir'])) {
    die("AKSES DITOLAK: Anda tidak memiliki izin untuk mengakses halaman ini.");
}
$currentPage = 'pos'; 
require_once 'koneksi.php';
$products_from_db = [];

$sql = "SELECT barang_id, barang_nama, barang_harga_jual, barang_stok, barang_gambar FROM barang WHERE barang_status = 1";
$result = mysqli_query($koneksi, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $gambar_path = 'assets/placeholder.png'; // Gambar default
        if (!empty($row['barang_gambar']) && file_exists('uploads/' . $row['barang_gambar'])) {
            $gambar_path = 'uploads/' . $row['barang_gambar'];
        }

        $products_from_db[] = [
            'id' => (int)$row['barang_id'], 
            'name' => $row['barang_nama'], 
            'price' => (float)$row['barang_harga_jual'],
            'stock' => (int)$row['barang_stok'], 
            'image' => $gambar_path 
        ];
    }
}
$products_json = json_encode($products_from_db);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Stokku - POS</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Source+Code+Pro:wght@400;500&display=swap" rel="stylesheet">
    
    <style>
:root { 
    --primary-color: #6b7280; /* abu tua untuk highlight / tombol */
    --light-grey-bg: #f7f8fa; 
    --white: #ffffff; 
    --dark-text: #343a40; 
    --light-text: #6b7280; 
    --border-color: #e5e7eb;
    --success-green: #10b981; 
    --sidebar-width: 260px;
    --cart-bg-color: #f3f4f6; 
    --card-shadow: rgba(0,0,0,0.05);
}
*, *::before, *::after { box-sizing: border-box; }
body { font-family: 'Poppins', sans-serif; background: var(--light-grey-bg); color: var(--dark-text); font-size: 14px; margin: 0; }
.main-wrapper { display: flex; }

/* Sidebar */
.sidebar { width: var(--sidebar-width); background-color: var(--white); padding: 30px 25px; height: 100vh; position: fixed; left: 0; top: 0; border-right: 1px solid var(--border-color); display: flex; flex-direction: column; box-shadow: 2px 0 15px var(--card-shadow); }
.sidebar-nav li a { display: flex; align-items: center; padding: 14px 18px; color: var(--light-text); text-decoration: none; border-radius: 12px; margin-bottom: 6px; font-weight: 500; transition: all 0.3s ease; }
.sidebar-nav li a.active, .sidebar-nav li a:hover { background-color: var(--primary-color); color: var(--white); box-shadow: 0 6px 20px rgba(0,0,0,0.05); }

/* Main Content */
.main-content { margin-left: var(--sidebar-width); width: calc(100% - var(--sidebar-width)); padding: 30px; }
.page-header h2 { font-size: 28px; font-weight: 700; color: var(--dark-text); letter-spacing: 0.5px; }

/* POS Modern Putih-Abu */
.pos-container { display: grid; grid-template-columns: 2fr 1fr; gap: 30px; height: calc(100vh - 120px); }
.product-list-section { display: flex; flex-direction: column; overflow: hidden; }
.product-search input { width: 100%; border: none; background-color: var(--white); border-radius: 14px; padding: 12px 15px 12px 45px; font-size: 15px; box-shadow: 0 4px 12px var(--card-shadow); transition: all 0.3s ease; }
.product-search input:focus { outline: none; box-shadow: 0 6px 18px rgba(0,0,0,0.08); }

.product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 20px; overflow-y: auto; padding: 10px 5px; scrollbar-width: thin; scrollbar-color: rgba(100,116,139,0.3) transparent; }
.product-grid::-webkit-scrollbar { width: 6px; }
.product-grid::-webkit-scrollbar-thumb { background-color: rgba(100,116,139,0.3); border-radius: 10px; }

.pos-product-card { background-color: var(--white); border-radius: 16px; padding: 12px; text-align: left; cursor: pointer; transition: transform 0.3s ease, box-shadow 0.3s ease; display: flex; flex-direction: column; justify-content: space-between; box-shadow: 0 4px 12px var(--card-shadow); }
.pos-product-card:hover { transform: translateY(-6px); box-shadow: 0 8px 20px rgba(0,0,0,0.08); }
.pos-product-card.disabled { opacity: 0.5; cursor: not-allowed; background-color: #f0f2f5; }
.pos-product-card img { width: 100%; height: 120px; object-fit: cover; border-radius: 12px; margin-bottom: 10px; }
.pos-product-card h6 { font-size: 15px; font-weight: 600; margin: 0 0 5px 0; color: var(--dark-text); }
.pos-product-card .price { font-size: 14px; color: var(--primary-color); font-weight: 600; }
.pos-product-card .stock { font-size: 12px; color: var(--light-text); }

/* Cart */
.cart-section { background-color: var(--white); padding: 30px; border-radius: 20px; display: flex; flex-direction: column; color: var(--dark-text); box-shadow: 0 6px 20px rgba(0,0,0,0.06); }
.cart-section h4 { font-weight: 700; margin: 0 0 25px 0; font-size: 26px; }
.cart-items { flex-grow: 1; overflow-y: auto; margin-right: -15px; padding-right: 15px; scrollbar-width: thin; scrollbar-color: rgba(100,116,139,0.3) transparent; }
.cart-items::-webkit-scrollbar { width: 6px; }
.cart-items::-webkit-scrollbar-thumb { background-color: rgba(100,116,139,0.3); border-radius: 10px; }

.cart-item { background: #f9fafb; color: var(--dark-text); padding: 15px; border-radius: 14px; margin-bottom: 15px; display: flex; align-items: center; gap: 15px; transition: all 0.2s; }
.cart-item:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.06); }
.cart-item img { width: 50px; height: 50px; border-radius: 10px; object-fit: cover; }
.cart-item-details { flex-grow: 1; }
.qty-btn { cursor: pointer; font-weight: 600; font-size: 20px; line-height: 1; transition: color 0.2s; }
.qty-btn:hover { color: var(--primary-color); }

.cart-summary { background: #f9fafb; color: var(--dark-text); border-radius: 16px; padding: 24px; margin-top: 20px; }
.cart-total { display: flex; justify-content: space-between; font-weight: 700; font-size: 22px; margin-bottom: 20px; }
#checkout-button { background-color: var(--primary-color); color: #fff; font-weight: 600; border: none; border-radius: 12px; padding: 14px; cursor: pointer; transition: all 0.3s; }
#checkout-button:hover { background-color: #4b5563; }
#cancel-button { background-color: transparent; border: 1px solid var(--primary-color); color: var(--primary-color); border-radius: 12px; padding: 14px; cursor: pointer; transition: all 0.3s; }
#cancel-button:hover { background-color: rgba(107,114,128,0.1); }

/* Modals */
.modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(52,58,64,0.6); display: none; justify-content: center; align-items: center; z-index: 1000; }
.modal-overlay.visible { display: flex; }
.modal-content { background-color: #fff; width: 440px; padding: 30px; border-radius: 16px; box-shadow: 0 12px 30px rgba(0,0,0,0.15); }
.modal-buttons .btn { flex: 1; font-family: 'Poppins', sans-serif; font-weight: 600; border-radius: 12px; }

.receipt-content { font-family: 'Source Code Pro', monospace; color: #000; font-size: 14px; }
        .receipt-content h2, .receipt-content .store-info, .receipt-content .footer { text-align: center; }
        .receipt-content h2 { margin: 0 0 15px 0; font-size: 20px; }
        .receipt-content .store-info p { margin: 2px 0; }
        .receipt-content .row { display: flex; justify-content: space-between; margin-bottom: 6px; }
        .receipt-content .separator { border-top: 1px dashed #000; margin: 15px 0; }
        .payment-modal-header { text-align: center; margin-bottom: 20px; }
        .payment-modal-header h3 { font-size: 22px; font-weight: 600; margin-bottom: 5px; }
        .payment-modal-total { font-size: 16px; color: var(--light-text); }
        .payment-input-group { margin-bottom: 15px; }
        .payment-input-group label { display: block; font-weight: 500; margin-bottom: 8px; }
        .payment-input-group input { width: 100%; padding: 12px; font-size: 20px; border-radius: 6px; border: 1px solid var(--border-color); text-align: right; }
        .payment-change-display { text-align: right; font-size: 18px; }
        .payment-change-display span { font-weight: 600; color: #16a34a; }
</style>

    <style media="print">
        body * { visibility: hidden; }
        .modal-receipt-content, .modal-receipt-content * { visibility: visible; }
        .modal-receipt-content { position: absolute; left: 0; top: 0; width: 100%; margin: 0; padding: 1cm; box-shadow: none; }
        .modal-buttons { display: none !important; }
    </style>
</head>
<body>
   
   <div class="main-wrapper">
        <?php include 'sidebar.php'; ?>
        
        <main class="main-content">
             <header class="page-header">
                <h2>Point of Sale</h2>
            </header>
            <div class="pos-container">
                <div class="product-list-section">
                    <div class="product-search"><i class="fas fa-search"></i><input type="text" id="productSearchInput" placeholder="Cari Produk..."></div>
                    <div class="product-grid" id="product-grid"></div>
                </div>
                <div class="cart-section">
                    <h4>Keranjang</h4>
                    <div class="cart-items" id="cart-items"></div>
                    <div class="cart-summary">
                        <div class="cart-total"><span>Total:</span><span id="cart-total">Rp 0</span></div>
                        <div class="d-grid gap-2">
                            <button id="checkout-button" class="btn btn-light btn-lg">Checkout</button>
                            <button id="cancel-button" class="btn btn-outline-light btn-lg">Batalkan Transaksi</button>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <div id="payment-modal" class="modal-overlay">
        <div class="modal-content">
            <div class="payment-modal-header">
                <h3>Detail Pembayaran</h3>
                <p class="payment-modal-total" id="payment-total">Total Belanja: Rp 0</p>
            </div>
            <div class="payment-input-group">
                <label for="payment-input">Jumlah Bayar (Rp)</label>
                <input type="number" id="payment-input" placeholder="0">
            </div>
            <div class="payment-change-display">
                Kembali: <span id="payment-change">Rp 0</span>
            </div>
            <div class="modal-buttons">
                <button id="cancel-payment-btn" class="btn btn-secondary">Batal</button>
                <button id="process-payment-btn" class="btn btn-primary">Bayar Sekarang</button>
            </div>
        </div>
    </div>
    
    <!-- Modal untuk Struk  -->
    <div id="receipt-modal" class="modal-overlay">
        <div id="receipt-modal-content" class="modal-content modal-receipt-content"></div>
    </div>

    <!-- JavaScript  -->
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const products = <?php echo $products_json; ?>;
        let cart = []; let grandTotal = 0;
        
        const productGrid = document.getElementById('product-grid');
        const cartItemsContainer = document.getElementById('cart-items');
        const cartTotalElement = document.getElementById('cart-total');
        const productSearchInput = document.getElementById('productSearchInput');
        const cancelButton = document.getElementById('cancel-button');
        const checkoutButton = document.getElementById('checkout-button');

        const paymentModal = document.getElementById('payment-modal');
        const paymentTotal = document.getElementById('payment-total');
        const paymentInput = document.getElementById('payment-input');
        const paymentChange = document.getElementById('payment-change');
        const cancelPaymentBtn = document.getElementById('cancel-payment-btn');
        const processPaymentBtn = document.getElementById('process-payment-btn');
        const receiptModal = document.getElementById('receipt-modal');
        const receiptModalContent = document.getElementById('receipt-modal-content');
        
        const formatRupiah = (number) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(number);

        const renderProducts = (filteredProducts) => {
            productGrid.innerHTML = '';
            const productsToRender = filteredProducts || products;
            productsToRender.forEach(product => {
                const cartItem = cart.find(item => item.id === product.id);
                const remainingStock = cartItem ? product.stock - cartItem.quantity : product.stock;
                const productCard = document.createElement('div');
                productCard.className = 'pos-product-card';
                productCard.dataset.productId = product.id;
                if (remainingStock <= 0) productCard.classList.add('disabled');
                productCard.innerHTML = `<img src="${product.image}" alt="${product.name}"><h6 class="name">${product.name}</h6><p class="price">${formatRupiah(product.price)}</p><p class="stock">Stok: ${remainingStock}</p>`;
                productGrid.appendChild(productCard);
            });
        };
        const renderCart = () => {
             cartItemsContainer.innerHTML = ''; grandTotal = 0;
             if (cart.length === 0) {
                 cartItemsContainer.innerHTML = '<p style="text-align: center; opacity: 0.7;">Keranjang Anda kosong.</p>';
             } else {
                 cart.forEach(cartItem => {
                     const product = products.find(p => p.id === cartItem.id);
                     const itemElement = document.createElement('div');
                     itemElement.className = 'cart-item';
                     itemElement.innerHTML = `<img src="${product.image}" alt="${product.name}"><div class="cart-item-details"><h6 class="cart-item-name">${product.name}</h6><p class="cart-item-price">${formatRupiah(product.price)}</p></div><div class="cart-item-actions"><span class="qty-btn decrease-qty" data-id="${product.id}">-</span><b>${cartItem.quantity}</b><span class="qty-btn increase-qty" data-id="${product.id}">+</span></div>`;
                     cartItemsContainer.appendChild(itemElement);
                     grandTotal += product.price * cartItem.quantity;
                 });
             }
             cartTotalElement.textContent = formatRupiah(grandTotal);
             checkoutButton.disabled = cart.length === 0;
        };
        const addToCart = (productId) => {
            const product = products.find(p => p.id === productId);
            const cartItem = cart.find(item => item.id === productId);
            const currentStockInCart = cartItem ? cartItem.quantity : 0;
            if (product.stock > currentStockInCart) {
                if (cartItem) { cartItem.quantity++; } else { cart.push({ id: productId, quantity: 1 }); }
            } else { alert('Stok produk tidak mencukupi!'); }
            renderCart();
            renderProducts();
        };
        const increaseQuantity = (productId) => { addToCart(productId); };
        const decreaseQuantity = (productId) => {
            const cartItemIndex = cart.findIndex(item => item.id === productId);
            if (cartItemIndex > -1) {
                if (cart[cartItemIndex].quantity > 1) { cart[cartItemIndex].quantity--; } 
                else { cart.splice(cartItemIndex, 1); }
            }
            renderCart();
            renderProducts();
        };
        productGrid.addEventListener('click', (e) => {
            const card = e.target.closest('.pos-product-card');
            if (card && !card.classList.contains('disabled')) { addToCart(parseInt(card.dataset.productId)); }
        });
        cartItemsContainer.addEventListener('click', (e) => {
            const target = e.target;
            const productId = parseInt(target.dataset.id);
            if (target.classList.contains('increase-qty')) { increaseQuantity(productId); }
            if (target.classList.contains('decrease-qty')) { decreaseQuantity(productId); }
        });
        productSearchInput.addEventListener('input', (e) => {
            const searchTerm = e.target.value.toLowerCase();
            const filteredProducts = products.filter(p => p.name.toLowerCase().includes(searchTerm));
            renderProducts(filteredProducts);
        });
        cancelButton.addEventListener('click', () => {
            if (cart.length > 0 && confirm('Yakin ingin mengosongkan keranjang?')) {
                cart = []; renderCart(); renderProducts();
            }
        });
        const generateReceiptHtml = (data) => {
            let itemsHtml = '';
            data.items.forEach(item => {
                itemsHtml += `<div class="row"><span>${item.qty}x ${item.nama}</span><span>${formatRupiah(item.harga)}</span></div>`;
            });
            return `
                <div class="receipt-content">
                    <h2>Struk Belanja</h2><div class="separator"></div>
                    <section class="store-info"><p><strong>${data.nama_toko}</strong></p><p>${data.alamat_toko}</p></section><div class="separator"></div>
                    <section class="transaction-info"><div class="row"><span>Tanggal</span><span>${data.tanggal}</span></div><div class="row"><span>Kasir</span><span>${data.kasir}</span></div></section><div class="separator"></div>
                    <section class="items-table">${itemsHtml}</section><div class="separator"></div>
                    <section class="summary-table">
                        <div class="row"><span>Subtotal :</span><span>${formatRupiah(data.subtotal)}</span></div>
                        <div class="row"><span>Bayar :</span><span>${formatRupiah(data.bayar)}</span></div>
                        <div class="row"><span>Kembali :</span><span>${formatRupiah(data.kembali)}</span></div>
                    </section>
                    <div class="separator" style="border-style: solid; margin: 20px 0;"></div>
                    <footer class="footer"><p>Terima Kasih Telah Berbelanja !</p></footer>
                </div>
                <div class="modal-buttons"><button id="modal-print-btn" class="btn btn-primary">Cetak</button><button id="modal-close-btn" class="btn btn-secondary">Tutup</button></div>
            `;
        };
        receiptModal.addEventListener('click', (e) => {
            if (e.target.id === 'modal-close-btn' || e.target === receiptModal) {
                receiptModal.classList.remove('visible');
                setTimeout(() => { window.location.reload(); }, 200);
            }
            if (e.target.id === 'modal-print-btn') { window.print(); }
        });

        checkoutButton.addEventListener('click', () => {
            if (cart.length === 0) return;
            paymentTotal.textContent = "Total Belanja: " + formatRupiah(grandTotal);
            paymentInput.value = grandTotal; 
            paymentChange.textContent = "Rp 0";
            processPaymentBtn.disabled = false;
            paymentModal.classList.add('visible');
            paymentInput.focus();
        });

        paymentInput.addEventListener('input', () => {
            const amountPaid = parseFloat(paymentInput.value) || 0;
            const change = amountPaid - grandTotal;
            if (change >= 0) {
                paymentChange.textContent = formatRupiah(change);
                processPaymentBtn.disabled = false;
            } else {
                paymentChange.textContent = "Rp 0";
                processPaymentBtn.disabled = true;
            }
        });
        
        cancelPaymentBtn.addEventListener('click', () => {
            paymentModal.classList.remove('visible');
        });

        processPaymentBtn.addEventListener('click', () => {
            const paymentAmount = parseFloat(paymentInput.value);
            if (isNaN(paymentAmount) || paymentAmount < grandTotal) {
                alert("Jumlah pembayaran tidak valid atau kurang.");
                return;
            }
            processPaymentBtn.disabled = true;
            processPaymentBtn.innerHTML = 'Memproses...';
            
            fetch('pos_checkout.php', { 
                method: 'POST', headers: { 'Content-Type': 'application/json' }, 
                body: JSON.stringify({ cart: cart, payment: paymentAmount }) 
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.receipt_data) {
                    paymentModal.classList.remove('visible'); 
                    receiptModalContent.innerHTML = generateReceiptHtml(data.receipt_data);
                    receiptModal.classList.add('visible');
                } else {
                    throw new Error(data.message || 'Terjadi kegagalan.');
                }
            })
            .catch(error => { alert('Transaksi Gagal: ' + error.message); })
            .finally(() => {
                processPaymentBtn.disabled = false;
                processPaymentBtn.innerHTML = 'Bayar Sekarang';
            });
        });
        
        renderProducts();
        renderCart();
    });
    </script>
</body>
</html>