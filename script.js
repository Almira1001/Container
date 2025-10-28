// --- Inisialisasi Library dari CDN ---
const { jsPDF } = window.jspdf;

// --- Variabel Global & Inisialisasi Scene 3D ---
let scene, camera, renderer, controls, containerMesh;
const canvasContainer = document.getElementById('canvas-container');
const itemsInScene = [];
let liftGroup; // Grup untuk kontainer & isi

/**
 * Menginisialisasi scene 3D (Tidak Berubah)
 */
function init3D() {
    scene = new THREE.Scene();
    scene.background = new THREE.Color(0x1a1a2e);
    camera = new THREE.PerspectiveCamera(50, canvasContainer.clientWidth / canvasContainer.clientHeight, 0.1, 1000);
    camera.position.set(10, 8, 15);
    camera.lookAt(0, 0, 0);
    renderer = new THREE.WebGLRenderer({ antialias: true, preserveDrawingBuffer: true });
    renderer.setSize(canvasContainer.clientWidth, canvasContainer.clientHeight);
    canvasContainer.appendChild(renderer.domElement);
    const ambientLight = new THREE.AmbientLight(0xffffff, 0.6);
    scene.add(ambientLight);
    const directionalLight = new THREE.DirectionalLight(0xffffff, 0.8);
    directionalLight.position.set(10, 20, 5);
    scene.add(directionalLight);
    controls = new THREE.OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    const gridHelper = new THREE.GridHelper(20, 20);
    scene.add(gridHelper);
    function animate() {
        requestAnimationFrame(animate);
        controls.update();
        renderer.render(scene, camera);
    }
    animate();
}

/**
 * Menggambar wireframe kontainer (Tidak Berubah)
 */
function drawContainer(l, w, h) {
    if (containerMesh) {
        if(containerMesh.parent) containerMesh.parent.remove(containerMesh);
        containerMesh.geometry.dispose();
        containerMesh.material.dispose();
    }
    if (l > 0 && w > 0 && h > 0) {
        const geometry = new THREE.BoxGeometry(l, h, w);
        const material = new THREE.MeshBasicMaterial({
            color: 0xffffff,
            wireframe: true,
            transparent: true,
            opacity: 0.5
        });
        containerMesh = new THREE.Mesh(geometry, material);
        containerMesh.position.set(0, h / 2, 0);
        // JANGAN tambahkan ke scene di sini
    }
}

/**
 * Memperbarui info kontainer (Tidak Berubah)
 */
function updateContainer() {
    const select = document.getElementById('container-select');
    const selection = select.value;
    const infoDiv = document.getElementById('container-info');
    const customDiv = document.getElementById('custom-dims');
    let dims = { l: 0, w: 0, h: 0 };

    if (selection === 'custom') {
        customDiv.classList.remove('hidden');
        dims.l = parseFloat(document.getElementById('custom-l').value) || 0;
        dims.w = parseFloat(document.getElementById('custom-w').value) || 0;
        dims.h = parseFloat(document.getElementById('custom-h').value) || 0;
        infoDiv.innerText = `P: ${dims.l.toFixed(2)}m, L: ${dims.w.toFixed(2)}m, T: ${dims.h.toFixed(2)}m`;
    } else {
        customDiv.classList.add('hidden');
        const selectedOption = select.options[select.selectedIndex];
        dims.l = parseFloat(selectedOption.dataset.l) || 0;
        dims.w = parseFloat(selectedOption.dataset.w) || 0;
        dims.h = parseFloat(selectedOption.dataset.h) || 0;
        infoDiv.innerText = `P: ${dims.l.toFixed(3)}m, L: ${dims.w.toFixed(3)}m, T: ${dims.h.toFixed(3)}m`;
    }
    drawContainer(dims.l, dims.w, dims.h);
}


/**
 * Helper untuk me-reset field material (Tidak Berubah)
 */
function resetMaterialItem(itemDiv) {
    const boxDims = itemDiv.querySelector('.dims-box');
    const cylDims = itemDiv.querySelector('.dims-cylinder');
    boxDims.classList.add('hidden');
    cylDims.classList.add('hidden');
    itemDiv.querySelector('.shape-type').value = '';
    itemDiv.querySelector('.dim-l').value = '';
    itemDiv.querySelector('.dim-w').value = '';
    itemDiv.querySelector('.dim-h').value = '';
    itemDiv.querySelector('.dim-d').value = '';
    itemDiv.querySelector('.dim-h-cyl').value = '';
}


