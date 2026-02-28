<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = getConnection();
$error = '';
$success = '';
$role = $_SESSION['role'] ?? 'user';

// Fungsi Resize Gambar
function createThumbnail($sourcePath, $targetPath, $maxWidth = 300) {
    list($width, $height, $type) = getimagesize($sourcePath);
    $ratio = $width / $height;
    $newWidth = $maxWidth;
    $newHeight = $newWidth / $ratio;

    $src = null;
    switch ($type) {
        case IMAGETYPE_JPEG: $src = imagecreatefromjpeg($sourcePath); break;
        case IMAGETYPE_PNG:  $src = imagecreatefrompng($sourcePath); break;
        case IMAGETYPE_GIF:  $src = imagecreatefromgif($sourcePath); break;
        case IMAGETYPE_WEBP: $src = imagecreatefromwebp($sourcePath); break;
    }

    if ($src) {
        $dst = imagecreatetruecolor($newWidth, $newHeight);
        
        // Preserve transparency for PNG/WEBP/GIF
        if ($type == IMAGETYPE_PNG || $type == IMAGETYPE_WEBP) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
        } elseif ($type == IMAGETYPE_GIF) {
            $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefill($dst, 0, 0, $transparent);
            imagesavealpha($dst, true);
        }

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        switch ($type) {
            case IMAGETYPE_JPEG: imagejpeg($dst, $targetPath, 85); break;
            case IMAGETYPE_PNG:  imagepng($dst, $targetPath); break;
            case IMAGETYPE_GIF:  imagegif($dst, $targetPath); break;
            case IMAGETYPE_WEBP: imagewebp($dst, $targetPath); break;
        }

        imagedestroy($src);
        imagedestroy($dst);
        return true;
    }
    return false;
}

// Handle Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['gambar'])) {
    $judul = trim($_POST['judul'] ?? '');
    $files = $_FILES['gambar'];
    $uploadDir = __DIR__ . '/uploads/galeri/';
    $thumbDir  = __DIR__ . '/uploads/galeri/thumbs/';
    
    // Ensure directories exist
    if (!file_exists($uploadDir)) mkdir($uploadDir, 0777, true);
    if (!file_exists($thumbDir)) mkdir($thumbDir, 0777, true);

    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxSize = 5 * 1024 * 1024; // 5MB
    $uploadCount = 0;

    for ($i = 0; $i < count($files['name']); $i++) {
        if ($files['error'][$i] === UPLOAD_ERR_OK) {
            if (!in_array($files['type'][$i], $allowedTypes)) {
                $error = "Format file tidak didukung! Gunakan JPG, PNG, GIF, atau WEBP.";
                break;
            }
            if ($files['size'][$i] > $maxSize) {
                $error = "Ukuran file terlalu besar! Maksimal 5MB.";
                break;
            }

            $ext = pathinfo($files['name'][$i], PATHINFO_EXTENSION);
            $newName = uniqid('img_') . '.' . $ext;
            $targetPath = $uploadDir . $newName;
            $thumbPath  = $thumbDir . $newName;

            if (move_uploaded_file($files['tmp_name'][$i], $targetPath)) {
                // Create Thumbnail
                createThumbnail($targetPath, $thumbPath, 350); 

                $stmt = $conn->prepare("INSERT INTO galeri (judul, filename, uploaded_by) VALUES (?, ?, ?)");
                $stmt->bind_param("ssi", $judul, $newName, $_SESSION['user_id']);
                $stmt->execute();
                $uploadCount++;
            }
        }
    }

    if (empty($error) && $uploadCount > 0) {
        $success = "$uploadCount gambar berhasil diupload!";
    } elseif (empty($error)) {
        $error = "Tidak ada gambar yang diupload.";
    }
}

