<?php
require 'db_config.php';

// Inisialisasi variabel untuk mode edit
$edit_mode = false;
$edit_data = [
    'id' => '',
    'name' => '',
    'length' => '',
    'width' => '',
    'height' => ''
];

// --- LOGIKA PROSES DATA (POST) ---
// Menangani Tambah Data Baru atau Update Data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $length = $_POST['length'];
    $width = $_POST['width'];
    $height = $_POST['height'];

    if (isset($_POST['id']) && !empty($_POST['id'])) {
        // --- Mode UPDATE (Karena ada ID) ---
        $id = $_POST['id'];
        $stmt = $pdo->prepare("UPDATE container_types SET name = ?, length = ?, width = ?, height = ? WHERE id = ?");
        $stmt->execute([$name, $length, $width, $height, $id]);
    } else {
        // --- Mode TAMBAH (Karena tidak ada ID) ---
        $stmt = $pdo->prepare("INSERT INTO container_types (name, length, width, height) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $length, $width, $height]);
    }
    
    // Redirect kembali ke halaman ini untuk membersihkan form (mencegah resubmit)
    header("Location: admin_containers.php");
    exit;
}

// --- LOGIKA HAPUS DATA (GET) ---
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM container_types WHERE id = ?");
    $stmt->execute([$id]);
    
    header("Location: admin_containers.php");
    exit;
}

// --- LOGIKA UNTUK EDIT (GET) ---
// Cek apakah ada parameter 'edit' di URL
if (isset($_GET['edit'])) {
    $edit_mode = true;
    $id = $_GET['edit'];
    
    $stmt = $pdo->prepare("SELECT * FROM container_types WHERE id = ?");
    $stmt->execute([$id]);
    $edit_data = $stmt->fetch();
    
    // Jika ID tidak ditemukan, kembali ke mode tambah
    if (!$edit_data) {
        $edit_mode = false;
    }
}

// Ambil semua data kontainer untuk ditampilkan di tabel
$containers = $pdo->query("SELECT * FROM container_types ORDER BY name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Kontainer</title>
    <link rel="stylesheet" href="style.css"> 
    <style>
        /* Tambahan style khusus untuk halaman admin */
        body { 
            padding: 20px; 
            overflow-y: auto; /* Izinkan scroll jika tabel panjang */
        }
        h1, h2 { color: white; }
        a { color: #ff7675; text-decoration: none; }
        a:hover { text-decoration: underline; }

        /* Style untuk tabel agar sesuai tema */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            color: #ffffff; /* Teks putih */
        }
        th, td {
            border: 1px solid var(--border-color); /* Border dari CSS utama */
            padding: 10px;
            text-align: left;
        }
        th {
            background-color: var(--panel-bg); /* Background panel dari CSS utama */
        }
        tr:nth-child(even) {
            background-color: var(--secondary-bg); /* Background sekunder */
        }
        td a {
            color: #75baff; /* Warna link biru agar kontras */
            margin-right: 10px;
        }
        form {
            background-color: var(--panel-bg);
            padding: 20px;
            border-radius: 8px;
        }
        /* Tombol Batal */
        .cancel-btn {
            display: block;
            text-align: center;
            margin-top: 10px;
            color: white;
            background-color: #555;
            padding: 10px;
            border-radius: 5px;
            text-decoration: none;
        }
        .cancel-btn:hover {
            background-color: #777;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <h1>Pengaturan Tipe Kontainer</h1>
    <a href="index.php">Kembali ke Planner</a>

    <h2><?php echo $edit_mode ? 'Edit Kontainer' : 'Tambah Kontainer Baru'; ?></h2>
    
    <form method="POST" action="admin_containers.php">
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($edit_data['id']); ?>">
        
        <input type="text" name="name" placeholder="Nama Tipe (cth: 20' Reefer)" 
               value="<?php echo htmlspecialchars($edit_data['name']); ?>" required>
        
        <input type="number" step="0.001" name="length" placeholder="Panjang (m)" 
               value="<?php echo htmlspecialchars($edit_data['length']); ?>" required>
        
        <input type="number" step="0.001" name="width" placeholder="Lebar (m)" 
               value="<?php echo htmlspecialchars($edit_data['width']); ?>" required>
        
        <input type="number" step="0.001" name="height" placeholder="Tinggi (m)" 
               value="<?php echo htmlspecialchars($edit_data['height']); ?>" required>
        
        <button type="submit"><?php echo $edit_mode ? 'Update Data' : 'Tambah'; ?></button>
        
        <?php if ($edit_mode): ?>
            <a href="admin_containers.php" class="cancel-btn">Batal Edit</a>
        <?php endif; ?>
    </form>

    <h2>Daftar Kontainer</h2>
    <table>
        <tr>
            <th>Nama</th>
            <th>Panjang (m)</th>
            <th>Lebar (m)</th>
            <th>Tinggi (m)</th>
            <th>Aksi</th>
        </tr>
        <?php foreach ($containers as $c): ?>
        <tr>
            <td><?php echo htmlspecialchars($c['name']); ?></td>
            <td><?php echo $c['length']; ?></td>
            <td><?php echo $c['width']; ?></td>
            <td><?php echo $c['height']; ?></td>
            <td>
                <a href="?edit=<?php echo $c['id']; ?>">Edit</a>
                <a href="?delete=<?php echo $c['id']; ?>" onclick="return confirm('Anda yakin ingin menghapus data ini?')">Hapus</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>