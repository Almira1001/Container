<?php
header('Content-Type: application/json');
require 'db_config.php';

// Ambil berdasarkan 'mat_num' (material_number) BUKAN 'id'
$mat_num = $_GET['mat_num'] ?? '';

if (!empty($mat_num)) {
    // Ubah query SQL untuk mencari berdasarkan material_number
    $stmt = $pdo->prepare("SELECT * FROM materials WHERE material_number = ?");
    $stmt->execute([$mat_num]);
    $material = $stmt->fetch();

    if ($material) {
        // Jika ditemukan, kirim datanya
        echo json_encode($material);
    } else {
        // Jika tidak ditemukan, kirim error
        echo json_encode(['error' => 'Material not found']);
    }
} else {
    echo json_encode(['error' => 'No material number provided']);
}
?>