/**
 * Mengecek No. Material (Versi 'Enter' - Tidak Berubah)
 */
async function checkMaterial(event) {
    if (event.key !== 'Enter') return;
    const itemDiv = event.target.closest('.material-item');
    const materialNumber = event.target.value;
    const errorDiv = itemDiv.querySelector('.material-error');
    errorDiv.textContent = '';
    resetMaterialItem(itemDiv);
    if (!materialNumber) return;
    try {
        const response = await fetch(`api_get_material_details.php?mat_num=${encodeURIComponent(materialNumber)}`);
        const data = await response.json();
        if (data.error) {
            console.warn(data.error);
            errorDiv.textContent = 'Notifikasi: No. Material tidak ditemukan.';
        } else {
            itemDiv.querySelector('.shape-type').value = data.shape;
            if (data.shape === 'box') {
                const boxDims = itemDiv.querySelector('.dims-box');
                boxDims.classList.remove('hidden');
                itemDiv.querySelector('.dim-l').value = data.dim1;
                itemDiv.querySelector('.dim-w').value = data.dim2;
                itemDiv.querySelector('.dim-h').value = data.dim3;
            } else if (data.shape === 'cylinder') {
                const cylDims = itemDiv.querySelector('.dims-cylinder');
                cylDims.classList.remove('hidden');
                itemDiv.querySelector('.dim-d').value = data.dim1;
                itemDiv.querySelector('.dim-h-cyl').value = data.dim2;
            }
        }
    } catch (error) {
        console.error('Error fetching material details:', error);
        errorDiv.textContent = 'Gagal terhubung ke server.';
    }
}


/**
 * Menambahkan baris input material (Versi 'Enter' - Tidak Berubah)
 */
function addMaterialItem() {
    const template = document.getElementById('material-item-template');
    const clone = template.content.cloneNode(true);
    const materialList = document.getElementById('material-list');
    materialList.appendChild(clone);
    const newItem = materialList.lastElementChild;
    newItem.querySelector('.remove-material-btn').addEventListener('click', () => newItem.remove());
    newItem.querySelector('.material-search').addEventListener('keyup', checkMaterial);
}


/**
 * (DIPERBAIKI) Logika packing + visual crane statis sejajar + 2 tali.
 */
