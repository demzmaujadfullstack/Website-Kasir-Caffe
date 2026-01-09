<?php
require_once '../config/database.php';
require_once '../config/functions.php';
require_once '../includes/auth.php';

requireAdmin();

// Handle actions
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Don't delete self
    if ($id == $_SESSION['user_id']) {
        redirect('users.php', 'error', 'Tidak bisa menghapus akun sendiri');
    }
    
    // Soft delete (set is_active = 0)
    $query = "UPDATE users SET is_active = 0 WHERE id = $id";
    if (mysqli_query($conn, $query)) {
        redirect('users.php', 'success', 'User berhasil dinonaktifkan');
    } else {
        redirect('users.php', 'error', 'Gagal menonaktifkan user');
    }
}

if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    $query = "UPDATE users SET is_active = NOT is_active WHERE id = $id";
    mysqli_query($conn, $query);
    redirect('users.php', 'success', 'Status user berhasil diubah');
}

// Search
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$role = isset($_GET['role']) ? sanitize($_GET['role']) : '';

// Build query
$query = "SELECT * FROM users WHERE 1=1";

if (!empty($search)) {
    $query .= " AND (username LIKE '%$search%' OR fullname LIKE '%$search%' OR email LIKE '%$search%')";
}

if (!empty($role)) {
    $query .= " AND role = '$role'";
}

$query .= " ORDER BY role, username";

$users = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User - Kasir Cafe</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">
        <header class="navbar">
            <div class="container navbar-container">
                <h1 style="font-size: 1.5rem; color: var(--dark);">
                    <i class="fas fa-users"></i> Kelola User
                </h1>
                <?php include '../includes/user_menu.php'; ?>
            </div>
        </header>

        <div class="container">
            <?php showMessage(); ?>
            
            <!-- Search -->
            <div class="search-filter">
                <form method="GET" action="" class="d-flex gap-2">
                    <div class="search-input">
                        <input type="text" 
                               name="search" 
                               class="form-control" 
                               placeholder="Cari username, nama, atau email..."
                               value="<?php echo $search; ?>">
                    </div>
                    <select name="role" class="form-control form-select" style="width: 200px;">
                        <option value="">Semua Role</option>
                        <option value="admin" <?php echo $role === 'admin' ? 'selected' : ''; ?>>Admin</option>
                        <option value="kasir" <?php echo $role === 'kasir' ? 'selected' : ''; ?>>Kasir</option>
                    </select>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Cari
                    </button>
                    <a href="users.php" class="btn btn-outline">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                </form>
            </div>

            <!-- Action Buttons -->
            <div style="margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center;">
                <h2 style="font-size: 1.25rem; color: var(--dark);">
                    Daftar User (<?php echo mysqli_num_rows($users); ?> orang)
                </h2>
                <button type="button" class="btn btn-primary" onclick="showAddUserModal()">
                    <i class="fas fa-plus"></i> Tambah User Baru
                </button>
            </div>

            <!-- Users Table -->
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Username</th>
                            <th>Nama Lengkap</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Tanggal Bergabung</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($users) > 0): ?>
                            <?php $no = 1; ?>
                            <?php while($user = mysqli_fetch_assoc($users)): ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td>
                                    <div style="font-weight: 600;"><?php echo $user['username']; ?></div>
                                </td>
                                <td><?php echo $user['fullname']; ?></td>
                                <td><?php echo $user['email']; ?></td>
                                <td>
                                    <span class="badge <?php echo $user['role'] === 'admin' ? 'badge-danger' : 'badge-primary'; ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?php echo $user['is_active'] ? 'badge-success' : 'badge-danger'; ?>">
                                        <?php echo $user['is_active'] ? 'Aktif' : 'Nonaktif'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                                <td class="actions">
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                    <a href="?toggle=<?php echo $user['id']; ?>" 
                                       class="btn btn-warning btn-sm"
                                       onclick="return confirm('Ubah status user?')">
                                        <i class="fas fa-power-off"></i>
                                    </a>
                                     <a href="?delete=<?php echo $user['id']; ?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Yakin nonaktifkan user ini?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                    <?php else: ?>
                                    <span style="color: var(--gray); font-size: 0.875rem;">Akun Anda</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 2rem; color: var(--gray);">
                                    <i class="fas fa-users fa-2x" style="margin-bottom: 1rem;"></i>
                                    <div>Tidak ada user ditemukan</div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Add User Modal -->
    <div id="addUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 style="font-size: 1.25rem; color: var(--dark);">
                    <i class="fas fa-user-plus"></i> Tambah User Baru
                </h3>
                <button type="button" onclick="hideAddUserModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--gray);">
                    &times;
                </button>
            </div>
            <form method="POST" action="process/user_process.php" id="addUserForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="username" class="form-label">Username *</label>
                        <input type="text" id="username" name="username" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password" class="form-label">Password *</label>
                        <input type="password" id="password" name="password" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="fullname" class="form-label">Nama Lengkap *</label>
                        <input type="text" id="fullname" name="fullname" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" id="email" name="email" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label for="role" class="form-label">Role *</label>
                        <select id="role" name="role" class="form-control form-select" required>
                            <option value="kasir">Kasir</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="hideAddUserModal()">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan User
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showAddUserModal() {
            document.getElementById('addUserModal').style.display = 'flex';
        }
        
        function hideAddUserModal() {
            document.getElementById('addUserModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('addUserModal');
            if (event.target == modal) {
                hideAddUserModal();
            }
        }
    </script>
</body>
</html> 