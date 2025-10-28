<?php
require 'db_config.php';

if (isset($_FILES['material_csv']) && $_FILES['material_csv']['error'] == 0) {
    $file_tmp = $_FILES['material_csv']['tmp_name'];
    $file_name = $_FILES['material_csv']['name'];
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    if ($file_ext === 'csv') {
        $file = fopen($file_tmp, 'r');
        
        // Lewati baris header
        fgetcsv($file); 

        $count = 0;
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                INSERT INTO materials (material_number, description, shape, dim1, dim2, dim3) 
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                description=VALUES(description), shape=VALUES(shape), dim1=VALUES(dim1), dim2=VALUES(dim2), dim3=VALUES(dim3)
            ");

            while (($data = fgetcsv($file)) !== FALSE) {
                // Bersihkan data
                $mat_num = trim($data[0]);
                $desc = trim($data[1]);
                $shape = trim($data[2]);
                $dim1 = (float)$data[3];
                $dim2 = empty($data[4]) ? null : (float)$data[4];
                $dim3 = empty($data[5]) ? null : (float)$data[5];

                if (!empty($mat_num) && !empty($shape) && $dim1 > 0) {
                     $stmt->execute([$mat_num, $desc, $shape, $dim1, $dim2, $dim3]);
                     $count++;
                }
            }
            $pdo->commit();
            header("Location: admin_materials.php?status=success&count=$count");
        } catch (Exception $e) {
            $pdo->rollBack();
            header("Location: admin_materials.php?status=error&msg=" . urlencode($e->getMessage()));
        }
        fclose($file);
    } else {
        header("Location: admin_materials.php?status=error");
    }
} else {
    header("Location: admin_materials.php?status=error");
}
?>