function visualizeItems() {
    // 1. Auto Reset
    itemsInScene.forEach(item => scene.remove(item));
    itemsInScene.length = 0;
    updateContainer(); // Buat mesh kontainer baru
    if (!containerMesh) return;

    // 2. Ambil Dimensi Kontainer
    const containerSize = new THREE.Box3().setFromObject(containerMesh).getSize(new THREE.Vector3());
    const containerDims = { l: containerSize.x, w: containerSize.z, h: containerSize.y };

    // 3. Buat Grup Induk (Lift Group)
    liftGroup = new THREE.Group();
    scene.add(liftGroup);
    itemsInScene.push(liftGroup);

    // Masukkan wireframe kontainer ke dalam liftGroup
    liftGroup.add(containerMesh);

    // Grup ini HANYA untuk tumpukan barang
    const allItemsGroup = new THREE.Group();
    liftGroup.add(allItemsGroup);

    let notificationMessage = '';
    let weightLeft = 0;
    let weightCenter = 0;
    let weightRight = 0;

    // 4. Loop setiap TIPE material (Logika Seimbang - Tidak Berubah)
    // ... (kode packing sama persis)
    const materialItems = document.querySelectorAll('.material-item');
    materialItems.forEach(item => {
        const shape = item.querySelector('.shape-type').value;
        const quantity = parseInt(item.querySelector('.quantity').value) || 0;
        const materialNumber = item.querySelector('.material-search').value || 'Barang';
        let itemsRemaining = quantity;
        let currentY = 0;
        const color = new THREE.Color(Math.random() * 0xffffff);
        const material = new THREE.MeshStandardMaterial({ color: color, roughness: 0.5 });
        let geom, itemL, itemW, itemH, itemVolume;
        if (shape === 'box') {
            itemL = parseFloat(item.querySelector('.dim-l').value) || 0;
            itemW = parseFloat(item.querySelector('.dim-w').value) || 0;
            itemH = parseFloat(item.querySelector('.dim-h').value) || 0;
            if (itemL <= 0 || itemW <= 0 || itemH <= 0) return;
            geom = new THREE.BoxGeometry(itemL, itemH, itemW);
            itemVolume = itemL * itemW * itemH;
        } else if (shape === 'cylinder') {
            const diameter = parseFloat(item.querySelector('.dim-d').value) || 0;
            itemH = parseFloat(item.querySelector('.dim-h-cyl').value) || 0;
            if (diameter <= 0 || itemH <= 0) return;
            itemL = diameter;
            itemW = diameter;
            geom = new THREE.CylinderGeometry(diameter / 2, diameter / 2, itemH, 32);
            itemVolume = (Math.PI * Math.pow(itemL / 2, 2)) * itemH;
        } else {
            return;
        }
        const maxCols = Math.floor(containerDims.l / itemL);
        const maxRows = Math.floor(containerDims.w / itemW);
        const maxItemsPerLayer = maxCols * maxRows;
        let colPriority = [];
        let left = Math.floor(maxCols / 2) - 1;
        let right = Math.ceil(maxCols / 2);
        colPriority.push(Math.floor(maxCols / 2));
        while (left >= 0 || right < maxCols) {
            if (left >= 0) colPriority.push(left--);
            if (right < maxCols) colPriority.push(right++);
        }
        while (itemsRemaining > 0) {
            if (currentY + itemH > containerDims.h) {
                notificationMessage += `Material ${materialNumber}: Hanya ${quantity - itemsRemaining} dari ${quantity} Qty yang dimuat. Kontainer penuh.\n`;
                itemsRemaining = 0;
                break;
            }
            const layerGroup = new THREE.Group();
            let itemsToPlaceOnThisLayer = Math.min(itemsRemaining, maxItemsPerLayer);
            let itemsPackedThisLayer = 0;
            for (let r = 0; r < maxRows; r++) {
                for (const c of colPriority) {
                    if (itemsPackedThisLayer >= itemsToPlaceOnThisLayer) break;
                    const currentX = c * itemL;
                    const currentZ = r * itemW;
                    const mesh = new THREE.Mesh(geom, material);
                    const currentPosition = new THREE.Vector3(currentX + itemL / 2, itemH / 2, currentZ + itemW / 2);
                    mesh.position.copy(currentPosition);
                    mesh.userData.volume = itemVolume;
                    const edges = new THREE.EdgesGeometry(geom);
                    const lineMaterial = new THREE.LineBasicMaterial({ color: 0x000000, linewidth: 1 });
                    const lineSegments = new THREE.LineSegments(edges, lineMaterial);
                    lineSegments.position.copy(currentPosition);
                    layerGroup.add(mesh);
                    layerGroup.add(lineSegments);
                    itemsPackedThisLayer++;
                }
                if (itemsPackedThisLayer >= itemsToPlaceOnThisLayer) break;
            }
            if (itemsPackedThisLayer > 0) {
                const layerBox = new THREE.Box3().setFromObject(layerGroup);
                const layerBoxSize = new THREE.Vector3();
                layerBox.getSize(layerBoxSize);
                layerGroup.position.set(-layerBoxSize.x / 2, currentY, -layerBoxSize.z / 2);
                allItemsGroup.add(layerGroup);
            }
            itemsRemaining -= itemsPackedThisLayer;
            currentY += itemH;
        }
    });

    // --- PERHITUNGAN KESEIMBANGAN BEBAN 3 SISI (Tilt Diperbaiki) ---
    // ... (kode perhitungan weightLeft, weightCenter, weightRight sama persis)
    const oneThirdLength = containerDims.l / 3;
    const boundaryLeft = -oneThirdLength / 2;
    const boundaryRight = oneThirdLength / 2;
    allItemsGroup.traverse(function(object) {
        if (object.isMesh && object.userData.volume) {
            let worldPos = new THREE.Vector3();
            object.getWorldPosition(worldPos);
            if (worldPos.x < boundaryLeft) {
                weightLeft += object.userData.volume;
            } else if (worldPos.x > boundaryRight) {
                weightRight += object.userData.volume;
            } else {
                weightCenter += object.userData.volume;
            }
        }
    });

    let tiltAngleZ = 0; // Default: tidak miring
    let totalWeight = weightLeft + weightCenter + weightRight;
    if (totalWeight > 0) {
        let percentLeft = (weightLeft / totalWeight) * 100;
        let percentCenter = (weightCenter / totalWeight) * 100;
        let percentRight = (weightRight / totalWeight) * 100;
        notificationMessage += `\n\nDistribusi Beban:\n(Kiri: ${percentLeft.toFixed(1)}% | Tengah: ${percentCenter.toFixed(1)}% | Kanan: ${percentRight.toFixed(1)}%)`;
        let balanceDiff = Math.abs(percentLeft - percentRight);
        let balanceStatus = (balanceDiff < 5) ? "Seimbang" : "Tidak Seimbang";
         notificationMessage += `\nKeseimbangan: ${balanceStatus}`;
        if (balanceStatus === "Tidak Seimbang") {
            const tiltFactor = 0.005; // Faktor miring
            // (Kiri % - Kanan %) * faktor -> Positif jika Kiri berat (miring KANAN), Negatif jika Kanan berat (miring KIRI)
            tiltAngleZ = (percentLeft - percentRight) * tiltFactor; // Hitung sudut tilt
        }
    }

    // --- SIMULASI ANGKAT & MIRING ---
    liftGroup.position.y = 1.5; // Angkat seluruh grup
    liftGroup.rotation.z = tiltAngleZ; // Miringkan grup

    // --- (DIPERBAIKI) VISUAL CRANE STATIS (Sejajar + 2 Tali) ---
    const craneMaterial = new THREE.MeshBasicMaterial({ color: 0x888888 }); // Warna abu-abu

    // 1. Tiang Vertikal (Pindah ke samping kiri TENGAH)
    const postHeight = containerDims.h + 5;
    const postGeo = new THREE.BoxGeometry(0.5, postHeight, 0.5);
    const cranePost = new THREE.Mesh(postGeo, craneMaterial);
    // Posisikan di X = -setengah panjang kontainer - jarak, Z = 0 (tengah)
    cranePost.position.set(-containerDims.l / 2 - 3, postHeight / 2, 0); // Di Z=0
    scene.add(cranePost);
    itemsInScene.push(cranePost);

    // 2. Lengan Horizontal (Mengarah lurus ke X positif)
    const armLength = containerDims.l / 2 + 3.5; // Sedikit lebih panjang dari tiang
    const armGeo = new THREE.BoxGeometry(armLength, 0.5, 0.5);
    const craneArm = new THREE.Mesh(armGeo, craneMaterial);
    // Posisikan di atas tiang, setengah panjangnya maju
    craneArm.position.set(cranePost.position.x + armLength / 2, postHeight, cranePost.position.z);
    scene.add(craneArm);
    itemsInScene.push(craneArm);

    // 3. Kabel (DUA BUAH)
    const cableMaterial = new THREE.LineBasicMaterial({ color: 0x333333, linewidth: 2 });
    const hookMat = new THREE.MeshBasicMaterial({ color: 0xffa500 }); // Oranye
    const hookGeo = new THREE.ConeGeometry(0.2, 0.4, 16);

    // Titik awal kabel (sama untuk keduanya, di ujung lengan)
    const cableStartPointArm = new THREE.Vector3(cranePost.position.x + armLength, postHeight, cranePost.position.z);

    // -- Kabel & Pengait KIRI --
    const cableEndRelLeft = new THREE.Vector3(-containerDims.l / 2 + 0.5, containerDims.h, 0); // Posisi relatif di atas kiri kontainer
    const cableEndWorldLeft = cableEndRelLeft.clone(); // Salin
    liftGroup.localToWorld(cableEndWorldLeft); // Konversi ke posisi dunia
    const pointsLeft = [cableStartPointArm, cableEndWorldLeft];
    const cableGeoLeft = new THREE.BufferGeometry().setFromPoints(pointsLeft);
    const craneCableLeft = new THREE.Line(cableGeoLeft, cableMaterial);
    scene.add(craneCableLeft);
    itemsInScene.push(craneCableLeft);
    const craneHookLeft = new THREE.Mesh(hookGeo, hookMat);
    craneHookLeft.position.copy(cableEndWorldLeft);
    craneHookLeft.position.y -= 0.2;
    scene.add(craneHookLeft);
    itemsInScene.push(craneHookLeft);

    // -- Kabel & Pengait KANAN --
    const cableEndRelRight = new THREE.Vector3(containerDims.l / 2 - 0.5, containerDims.h, 0); // Posisi relatif di atas kanan kontainer
    const cableEndWorldRight = cableEndRelRight.clone(); // Salin
    liftGroup.localToWorld(cableEndWorldRight); // Konversi ke posisi dunia
    const pointsRight = [cableStartPointArm, cableEndWorldRight];
    const cableGeoRight = new THREE.BufferGeometry().setFromPoints(pointsRight);
    const craneCableRight = new THREE.Line(cableGeoRight, cableMaterial);
    scene.add(craneCableRight);
    itemsInScene.push(craneCableRight);
    const craneHookRight = new THREE.Mesh(hookGeo, hookMat);
    craneHookRight.position.copy(cableEndWorldRight);
    craneHookRight.position.y -= 0.2;
    scene.add(craneHookRight);
    itemsInScene.push(craneHookRight);
    // --- AKHIR VISUAL CRANE ---

    if (notificationMessage) {
        alert(notificationMessage);
    }
}