// Ambil semua gambar
$result = $conn->query("SELECT galeri.*, users.username FROM galeri LEFT JOIN users ON galeri.uploaded_by = users.id ORDER BY galeri.created_at DESC");
$images = $result->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Galeri - Project D7</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Courier+New:wght@400;700&family=Georgia:wght@400;700&display=swap" rel="stylesheet">
    <style>
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1.5rem;
        }
        .gallery-item {
            position: relative;
            border-radius: var(--radius);
            overflow: hidden;
            border: 1px solid var(--border);
            background: var(--bg-card);
            box-shadow: var(--shadow);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .gallery-item:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.15);
        }
        .gallery-item img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            display: block;
            cursor: pointer;
        }
        .gallery-info {
            padding: 0.75rem;
        }
        .gallery-info .title {
            font-weight: 500;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }
        .gallery-info .meta {
            font-size: 0.75rem;
            color: var(--text-muted);
        }
        .gallery-delete {
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
            background: rgba(220,38,38,0.9);
            color: white;
            border: none;
            border-radius: 50%;
            width: 28px;
            height: 28px;
            cursor: pointer;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: transform 0.2s;
        }
        .gallery-delete:hover {
            transform: scale(1.15);
        }

        /* Lightbox */
        .lightbox {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.9);
            z-index: 9999;
            justify-content: center;
            align-items: center;
            cursor: pointer;
        }
        .lightbox.active {
            display: flex;
        }
        .lightbox img {
            max-width: 90%;
            max-height: 90%;
            border-radius: 8px;
            box-shadow: 0 0 30px rgba(0,0,0,0.5);
        }
        .upload-form {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.5rem;
            margin: 1.5rem 0;
            box-shadow: var(--shadow);
        }
        .nav-links {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-link">← Kembali ke Daftar</a>

        <header class="header">
            <h1>🖼️ Galeri Gambar</h1>
            <p>Upload dan lihat galeri gambar</p>
            <div class="theme-switcher">
                <select id="theme-select">
                    <option value="minimalist">Minimalist</option>
                    <option value="dark">Dark</option>
                    <option value="cyberpunk">Cyberpunk</option>
                    <option value="light">Light</option>
                    <option value="rgb">RGB</option>
                    <option value="vintage">Vintage</option>
                    <option value="specialforyou">Special For You</option>
                </select>
            </div>
        </header>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Upload Form -->
        <div class="upload-form">
            <h3 style="margin-bottom: 1rem;">Upload Gambar</h3>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="judul">Judul / Keterangan</label>
                    <input type="text" id="judul" name="judul" placeholder="Opsional...">
                </div>
                <div class="form-group">
                    <label for="gambar">Pilih Gambar (bisa pilih banyak sekaligus)</label>
                    <input type="file" id="gambar" name="gambar[]" multiple accept="image/*" required>
                </div>
                <button type="submit" class="btn btn-primary">Upload</button>
            </form>
        </div>

        <!-- Gallery Grid -->
        <?php if (empty($images)): ?>
            <div class="empty-state">
                <p>Belum ada gambar di galeri.</p>
            </div>
        <?php else: ?>
            <div class="gallery-grid">
                <?php foreach ($images as $img): ?>
                <?php 
                    // Use thumbnail if exists, otherwise fallback to original
                    $thumbPath = "uploads/galeri/thumbs/" . $img['filename'];
                    $originalPath = "uploads/galeri/" . $img['filename'];
                    $displaySrc = file_exists(__DIR__ . '/' . $thumbPath) ? $thumbPath : $originalPath;
                ?>
                <div class="gallery-item">
                    <img src="<?= htmlspecialchars($displaySrc) ?>" 
                         alt="<?= htmlspecialchars($img['judul'] ?: 'Gambar') ?>"
                         onclick="openLightbox('<?= htmlspecialchars($originalPath) ?>')">
                    <?php if ($role === 'admin'): ?>
                    <a href="hapus_gambar.php?id=<?= $img['id'] ?>" class="gallery-delete"
                       onclick="return confirm('Hapus gambar ini?')">✕</a>
                    <?php endif; ?>
                    <div class="gallery-info">
                        <div class="title"><?= htmlspecialchars($img['judul'] ?: 'Tanpa judul') ?></div>
                        <div class="meta">
                            oleh <?= htmlspecialchars($img['username'] ?? 'Unknown') ?> · 
                            <?= date('d/m/Y H:i', strtotime($img['created_at'])) ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Lightbox -->
    <div class="lightbox" id="lightbox" onclick="closeLightbox()">
        <img id="lightbox-img" src="" alt="Preview">
    </div>

    <script>
    function openLightbox(src) {
        document.getElementById('lightbox-img').src = src;
        document.getElementById('lightbox').classList.add('active');
    }
    function closeLightbox() {
        document.getElementById('lightbox').classList.remove('active');
    }

    document.addEventListener('DOMContentLoaded', function () {
        const themeSelect = document.getElementById('theme-select');

        function setCookie(name, value, days) {
            let expires = "";
            if (days) {
                const date = new Date();
                date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
                expires = "; expires=" + date.toUTCString();
            }
            document.cookie = name + "=" + (value || "")  + expires + "; path=/";
        }

        function getCookie(name) {
            const nameEQ = name + "=";
            const ca = document.cookie.split(';');
            for(let i = 0; i < ca.length; i++) {
                let c = ca[i];
                while (c.charAt(0)==' ') c = c.substring(1,c.length);
                if (c.indexOf(nameEQ) == 0) return c.substring(nameEQ.length,c.length);
            }
            return null;
        }

        function applyTheme(theme) {
            document.body.setAttribute('data-theme', theme);
            if (themeSelect) themeSelect.value = theme;
        }

        const currentTheme = getCookie('theme') || 'minimalist';
        applyTheme(currentTheme);

        if (themeSelect) {
            themeSelect.addEventListener('change', function () {
                const selectedTheme = themeSelect.value;
                setCookie('theme', selectedTheme, 365);
                applyTheme(selectedTheme);
            });
        }
    });
    </script>
</body>
</html>
