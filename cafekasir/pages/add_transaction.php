<?php
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../includes/auth.php';

requireLogin();

$user = getUserData();

// Get available menu items
$menu_query = "SELECT m.*, c.name as category_name 
               FROM menu m 
               JOIN categories c ON m.category_id = c.id 
               WHERE m.is_available = 1 AND m.stock > 0
               ORDER BY c.name, m.name";
$menu_items = mysqli_query($conn, $menu_query);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name = sanitize($_POST['customer_name']);
    $payment_method = sanitize($_POST['payment_method']);
    $notes = sanitize($_POST['notes']);
    $cart_data = json_decode($_POST['cart_data'], true);
    $total_price = floatval($_POST['total_price']);
    $cash_paid = floatval($_POST['cash_paid']);
    
    // Validate
    if (empty($cart_data)) {
        $error = "Keranjang belanja kosong";
    } elseif ($cash_paid < $total_price) {
        $error = "Uang bayar tidak cukup";
    } else {
        // Calculate change
        $change_amount = $cash_paid - $total_price;
        
        // Generate transaction code
        $transaction_code = generateTransactionCode();
        
        // Start transaction
        mysqli_begin_transaction($conn);
        
        try {
            // Insert transaction
            $query = "INSERT INTO transactions 
                      (transaction_code, user_id, customer_name, total_price, cash_paid, change_amount, payment_method, notes) 
                      VALUES ('$transaction_code', {$user['id']}, '$customer_name', $total_price, $cash_paid, $change_amount, '$payment_method', '$notes')";
            
            if (!mysqli_query($conn, $query)) {
                throw new Exception("Gagal menyimpan transaksi");
            }
            
            $transaction_id = mysqli_insert_id($conn);
            
            // Insert transaction details and update stock
            foreach ($cart_data as $item) {
                $menu_id = intval($item['id']);
                $quantity = intval($item['quantity']);
                $unit_price = floatval($item['price']);
                $subtotal = $unit_price * $quantity;
                
                // Insert detail
                $detail_query = "INSERT INTO transaction_details 
                                (transaction_id, menu_id, quantity, unit_price, subtotal) 
                                VALUES ($transaction_id, $menu_id, $quantity, $unit_price, $subtotal)";
                
                if (!mysqli_query($conn, $detail_query)) {
                    throw new Exception("Gagal menyimpan detail transaksi");
                }
                
                // Update stock
                $update_stock = "UPDATE menu SET stock = stock - $quantity WHERE id = $menu_id";
                if (!mysqli_query($conn, $update_stock)) {
                    throw new Exception("Gagal update stok");
                }
            }
            
            // Commit transaction
            mysqli_commit($conn);
            
            // Show success with transaction details
            $_SESSION['last_transaction'] = [
                'code' => $transaction_code,
                'total' => $total_price,
                'cash' => $cash_paid,
                'change' => $change_amount
            ];
            
            redirect('add_transaction.php?success=1');
            
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir - Kasir Cafe</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .menu-card {
            background: white;
            border-radius: var(--border-radius-sm);
            padding: 1rem;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 2px solid transparent;
            cursor: pointer;
        }
        
        .menu-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary);
        }
        
        .menu-card.selected {
            border-color: var(--primary);
            background-color: #f0f9ff;
        }
        
        .menu-category {
            font-size: 0.75rem;
            color: var(--primary);
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 0.5rem;
        }
        
        .menu-name {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--dark);
        }
        
        .menu-price {
            color: var(--success);
            font-weight: 700;
            font-size: 1.1rem;
        }
        
        .menu-stock {
            font-size: 0.875rem;
            color: var(--gray);
        }
        
        .cart-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem;
            border-bottom: 1px solid var(--gray-light);
        }
        
        .cart-item:last-child {
            border-bottom: none;
        }
        
        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .quantity-btn {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: var(--light);
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        
        .quantity-input {
            width: 50px;
            text-align: center;
            border: 1px solid var(--gray-light);
            border-radius: 4px;
            padding: 0.25rem;
        }
    </style>
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="navbar">
            <div class="container navbar-container">
                <h1 style="font-size: 1.5rem; color: var(--dark);">
                    <i class="fas fa-cash-register"></i> Kasir
                </h1>
                <?php include '../includes/user_menu.php'; ?>
            </div>
        </header>

        <div class="container">
            <?php 
            if (isset($_GET['success']) && isset($_SESSION['last_transaction'])): 
                $last = $_SESSION['last_transaction'];
            ?>
            <div class="alert alert-success" style="animation: slideIn 0.5s ease;">
                <h4 style="margin-bottom: 0.5rem;">
                    <i class="fas fa-check-circle"></i> Transaksi Berhasil!
                </h4>
                <div style="background: white; padding: 1rem; border-radius: 8px; margin-top: 1rem;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div>
                            <div style="font-size: 0.875rem; color: var(--gray);">Kode Transaksi</div>
                            <div style="font-weight: 700; color: var(--primary);"><?php echo $last['code']; ?></div>
                        </div>
                        <div>
                            <div style="font-size: 0.875rem; color: var(--gray);">Total</div>
                            <div style="font-weight: 700;">Rp <?php echo number_format($last['total'], 0, ',', '.'); ?></div>
                        </div>
                        <div>
                            <div style="font-size: 0.875rem; color: var(--gray);">Uang Bayar</div>
                            <div style="font-weight: 700;">Rp <?php echo number_format($last['cash'], 0, ',', '.'); ?></div>
                        </div>
                        <div>
                            <div style="font-size: 0.875rem; color: var(--gray);">Kembalian</div>
                            <div style="font-weight: 700; color: var(--success);">Rp <?php echo number_format($last['change'], 0, ',', '.'); ?></div>
                        </div>
                    </div>
                </div>
                <div style="margin-top: 1rem;">
                    <a href="add_transaction.php" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Transaksi Baru
                    </a>
                    <a href="transactions.php?detail=<?php echo $last['code']; ?>" class="btn btn-success btn-sm">
                        <i class="fas fa-receipt"></i> Cetak Struk
                    </a>
                </div>
            </div>
            <?php 
            unset($_SESSION['last_transaction']);
            endif; 
            ?>
            
            <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
            <?php endif; ?>

            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;">
                <!-- Menu Section -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-utensils"></i> Pilih Menu
                        </h3>
                    </div>
                    
                    <!-- Search -->
                    <div style="padding: 1rem 1.5rem; border-bottom: 1px solid var(--gray-light);">
                        <div class="search-group">
                            <div class="search-input">
                                <input type="text" 
                                       id="menuSearch" 
                                       class="form-control" 
                                       placeholder="Cari menu...">
                            </div>
                            <select id="categoryFilter" class="form-control form-select" style="width: 200px;">
                                <option value="all">Semua Kategori</option>
                                <?php 
                                $cats = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");
                                while($cat = mysqli_fetch_assoc($cats)): 
                                ?>
                                <option value="<?php echo $cat['name']; ?>"><?php echo $cat['name']; ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Menu Grid -->
                    <div style="padding: 1.5rem; max-height: 500px; overflow-y: auto;">
                        <div class="menu-grid" id="menuContainer">
                            <?php while($menu = mysqli_fetch_assoc($menu_items)): ?>
                            <div class="menu-card" 
                                 data-name="<?php echo strtolower($menu['name']); ?>"
                                 data-category="<?php echo $menu['category_name']; ?>"
                                 onclick="addToCart(<?php echo $menu['id']; ?>, '<?php echo addslashes($menu['name']); ?>', <?php echo $menu['price']; ?>, <?php echo $menu['stock']; ?>)">
                                <div class="menu-category"><?php echo $menu['category_name']; ?></div>
                                <div class="menu-name"><?php echo $menu['name']; ?></div>
                                <div class="menu-price">Rp <?php echo number_format($menu['price'], 0, ',', '.'); ?></div>
                                <div class="menu-stock">Stok: <?php echo $menu['stock']; ?></div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                        
                        <?php if (mysqli_num_rows($menu_items) === 0): ?>
                        <div style="text-align: center; padding: 3rem; color: var(--gray);">
                            <i class="fas fa-utensils fa-3x" style="margin-bottom: 1rem;"></i>
                            <div>Tidak ada menu tersedia</div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Cart Section -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-shopping-cart"></i> Keranjang
                            <span id="cartCount" class="badge badge-primary" style="margin-left: 0.5rem;">0</span>
                        </h3>
                    </div>
                    
                    <form method="POST" action="" style="padding: 1.5rem;" id="transactionForm">
                        <!-- Cart Items -->
                        <div id="cartItems" style="max-height: 300px; overflow-y: auto; margin-bottom: 1.5rem;">
                            <div id="emptyCart" style="text-align: center; padding: 3rem; color: var(--gray);">
                                <i class="fas fa-shopping-cart fa-3x" style="margin-bottom: 1rem;"></i>
                                <div>Keranjang kosong</div>
                            </div>
                        </div>
                        
                        <!-- Summary -->
                        <div style="background: var(--light); padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                <span>Total Item:</span>
                                <span id="totalItems">0</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                <span>Subtotal:</span>
                                <span id="subtotal">Rp 0</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; font-weight: 700; font-size: 1.1rem;">
                                <span>Total:</span>
                                <span id="totalPrice">Rp 0</span>
                            </div>
                        </div>
                        
                        <!-- Customer Info -->
                        <div class="form-group">
                            <label for="customer_name" class="form-label">
                                <i class="fas fa-user"></i> Nama Pelanggan
                            </label>
                            <input type="text" 
                                   id="customer_name" 
                                   name="customer_name" 
                                   class="form-control" 
                                   placeholder="Pelanggan umum">
                        </div>
                        
                        <!-- Payment -->
                        <div class="form-group">
                            <label for="payment_method" class="form-label">
                                <i class="fas fa-credit-card"></i> Metode Pembayaran
                            </label>
                            <select id="payment_method" name="payment_method" class="form-control form-select">
                                <option value="cash">Tunai</option>
                                <option value="debit">Debit Card</option>
                                <option value="credit">Credit Card</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="cash_paid" class="form-label">
                                <i class="fas fa-money-bill-wave"></i> Uang Bayar (Rp) *
                            </label>
                            <input type="number" 
                                   id="cash_paid" 
                                   name="cash_paid" 
                                   class="form-control" 
                                   min="0" 
                                   required>
                        </div>
                        
                        <div style="background: var(--warning); color: white; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
                            <div style="display: flex; justify-content: space-between; font-weight: 700;">
                                <span>Kembalian:</span>
                                <span id="changeAmount">Rp 0</span>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="notes" class="form-label">
                                <i class="fas fa-sticky-note"></i> Catatan
                            </label>
                            <textarea id="notes" 
                                      name="notes" 
                                      class="form-control" 
                                      rows="2"
                                      placeholder="Catatan tambahan..."></textarea>
                        </div>
                        
                        <!-- Hidden inputs -->
                        <input type="hidden" id="cartData" name="cart_data">
                        <input type="hidden" id="total_price" name="total_price">
                        
                        <button type="submit" 
                                class="btn btn-primary" 
                                style="width: 100%; padding: 1rem; font-size: 1.1rem;"
                                id="submitBtn"
                                disabled>
                            <i class="fas fa-check"></i> Proses Pembayaran
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Cart management
        let cart = [];
        
        // Search functionality
        document.getElementById('menuSearch').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const categoryFilter = document.getElementById('categoryFilter').value;
            filterMenu(searchTerm, categoryFilter);
        });
        
        document.getElementById('categoryFilter').addEventListener('change', function() {
            const searchTerm = document.getElementById('menuSearch').value.toLowerCase();
            filterMenu(searchTerm, this.value);
        });
        
        function filterMenu(searchTerm, category) {
            const menuCards = document.querySelectorAll('.menu-card');
            menuCards.forEach(card => {
                const name = card.dataset.name;
                const itemCategory = card.dataset.category;
                
                const matchesSearch = name.includes(searchTerm);
                const matchesCategory = category === 'all' || itemCategory === category;
                
                if (matchesSearch && matchesCategory) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }
        
        function addToCart(id, name, price, stock) {
            // Check if item already in cart
            const existingItem = cart.find(item => item.id === id);
            
            if (existingItem) {
                if (existingItem.quantity < stock) {
                    existingItem.quantity++;
                } else {
                    alert('Stok tidak cukup!');
                    return;
                }
            } else {
                cart.push({
                    id: id,
                    name: name,
                    price: price,
                    quantity: 1,
                    stock: stock
                });
            }
            
            updateCart();
        }
        
        function updateCart() {
            const cartItems = document.getElementById('cartItems');
            const emptyCart = document.getElementById('emptyCart');
            const cartCount = document.getElementById('cartCount');
            const totalItems = document.getElementById('totalItems');
            const subtotal = document.getElementById('subtotal');
            const totalPrice = document.getElementById('totalPrice');
            const submitBtn = document.getElementById('submitBtn');
            
            // Clear cart display
            cartItems.innerHTML = '';
            
            if (cart.length === 0) {
                emptyCart.style.display = 'block';
                cartCount.textContent = '0';
                totalItems.textContent = '0';
                subtotal.textContent = 'Rp 0';
                totalPrice.textContent = 'Rp 0';
                submitBtn.disabled = true;
                return;
            }
            
            emptyCart.style.display = 'none';
            
            let totalQuantity = 0;
            let totalAmount = 0;
            
            // Add cart items
            cart.forEach((item, index) => {
                const itemTotal = item.price * item.quantity;
                totalQuantity += item.quantity;
                totalAmount += itemTotal;
                
                const itemElement = document.createElement('div');
                itemElement.className = 'cart-item';
                itemElement.innerHTML = `
                    <div>
                        <div style="font-weight: 600; margin-bottom: 0.25rem;">${item.name}</div>
                        <div style="font-size: 0.875rem; color: var(--gray);">
                            Rp ${item.price.toLocaleString('id-ID')} × ${item.quantity}
                        </div>
                    </div>
                    <div>
                        <div style="font-weight: 700; color: var(--success); margin-bottom: 0.5rem;">
                            Rp ${itemTotal.toLocaleString('id-ID')}
                        </div>
                        <div class="quantity-controls">
                            <button type="button" class="quantity-btn" onclick="updateQuantity(${index}, -1)">
                                <i class="fas fa-minus"></i>
                            </button>
                            <input type="number" 
                                   class="quantity-input" 
                                   value="${item.quantity}" 
                                   min="1" 
                                   max="${item.stock}"
                                   onchange="updateQuantityInput(${index}, this.value)">
                            <button type="button" class="quantity-btn" onclick="updateQuantity(${index}, 1)">
                                <i class="fas fa-plus"></i>
                            </button>
                            <button type="button" 
                                    class="quantity-btn" 
                                    style="color: var(--danger); margin-left: 0.5rem;"
                                    onclick="removeFromCart(${index})">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                `;
                cartItems.appendChild(itemElement);
            });
            
            // Update totals
            cartCount.textContent = cart.length;
            totalItems.textContent = totalQuantity;
            subtotal.textContent = `Rp ${totalAmount.toLocaleString('id-ID')}`;
            totalPrice.textContent = `Rp ${totalAmount.toLocaleString('id-ID')}`;
            
            // Update hidden inputs
            document.getElementById('cartData').value = JSON.stringify(cart);
            document.getElementById('total_price').value = totalAmount;
            
            // Enable submit button
            submitBtn.disabled = false;
            
            // Update change amount
            updateChange();
        }
        
        function updateQuantity(index, delta) {
            const newQuantity = cart[index].quantity + delta;
            
            if (newQuantity >= 1 && newQuantity <= cart[index].stock) {
                cart[index].quantity = newQuantity;
                updateCart();
            }
        }
        
        function updateQuantityInput(index, value) {
            const newQuantity = parseInt(value);
            
            if (!isNaN(newQuantity) && newQuantity >= 1 && newQuantity <= cart[index].stock) {
                cart[index].quantity = newQuantity;
                updateCart();
            }
        }
        
        function removeFromCart(index) {
            if (confirm('Hapus item dari keranjang?')) {
                cart.splice(index, 1);
                updateCart();
            }
        }
        
        function updateChange() {
            const cashPaid = parseFloat(document.getElementById('cash_paid').value) || 0;
            const totalPrice = parseFloat(document.getElementById('total_price').value) || 0;
            const change = cashPaid - totalPrice;
            
            const changeElement = document.getElementById('changeAmount');
            
            if (change >= 0) {
                changeElement.textContent = `Rp ${change.toLocaleString('id-ID')}`;
                changeElement.style.color = 'white';
            } else {
                changeElement.textContent = `-Rp ${Math.abs(change).toLocaleString('id-ID')}`;
                changeElement.style.color = '#ffcccc';
            }
        }
        
        // Initialize
        document.getElementById('cash_paid').addEventListener('input', updateChange);
        updateCart();
        
        // Form validation
        document.getElementById('transactionForm').addEventListener('submit', function(e) {
            const cashPaid = parseFloat(document.getElementById('cash_paid').value) || 0;
            const totalPrice = parseFloat(document.getElementById('total_price').value) || 0;
            
            if (cashPaid < totalPrice) {
                e.preventDefault();
                alert('Uang bayar tidak cukup!');
                return false;
            }
            
            if (cart.length === 0) {
                e.preventDefault();
                alert('Keranjang belanja kosong!');
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>