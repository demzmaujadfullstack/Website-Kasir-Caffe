<?php
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../includes/auth.php';

requireAdmin();

// Get menu ID
if (!isset($_GET['id'])) {
    redirect('menu.php', 'error', 'ID menu tidak valid');
}

$id = intval($_GET['id']);

// Get menu data
$query = "SELECT * FROM menu WHERE id = $id";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) === 0) {
    redirect('menu.php', 'error', 'Menu tidak ditemukan');
}

$menu = mysqli_fetch_assoc($result);

// Get categories
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name']);
    $description = sanitize($_POST['description']);
    $category_id = intval($_POST['category_id']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $is_available = isset($_POST['is_available']) ? 1 : 0;
    
    // Validate
    if (empty($name) || empty($price) || $category_id == 0) {
        $error = "Nama, harga, dan kategori harus diisi";
    } else {
        // Update database
        $query = "UPDATE menu SET 
                  name = '$name',
                  description = '$description',
                  category_id = $category_id,
                  price = $price,
                  stock = $stock,
                  is_available = $is_available,
                  updated_at = NOW()
                  WHERE id = $id";
        
        if (mysqli_query($conn, $query)) {
            redirect('menu.php', 'success', 'Menu berhasil diperbarui');
        } else {
            $error = "Gagal memperbarui menu: " . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Menu - Kasir Cafe</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="navbar">
            <div class="container navbar-container">
                <h1 style="font-size: 1.5rem; color: var(--dark);">
                    <i class="fas fa-edit"></i> Edit Menu
                </h1>
                <?php include '../includes/user_menu.php'; ?>
            </div>
        </header>

        <div class="container">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-utensils"></i> Edit Menu: <?php echo $menu['name']; ?>
                    </h3>
                </div>
                
                <form method="POST" action="" style="padding: 1.5rem;">
                    <?php if (isset($error)): ?>
                    <div class="alert alert-error">
                        <?php echo $error; ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                        <!-- Left Column -->
                        <div>
                            <div class="form-group">
                                <label for="name" class="form-label">
                                    <i class="fas fa-utensils"></i> Nama Menu *
                                </label>
                                <input type="text" 
                                       id="name" 
                                       name="name" 
                                       class="form-control" 
                                       value="<?php echo $menu['name']; ?>"
                                       required>
                            </div>
                            
                            <div class="form-group">
                                <label for="category_id" class="form-label">
                                    <i class="fas fa-tags"></i> Kategori *
                                </label>
                                <select id="category_id" name="category_id" class="form-control form-select" required>
                                    <option value="0">Pilih Kategori</option>
                                    <?php 
                                    mysqli_data_seek($categories, 0);
                                    while($cat = mysqli_fetch_assoc($categories)): 
                                    ?>
                                    <option value="<?php echo $cat['id']; ?>"
                                        <?php echo $menu['category_id'] == $cat['id'] ? 'selected' : ''; ?>>
                                        <?php echo $cat['name']; ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="price" class="form-label">
                                    <i class="fas fa-money-bill-wave"></i> Harga (Rp) *
                                </label>
                                <input type="number" 
                                       id="price" 
                                       name="price" 
                                       class="form-control" 
                                       min="0" 
                                       step="500" 
                                       value="<?php echo $menu['price']; ?>"
                                       required>
                            </div>
                        </div>
                        
                        <!-- Right Column -->
                        <div>
                            <div class="form-group">
                                <label for="stock" class="form-label">
                                    <i class="fas fa-box"></i> Stok
                                </label>
                                <input type="number" 
                                       id="stock" 
                                       name="stock" 
                                       class="form-control" 
                                       min="0" 
                                       value="<?php echo $menu['stock']; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="description" class="form-label">
                                    <i class="fas fa-file-alt"></i> Deskripsi
                                </label>
                                <textarea id="description" 
                                          name="description" 
                                          class="form-control" 
                                          rows="4"><?php echo $menu['description']; ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label style="display: flex; align-items: center; gap: 0.5rem;">
                                    <input type="checkbox" 
                                           name="is_available" 
                                           id="is_available" 
                                           value="1" 
                                           <?php echo $menu['is_available'] ? 'checked' : ''; ?>>
                                    <span>Tersedia untuk dijual</span>
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div style="margin-top: 1.5rem; display: flex; gap: 1rem;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Menu
                        </button>
                        <a href="menu.php" class="btn btn-outline">
                            <i class="fas fa-times"></i> Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script src="../assets/js/script.js"></script>
</body>
</html>