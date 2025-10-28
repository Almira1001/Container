<?php
require 'db_config.php';

// Ambil data tipe kontainer
$stmt_containers = $pdo->query("SELECT * FROM container_types ORDER BY name");
$container_types = $stmt_containers->fetchAll();

// Data material TIDAK perlu diambil di sini lagi, karena akan dicek via API
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Container Loading Planner</title>
    <link rel="stylesheet" href="style.css">
    
    <style>
        .material-item {
            position: relative;
        }
        .material-error {
            color: #ff7675;
            font-size: 0.9em;
            margin-top: 5px;
            font-weight: bold;
        }
        /* Style untuk input yang readonly agar terlihat "terkunci" */
        .dims-box input[readonly], .dims-cylinder input[readonly] {
            background-color: #333;
            color: #aaa;
            border-style: dashed;
        }
    </style>
</head>
<body>
    <div class="app-container">
        <div class="controls-panel">
            <h1>Container Planner</h1>
            
            <div style="margin-bottom: 20px;">
                <a href="admin_containers.php" style="color: white;">Pengaturan Kontainer</a> | 
                <a href="admin_materials.php" style="color: white;">Pengaturan Material</a>
            </div>

            <div class="control-group">
                <h2>1. Pilih Kontainer</h2>
                <select id="container-select">
                    <?php foreach ($container_types as $type): ?>
                        <option value="<?php echo $type['id']; ?>" 
                                data-l="<?php echo $type['length']; ?>" 
                                data-w="<?php echo $type['width']; ?>" 
                                data-h="<?php echo $type['height']; ?>">
                            <?php echo htmlspecialchars($type['name']); ?>
                        </option>
                    <?php endforeach; ?>
                    <option value="custom">Custom</option>
                </select>
                <div id="container-info"></div>
                <div id="custom-dims" class="hidden">
                    <input type="number" id="custom-l" placeholder="Panjang (m)">
                    <input type="number" id="custom-w" placeholder="Lebar (m)">
                    <input type="number" id="custom-h" placeholder="Tinggi (m)">
                </div>
            </div>

            <div class="control-group">
                <h2>2. Tambah Material</h2>
                <div id="material-list"></div>
                <button id="add-material-btn">+ Tambah Material</button>
            </div>
             <button id="visualize-btn">▶️ Tampilkan / Atur Ulang</button>

        </div>

        <div class="viewer-panel">
            <div id="canvas-container"></div>
            <div class="viewer-controls">
                <button id="view-top">Atas</button>
                <button id="view-side">Samping</button>
                <button id="view-front">Depan</button>
                <button id="view-3d">3D</button>
                <button id="save-pdf-btn">💾 Simpan ke PDF</button>
            </div>
        </div>
    </div>

    <template id="material-item-template">
        <div class="material-item">
            
            <input type="text" class="dn-number" placeholder="Nomor DN" style="width: 100%; margin-bottom: 5px;">

            <input type="text" class="material-search" placeholder="Ketik No. Material & Tekan Enter" style="width: 100%;">
            
            <div class="material-error"></div>

            <div class="dims-box hidden" style="margin-top: 10px; display: flex; gap: 5px;">
                P:<input type="number" class="dim-l" placeholder="P" readonly>
                L:<input type="number" class="dim-w" placeholder="L" readonly>
                T:<input type="number" class="dim-h" placeholder="T" readonly>
            </div>
            <div class="dims-cylinder hidden" style="margin-top: 10px; display: flex; gap: 5px;">
                D:<input type="number" class="dim-d" placeholder="Dia." readonly>
                T:<input type="number" class="dim-h-cyl" placeholder="T" readonly>
            </div>
            
            <div style="margin-top: 10px;">
                Qty:<input type="number" class="quantity" placeholder="Jml" value="1" style="width: 60px;">
            </div>
            
            <button class="remove-material-btn">X</button>
            <input type="hidden" class="shape-type" value="">
        </div>
    </template>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/controls/OrbitControls.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

    <script src="script.js"></script>
</body>
</html>