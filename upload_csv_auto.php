<?php
require 'db_config.php';

/**
 * Fungsi helper untuk mengekstrak dimensi dari string deskripsi.
 *
 * @param string $description Teks deskripsi material
 * @param string $pattern Pola regex (cth: '/D(\d+)CM/')
 * @param int $divider Pembagi (cth: 100 untuk CM ke M, 1000 untuk MM ke M)
 * @return float|null Nilai dalam meter, atau null jika tidak ditemukan
 */
function parseDimension($description, $pattern, $divider) {
    if (preg_match($pattern, $description, $matches)) {
        // $matches[1] berisi angka yang ditangkap
        return (float)$matches[1] / $divider;
    }
    return null;
}

$message = '';
$count = 0;

// Cek apakah file sudah di-upload
if (isset($_FILES['material_csv_auto']) && $_FILES['material_csv_auto']['error'] == 0) {
    
    $file_tmp = $_FILES['material_csv_auto']['tmp_name'];
    $file_ext = strtolower(pathinfo($_FILES['material_csv_auto']['name'], PATHINFO_EXTENSION));

    // Hanya izinkan file .csv
    if ($file_ext === 'csv') {
        try {
            // Buka file CSV untuk dibaca
            $file = fopen($file_tmp, 'r');
            
            // Mulai transaksi database
            $pdo->beginTransaction();

            // Siapkan statement SQL untuk 'cylinder'
            $stmt = $pdo->prepare("
                INSERT INTO materials (material_number, description, shape, dim1, dim2, dim3) 
                VALUES (?, ?, 'cylinder', ?, ?, NULL)
                ON DUPLICATE KEY UPDATE 
                description=VALUES(description), shape=VALUES(shape), dim1=VALUES(dim1), dim2=VALUES(dim2), dim3=VALUES(dim3)
            ");
            
            // Lewati baris header (baris pertama)
            fgetcsv($file); 

            // Loop melalui setiap baris di CSV
            while (($data = fgetcsv($file)) !== FALSE) {
                
                // Pastikan ada data di kedua kolom
                if (empty($data[0]) || empty($data[1])) {
                    continue;
                }
                
                $mat_num = trim($data[0]);     // Kolom A (Material)
                $description = trim($data[1]); // Kolom B (Material Description)
                
                // --- INI BAGIAN UTAMA YANG DIPERBAIKI (DITUKAR) ---
                
                // Ambil W...MM (cth: 1.1m) sebagai Diameter (Dim1)
                $dim1_diameter = parseDimension($description, '/W(\d+)MM/', 1000);
                
                // Ambil D...CM (cth: 1.15m) sebagai Tinggi (Dim2)
                $dim2_height = parseDimension($description, '/D(\d+)CM/', 100); 

                // --- AKHIR PERBAIKAN ---

                // --- VALIDASI ---
                // Hanya masukkan ke DB jika kita berhasil menemukan KEDUA dimensi
                if ($dim1_diameter !== null && $dim2_height !== null) {
                    $stmt->execute([$mat_num, $description, $dim1_diameter, $dim2_height]);
                    $count++;
                }
            }
            
            // Selesaikan transaksi
            $pdo->commit();
            fclose($file);
            header("Location: admin_materials.php?status=success&count=$count");
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            fclose($file);
            $error_msg = urlencode("Error: " . $e->getMessage());
            header("Location: admin_materials.php?status=error&msg=$error_msg");
            exit;
        }
    } else {
        header("Location: admin_materials.php?status=error&msg=" . urlencode("Hanya file .csv yang diizinkan."));
        exit;
    }
} else {
    header("Location: admin_materials.php?status=error&msg=" . urlencode("Tidak ada file yang di-upload atau terjadi error."));
    exit;
}
?>