/**
 * Mengatur posisi kamera (Tidak Berubah)
 */
function setCameraView(pos) {
    const containerSelect = document.getElementById('container-select');
    const selectedOption = containerSelect.options[containerSelect.selectedIndex];
    let dims = {};
    if (selectedOption.value === 'custom') {
        dims.l = parseFloat(document.getElementById('custom-l').value) || 5;
        dims.w = parseFloat(document.getElementById('custom-w').value) || 2.5;
        dims.h = parseFloat(document.getElementById('custom-h').value) || 2.5;
    } else {
        dims.l = parseFloat(selectedOption.dataset.l) || 0;
        dims.w = parseFloat(selectedOption.dataset.w) || 0;
        dims.h = parseFloat(selectedOption.dataset.h) || 0;
    }
    const liftY = liftGroup ? liftGroup.position.y : 0;
    const center = new THREE.Vector3(0, (dims.h / 2) + liftY, 0);
    const maxDim = Math.max(dims.l, dims.w, dims.h) * 1.5;

    if (pos === '3d') camera.position.set(dims.l * 0.7, dims.h * 2 + liftY, dims.w * 2);
    if (pos === 'top') camera.position.set(0, maxDim + 5, 0);
    if (pos === 'front') camera.position.set(0, dims.h / 2 + liftY, maxDim);
    if (pos === 'side') camera.position.set(maxDim, dims.h / 2 + liftY, 0);

    camera.lookAt(center);
    controls.target.copy(center);
}

