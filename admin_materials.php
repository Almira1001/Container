<?php
require 'db_config.php';
$message = '';

// --- LOGIKA PESAN STATUS (GET) ---
if (isset($_GET['status'])) {
    if ($_GET['status'] == 'success') $message = "Upload berhasil! {$_GET['count']} data ditambahkan/diperbarui.";
    if ($_GET['status'] == 'error') $message = "Upload gagal. Pesan: " . htmlspecialchars($_GET['msg'] ?? 'Error tidak diketahui.');
    // -- BARU: Pesan untuk Hapus Massal --
    if ($_GET['status'] == 'deleted') $message = "Data yang dipilih berhasil dihapus.";
}

// --- BARU: LOGIKA HAPUS MASSAL (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_selected'])) {
    if (!empty($_POST['material_ids']) && is_array($_POST['material_ids'])) {
        try {
            // 1. Pastikan semua ID adalah angka (untuk keamanan)
            $ids_to_delete = array_map('intval', $_POST['material_ids']);
            
            // 2. Buat placeholder (?) sebanyak jumlah ID
            // Cth: [1, 2, 3] -> "?,?,?"
            $placeholders = implode(',', array_fill(0, count($ids_to_delete), '?'));
            
            // 3. Siapkan query SQL dengan 'IN'
            $stmt = $pdo->prepare("DELETE FROM materials WHERE id IN ($placeholders)");
            
            // 4. Eksekusi query dengan array ID
            $stmt->execute($ids_to_delete);
            
            // 5. Redirect untuk refresh halaman dan tampilkan pesan sukses
            header("Location: admin_materials.php?status=deleted");
            exit;
        } catch (Exception $e) {
            header("Location: admin_materials.php?status=error&msg=" . urlencode($e->getMessage()));
            exit;
        }
    } else {
        // Tidak ada yang dipilih, redirect saja
        header("Location: admin_materials.php");
        exit;
    }
}
// --- AKHIR LOGIKA HAPUS MASSAL ---


// Ambil data untuk ditampilkan (tidak berubah)
$materials = $pdo->query("SELECT * FROM materials ORDER BY material_number")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><title>Admin Material</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Style tambahan */
        body { padding: 20px; overflow-y: auto; }
        h1, h2, h3, p, a { color: white; }
        a { color: #ff7675; }
        .upload-form {
            background-color: var(--panel-bg);
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            color: #ffffff;
        }
        th, td {
            border: 1px solid var(--border-color);
            padding: 10px;
            text-align: left;
        }
        th { background-color: var(--panel-bg); }
        tr:nth-child(even) { background-color: var(--secondary-bg); }
        .message {
            padding: 10px;
            border-radius: 5px;
            color: white;
            font-weight: bold;
            margin-bottom: 15px;
        }
        .success { background-color: #2ecc71; }
        .error { background-color: #e74c3c; }

        /* -- BARU: Tombol Hapus Massal -- */
        .delete-bulk-btn {
            background-color: #c0392b; /* Merah */
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            margin-top: 15px;
            width: auto; /* Jangan 100% */
        }
        .delete-bulk-btn:hover {
            background-color: #e74c3c;
        }
        
        /* -- BARU: Atur lebar kolom checkbox -- */
        th.checkbox-col, td.checkbox-col {
            width: 40px;
            text-align: center;
        }
    </style>
</head>
<body>
    <h1>Pengaturan Material</h1>
    <a href="index.php">Kembali ke Planner</a>

    <?php if ($message): ?>
        <div class="message <?php echo (isset($_GET['status']) && $_GET['status'] == 'success' || $_GET['status'] == 'deleted' ? 'success' : 'error'); ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <div class="upload-form">
        <h2>Upload Material (CSV Roll Otomatis)</h2>
        <form action="upload_csv_auto.php" method="POST" enctype="multipart/form-data">
            <input type="file" name="material_csv_auto" accept=".csv" required style="color:white;">
            <button type="submit">Upload CSV Otomatis</button>
        </form>
    </div>
    
    <div class="upload-form">
        <h2>Upload Manual (CSV)</h2>
        <form action="upload_process.php" method="POST" enctype="multipart/form-data">
            <input type="file" name="material_csv" accept=".csv" required style="color:white;">
            <button type="submit">Upload CSV Manual</button>
        </form>
    </div>


    <form method="POST" action="admin_materials.php">
        <h2>Daftar Material</h2>
        <table>
            <thead> <tr>
                    <th class="checkbox-col"><input type="checkbox" id="select-all"></th>
                    <th>No. Material</th>
                    <th>Deskripsi</th>
                    <th>Bentuk</th>
                    <th>Dim1 (P/Dia)</th>
                    <th>Dim2 (L/T)</th>
                    <th>Dim3 (T)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($materials as $m): ?>
                <tr>
                    <td class="checkbox-col">
                        <input type="checkbox" name="material_ids[]" class="row-checkbox" value="<?php echo $m['id']; ?>">
                    </td>
                    <td><?php echo htmlspecialchars($m['material_number']); ?></td>
                    <td><?php echo htmlspecialchars($m['description']); ?></td>
                    <td><?php echo $m['shape']; ?></td>
                    <td><?php echo $m['dim1']; ?></td>
                    <td><?php echo $m['dim2']; ?></td>
                    <td><?php echo $m['dim3']; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <button type="submit" name="delete_selected" class="delete-bulk-btn" 
                onclick="return confirm('Anda yakin ingin menghapus semua item yang dipilih?');">
            Hapus yang Dipilih
        </button>
    </form>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Dapatkan checkbox "Pilih Semua"
        const selectAll = document.getElementById('select-all');
        // Dapatkan semua checkbox baris
        const rowCheckboxes = document.querySelectorAll('.row-checkbox');

        if (selectAll) {
            selectAll.addEventListener('click', function(e) {
                // Saat "Pilih Semua" diklik, atur semua checkbox baris
                // agar statusnya sama (tercentang atau tidak)
                rowCheckboxes.forEach(cb => {
                    cb.checked = e.target.checked;
                });
            });
        }
    });
    </G script>

</body>
</html>