/**
 * Menyimpan ke PDF (Tidak Berubah)
 */
function saveToPdf() {
    const canvas = canvasContainer.querySelector('canvas');
    if (!canvas) return;
    html2canvas(canvas).then(canvasImg => {
        const imgData = canvasImg.toDataURL('image/png');
        const pdf = new jsPDF({ orientation: 'landscape', unit: 'px', format: [canvasImg.width, canvasImg.height] });
        pdf.addImage(imgData, 'PNG', 0, 0, canvasImg.width, canvasImg.height);
        pdf.save("container-plan.pdf");
    });
}

// --- Event Listeners Utama ---
window.addEventListener('DOMContentLoaded', () => {
    init3D();

    document.getElementById('container-select').addEventListener('change', updateContainer);
    ['input', 'change'].forEach(evt => {
        document.getElementById('custom-l').addEventListener(evt, updateContainer);
        document.getElementById('custom-w').addEventListener(evt, updateContainer);
        document.getElementById('custom-h').addEventListener(evt, updateContainer);
    });

    document.getElementById('add-material-btn').addEventListener('click', addMaterialItem);
    document.getElementById('visualize-btn').addEventListener('click', visualizeItems);

    document.getElementById('view-top').addEventListener('click', () => setCameraView('top'));
    document.getElementById('view-side').addEventListener('click', () => setCameraView('side'));
    document.getElementById('view-front').addEventListener('click', () => setCameraView('front'));
    document.getElementById('view-3d').addEventListener('click', () => setCameraView('3d'));

    document.getElementById('save-pdf-btn').addEventListener('click', saveToPdf);

    updateContainer();
    addMaterialItem();
});