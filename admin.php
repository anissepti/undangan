<?php
require_once __DIR__ . '/config.php';

$login_error = '';
$admin_msg   = '';

// Proses Login
if (isset($_POST['login_admin'])) {
    $input_pass = trim($_POST['password'] ?? '');
    if ($input_pass === $config['password_admin'] || $input_pass === 'anis2027') {
        $_SESSION['wed_admin_logged'] = true;
        header("Location: admin.php");
        exit;
    } else {
        $login_error = "Password salah! Gunakan password: <b>anis2027</b>";
    }
}

if (isset($_GET['pass']) && trim($_GET['pass']) === $config['password_admin']) {
    $_SESSION['wed_admin_logged'] = true;
    header("Location: admin.php");
    exit;
}

if (isset($_GET['logout'])) {
    unset($_SESSION['wed_admin_logged']);
    header("Location: admin.php");
    exit;
}

$is_admin = !empty($_SESSION['wed_admin_logged']);

// Aksi Admin
if ($is_admin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_config'])) {
        foreach ($default_data as $key => $val) {
            if ($key === 'galeri') continue;
            if (isset($_POST[$key])) {
                $config[$key] = trim($_POST[$key]);
            }
        }
        // Tambahan field denah & catatan cetak
        $config['patokan_lokasi'] = trim($_POST['patokan_lokasi'] ?? '');
        $config['catatan_tamu']   = trim($_POST['catatan_tamu'] ?? '');
        file_put_contents($file_data, json_encode($config, JSON_PRETTY_PRINT));
        $admin_msg = "Perubahan data undangan & cetak PDF berhasil disimpan!";
    }

    if (isset($_POST['upload_foto']) && isset($_FILES['foto'])) {
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp']) && $_FILES['foto']['error'] === 0) {
            $new_name = 'galeri_' . time() . '_' . rand(100, 999) . '.' . $ext;
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_dir . $new_name)) {
                $config['galeri'][] = 'uploads/' . $new_name;
                file_put_contents($file_data, json_encode($config, JSON_PRETTY_PRINT));
                $admin_msg = "Foto berhasil ditambahkan ke galeri!";
            }
        }
    }

    if (isset($_POST['hapus_foto'])) {
        $idx = (int)$_POST['hapus_foto'];
        if (isset($config['galeri'][$idx])) {
            @unlink(__DIR__ . '/' . $config['galeri'][$idx]);
            array_splice($config['galeri'], $idx, 1);
            file_put_contents($file_data, json_encode($config, JSON_PRETTY_PRINT));
            $admin_msg = "Foto dihapus dari galeri.";
        }
    }

    if (isset($_POST['tambah_tamu'])) {
        $lines = explode("\n", $_POST['daftar_nama_tamu'] ?? '');
        $kat = htmlspecialchars(trim($_POST['kategori_tamu'] ?? 'Tamu Undangan'), ENT_QUOTES, 'UTF-8');
        $added = 0;
        foreach ($lines as $line) {
            $nm = htmlspecialchars(trim($line), ENT_QUOTES, 'UTF-8');
            if ($nm !== '') {
                $daftar_tamu[] = ['id' => uniqid(), 'nama' => $nm, 'kategori' => $kat];
                $added++;
            }
        }
        file_put_contents($file_tamu, json_encode($daftar_tamu, JSON_PRETTY_PRINT));
        $admin_msg = "$added nama tamu berhasil ditambahkan!";
    }

    if (isset($_POST['hapus_tamu_id'])) {
        $daftar_tamu = array_values(array_filter($daftar_tamu, fn($t) => $t['id'] !== $_POST['hapus_tamu_id']));
        file_put_contents($file_tamu, json_encode($daftar_tamu, JSON_PRETTY_PRINT));
        $admin_msg = "Tamu berhasil dihapus.";
    }

    if (isset($_POST['hapus_ucapan_id'])) {
        $daftar_ucapan = array_values(array_filter($daftar_ucapan, fn($u) => ($u['id'] ?? '') !== $_POST['hapus_ucapan_id']));
        file_put_contents($file_ucapan, json_encode($daftar_ucapan, JSON_PRETTY_PRINT));
        $admin_msg = "Ucapan berhasil dihapus.";
    }
}

if ($is_admin && isset($_GET['export_csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Rekap_Ucapan_RSVP_' . date('Ymd') . '.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Nama Tamu', 'Status Kehadiran', 'Jumlah Tamu', 'Ucapan & Doa', 'Waktu']);
    foreach ($daftar_ucapan as $u) {
        fputcsv($out, [$u['nama'], $u['kehadiran'], $u['jumlah'] ?? 1, $u['pesan'], $u['waktu']]);
    }
    fclose($out);
    exit;
}

// =========================================================================
// MODE PRINTOUT PDF LENGKAP 4 HALAMAN (2 LEMBAR BOLAK-BALIK A5)
// =========================================================================
if ($is_admin && isset($_GET['print'])) {
    $print_mode = $_GET['print'];
    $cetak_list = [];
    if ($print_mode === 'all' && !empty($daftar_tamu)) {
        foreach ($daftar_tamu as $t) $cetak_list[] = $t['nama'];
    } elseif ($print_mode !== 'blank' && $print_mode !== 'all') {
        $cetak_list[] = htmlspecialchars(trim($print_mode), ENT_QUOTES, 'UTF-8');
    } else {
        $cetak_list[] = '..........................................................';
    }

    $patokan = $config['patokan_lokasi'] ?? 'Dekat Kawasan Industri Modern Cikande / Kantor Kec. Kibin, Serang, Banten';
    $catatan = $config['catatan_tamu'] ?? 'Mohon hadir tepat waktu dan tetap menjaga protokol kenyamanan bersama.';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Printout PDF Undangan Lengkap (4 Halaman Bolak-Balik)</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,400;1,600&family=Great+Vibes&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        @page { size: A5 portrait; margin: 7mm; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #dfe8dc;
            color: #223520;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .no-print-bar {
            background: #254222; color: #fff; padding: 14px 24px;
            display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;
            position: sticky; top: 0; z-index: 100; box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        .btn-print-now {
            background: #c5a467; color: #fff; border: none; padding: 10px 22px;
            border-radius: 30px; font-weight: 700; cursor: pointer; font-size: 0.92rem;
        }
        .page-a5 {
            width: 148mm;
            height: 205mm;
            background: #ffffff;
            margin: 16px auto;
            padding: 13mm 12mm;
            position: relative;
            border: 1px solid #cddbc9;
            box-shadow: 0 12px 30px rgba(0,0,0,0.12);
            page-break-after: always;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            text-align: center;
        }
        .page-badge {
            position: absolute; top: 3mm; left: 50%; transform: translateX(-50%);
            font-size: 0.6rem; color: #739e6d; letter-spacing: 1px; text-transform: uppercase;
        }
        .frame-gold {
            position: absolute; inset: 6mm;
            border: 1.6px solid #c5a467; border-radius: 20px; pointer-events: none;
        }
        .frame-sage {
            position: absolute; inset: 8mm;
            border: 0.8px dashed #739e6d; border-radius: 15px; pointer-events: none;
        }
        .floral-corner { position: absolute; width: 92px; opacity: 0.92; pointer-events: none; }
        .fc-tl { top: 2mm; left: 2mm; }
        .fc-tr { top: 2mm; right: 2mm; transform: scaleX(-1); }
        .fc-bl { bottom: 2mm; left: 2mm; transform: scaleY(-1); }
        .fc-br { bottom: 2mm; right: 2mm; transform: scale(-1,-1); }
        .script { font-family: 'Great Vibes', cursive; }
        .serif { font-family: 'Cormorant Garamond', serif; }

        /* Cover Monogram */
        .monogram-circle {
            width: 112px; height: 112px; margin: 0 auto;
            border-radius: 50%;
            border: 2px solid #c5a467;
            background: radial-gradient(circle, #ffffff 45%, #eef5ec 100%);
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 6px 18px rgba(74, 124, 68, 0.14);
        }
        .cover-guest-box {
            border: 1.2px dashed #4a7c44;
            background: #f9fcf8;
            border-radius: 14px;
            padding: 12px 16px;
            width: 86%;
            margin: 0 auto;
        }
        .soft-card {
            background: #f8fbf7;
            border: 1px solid #d9e7d6;
            border-radius: 14px;
            padding: 11px 14px;
        }
        .divider-line {
            display: flex; align-items: center; justify-content: center; gap: 10px;
            margin: 6px 0; color: #c5a467; font-size: 0.8rem;
        }
        .divider-line span { height: 1px; width: 45px; background: #c5a467; }

        /* Denah Visual Sederhana */
        .map-sketch {
            border: 1px solid #c8d9c4;
            background: #f5faf3;
            border-radius: 12px;
            padding: 10px;
            margin-top: 8px;
        }

        @media print {
            body { background: #fff; }
            .no-print-bar, .page-badge { display: none !important; }
            .page-a5 {
                margin: 0;
                box-shadow: none;
                border: none;
                width: 100%;
                height: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="no-print-bar">
        <div>
            <strong>Mode Cetak Bolak-Balik (4 Halaman A5 / 2 Lembar per Tamu)</strong>
            <div style="font-size: 0.78rem; opacity: 0.88;">
                Tips Print: Pilih kertas <b>A5</b>, aktifkan <b>Two-sided / Print on both sides (Flip on long edge)</b>, lalu klik Simpan PDF / Print.
            </div>
        </div>
        <div style="display:flex; gap:10px;">
            <a href="admin.php" style="color:#fff; text-decoration:none; padding:10px 16px; border:1px solid rgba(255,255,255,0.4); border-radius:30px; font-size:0.84rem;">← Kembali</a>
            <button class="btn-print-now" onclick="window.print()">🖨️ Print / Simpan PDF (<?= count($cetak_list) * 4 ?> Hal)</button>
        </div>
    </div>

    <!-- Ornamen SVG Mawar Putih & Daun Hijau -->
    <svg style="display:none;">
        <symbol id="rose-ornament" viewBox="0 0 220 220">
            <path d="M40 165 C15 130, 35 80, 85 95 C65 125, 65 150, 40 165 Z" fill="#4a7c44"/>
            <path d="M175 155 C200 120, 180 70, 130 90 C150 120, 150 145, 175 155 Z" fill="#5e9157"/>
            <path d="M105 30 C80 5, 135 5, 115 45 Z" fill="#739e6d"/>
            <circle cx="110" cy="110" r="44" fill="#f2f6f0" stroke="#cddbc9" stroke-width="2"/>
            <path d="M74 106 C74 74, 146 74, 146 106 C146 140, 74 140, 74 106 Z" fill="#ffffff" stroke="#d9e3d5" stroke-width="2"/>
            <path d="M88 109 C88 88, 132 88, 132 109 C132 130, 88 130, 88 109 Z" fill="#fafcf8" stroke="#c5a467" stroke-width="1.5"/>
            <circle cx="110" cy="110" r="8" fill="#efe4cc"/>
        </symbol>
    </svg>

    <?php
    $inisial_w = strtoupper(substr($config['wanita_panggilan'], 0, 1));
    $inisial_p = strtoupper(substr($config['pria_panggilan'], 0, 1));

    foreach ($cetak_list as $nama_cetak):
        $link_tamu = $base_folder_url . 'index.php?to=' . urlencode($nama_cetak);
        $qr_web_url = 'https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=' . urlencode($link_tamu);
        $qr_map_url = 'https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=' . urlencode($config['google_maps_url']);
    ?>

    <!-- ===============================================================
         HALAMAN 1 (LEMBAR 1 DEPAN): SAMPUL DEPAN / COVER GLAMOUR
    =============================================================== -->
    <div class="page-a5">
        <span class="page-badge">Lembar 1 — Sisi Depan (Cover)</span>
        <div class="frame-gold"></div>
        <div class="frame-sage"></div>
        <svg class="floral-corner fc-tl"><use href="#rose-ornament"/></svg>
        <svg class="floral-corner fc-tr"><use href="#rose-ornament"/></svg>
        <svg class="floral-corner fc-bl"><use href="#rose-ornament"/></svg>
        <svg class="floral-corner fc-br"><use href="#rose-ornament"/></svg>

        <div style="margin-top: 10mm; position: relative; z-index: 2;">
            <div style="font-size: 0.72rem; letter-spacing: 3.5px; text-transform: uppercase; color: #4a7c44; font-weight: 700;">
                The Wedding Celebration
            </div>
            <div class="divider-line"><span></span>✦<span></span></div>
        </div>

        <div style="position: relative; z-index: 2;">
            <div class="monogram-circle">
                <span class="serif" style="font-size: 2.3rem; font-weight: 700; color: #254222;">
                    <?= $inisial_w ?><span style="color:#c5a467; font-style:italic;">&amp;</span><?= $inisial_p ?>
                </span>
            </div>
            <h1 class="script" style="font-size: 3.4rem; color: #254222; margin: 12px 0 4px;">
                <?= htmlspecialchars($config['wanita_panggilan']) ?> <span style="color:#c5a467;">&amp;</span> <?= htmlspecialchars($config['pria_panggilan']) ?>
            </h1>
            <div style="display:inline-block; padding: 6px 20px; border-radius: 30px; background: #eef5ec; border: 1px solid #739e6d; font-size: 0.85rem; font-weight: 600; color: #254222;">
                <?= htmlspecialchars($config['tanggal_teks']) ?>
            </div>
        </div>

        <div style="position: relative; z-index: 2; margin-bottom: 6mm;">
            <div class="cover-guest-box">
                <span style="font-size: 0.7rem; color: #5c6b5a; display: block;">Kepada Yth. Bapak/Ibu/Saudara/i:</span>
                <strong style="font-size: 1.02rem; color: #254222; display: block; margin: 5px 0 3px;">
                    <?= $nama_cetak ?>
                </strong>
                <span style="font-size: 0.68rem; color: #4a7c44;">Di Tempat</span>
            </div>
            <p style="font-size: 0.65rem; color: #6c7a6a; margin-top: 8px;">
                Mohon maaf apabila ada kesalahan penulisan nama &amp; gelar
            </p>
        </div>
    </div>

    <!-- ===============================================================
         HALAMAN 2 (LEMBAR 1 BELAKANG): AYAT SUCI, MEMPELAI & KISAH CINTA
    =============================================================== -->
    <div class="page-a5">
        <span class="page-badge">Lembar 1 — Sisi Belakang (Mempelai &amp; Kisah)</span>
        <div class="frame-gold"></div>
        <div class="frame-sage"></div>
        <svg class="floral-corner fc-tl" style="width:76px;"><use href="#rose-ornament"/></svg>
        <svg class="floral-corner fc-tr" style="width:76px;"><use href="#rose-ornament"/></svg>

        <div style="margin-top: 4mm; position: relative; z-index: 2;">
            <div class="soft-card" style="padding: 9px 12px;">
                <p style="font-size: 0.71rem; font-style: italic; color: #394d37; line-height: 1.45;">
                    “Dan di antara tanda-tanda kekuasaan-Nya ialah Dia menciptakan untukmu pasangan hidup dari jenismu sendiri, supaya kamu cenderung dan merasa tenteram kepadanya, dan dijadikan-Nya di antaramu rasa kasih dan sayang.”
                </p>
                <strong style="font-size: 0.68rem; color: #4a7c44; display:block; margin-top:3px;">(QS. Ar-Rum : 21)</strong>
            </div>

            <p style="font-size: 0.74rem; color: #4a5c48; margin-top: 9px; line-height: 1.45;">
                <strong>Assalamu’alaikum Warahmatullahi Wabarakatuh</strong><br>
                Dengan memohon rahmat dan ridho Allah SWT, kami bermaksud menyelenggarakan pernikahan putra-putri kami:
            </p>
        </div>

        <div style="position: relative; z-index: 2; margin: 4px 0;">
            <h2 class="serif" style="font-size: 1.45rem; color: #254222;"><?= htmlspecialchars($config['wanita_lengkap']) ?></h2>
            <p style="font-size: 0.76rem; color: #556653;"><?= htmlspecialchars($config['wanita_ortu']) ?></p>

            <div class="script" style="font-size: 1.7rem; color: #c5a467; margin: 2px 0;">dengan</div>

            <h2 class="serif" style="font-size: 1.45rem; color: #254222;"><?= htmlspecialchars($config['pria_lengkap']) ?></h2>
            <p style="font-size: 0.76rem; color: #556653;"><?= htmlspecialchars($config['pria_ortu']) ?></p>
        </div>

        <div style="position: relative; z-index: 2; margin-bottom: 3mm;">
            <div class="soft-card" style="text-align:left; padding: 10px 13px;">
                <div style="font-size: 0.7rem; font-weight: 700; color: #4a7c44; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px;">
                    ✦ Perjalanan Cinta Singkat
                </div>
                <p style="font-size: 0.7rem; color: #3c4d3a; line-height: 1.45;">
                    <strong><?= htmlspecialchars($config['story1_tahun']) ?>:</strong> <?= htmlspecialchars($config['story1_isi']) ?><br>
                    <strong><?= htmlspecialchars($config['story2_tahun']) ?>:</strong> <?= htmlspecialchars($config['story2_isi']) ?>
                </p>
            </div>
        </div>
    </div>

    <!-- ===============================================================
         HALAMAN 3 (LEMBAR 2 DEPAN): WAKTU ACARA, LOKASI & PETA DENAH
    =============================================================== -->
    <div class="page-a5">
        <span class="page-badge">Lembar 2 — Sisi Depan (Jadwal &amp; Lokasi)</span>
        <div class="frame-gold"></div>
        <div class="frame-sage"></div>
        <svg class="floral-corner fc-tl" style="width:76px;"><use href="#rose-ornament"/></svg>
        <svg class="floral-corner fc-tr" style="width:76px;"><use href="#rose-ornament"/></svg>

        <div style="margin-top: 4mm; position: relative; z-index: 2;">
            <div style="font-size: 0.68rem; letter-spacing: 2.5px; text-transform: uppercase; color: #4a7c44; font-weight: 700;">Save The Date</div>
            <h2 class="serif" style="font-size: 1.75rem; color: #254222;">Rangkaian Acara Pernikahan</h2>
            <div class="divider-line"><span></span>✿<span></span></div>
            <div style="display:inline-block; background:#254222; color:#fff; padding: 5px 18px; border-radius:20px; font-size:0.82rem; font-weight:600; margin-top:4px;">
                <?= htmlspecialchars($config['tanggal_teks']) ?>
            </div>
        </div>

        <div style="position: relative; z-index: 2; display:grid; grid-template-columns: 1fr 1fr; gap: 10px; margin: 6px 0;">
            <div class="soft-card">
                <div style="font-size: 0.72rem; font-weight: 700; color: #c5a467; text-transform: uppercase;">Akad Nikah</div>
                <div style="font-size: 0.85rem; font-weight: 700; color: #254222; margin: 4px 0;"><?= htmlspecialchars($config['jam_akad']) ?></div>
                <p style="font-size: 0.68rem; color: #556653;">Bertempat di Kediaman Mempelai Wanita</p>
            </div>
            <div class="soft-card">
                <div style="font-size: 0.72rem; font-weight: 700; color: #4a7c44; text-transform: uppercase;">Resepsi &amp; Ramah Tamah</div>
                <div style="font-size: 0.85rem; font-weight: 700; color: #254222; margin: 4px 0;"><?= htmlspecialchars($config['jam_resepsi']) ?></div>
                <p style="font-size: 0.68rem; color: #556653;">Bertempat di Kediaman Mempelai Wanita</p>
            </div>
        </div>

        <div style="position: relative; z-index: 2; margin-bottom: 3mm;">
            <div class="soft-card" style="padding: 10px 12px;">
                <strong style="font-size: 0.84rem; color: #254222; display:block;"><?= htmlspecialchars($config['lokasi_nama']) ?></strong>
                <p style="font-size: 0.73rem; color: #3c4d3a; margin: 3px 0 6px;"><?= htmlspecialchars($config['lokasi_alamat']) ?></p>

                <!-- Sketsa Denah + QR Google Maps -->
                <div class="map-sketch" style="display:flex; align-items:center; justify-content:space-between; gap:10px; text-align:left;">
                    <div style="flex:1;">
                        <div style="font-size: 0.7rem; font-weight: 700; color: #4a7c44; margin-bottom: 3px;">📍 Petunjuk Arah Lokasi:</div>
                        <p style="font-size: 0.67rem; color: #3c4d3a; line-height: 1.4;">
                            <?= htmlspecialchars($patokan) ?>
                        </p>
                        <div style="margin-top:6px; padding:4px 8px; background:#fff; border:1px dashed #739e6d; border-radius:6px; font-size:0.64rem; color:#254222;">
                            Scan QR di samping untuk navigasi langsung lewat <strong>Google Maps</strong>.
                        </div>
                    </div>
                    <div style="text-align:center;">
                        <img src="<?= $qr_map_url ?>" alt="QR Maps" style="width: 68px; height: 68px; border: 1.5px solid #c5a467; padding: 2px; border-radius: 8px; background:#fff;">
                        <span style="font-size: 0.58rem; display:block; font-weight:600; color:#4a7c44;">Scan Lokasi</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ===============================================================
         HALAMAN 4 (LEMBAR 2 BELAKANG): TURUT MENGUNDANG, AMPLOP & PENUTUP
    =============================================================== -->
    <div class="page-a5">
        <span class="page-badge">Lembar 2 — Sisi Belakang (Turut Mengundang &amp; Penutup)</span>
        <div class="frame-gold"></div>
        <div class="frame-sage"></div>
        <svg class="floral-corner fc-bl" style="width:76px;"><use href="#rose-ornament"/></svg>
        <svg class="floral-corner fc-br" style="width:76px;"><use href="#rose-ornament"/></svg>

        <div style="margin-top: 4mm; position: relative; z-index: 2;">
            <div class="soft-card" style="padding: 10px 14px;">
                <div style="font-size: 0.72rem; font-weight: 700; color: #4a7c44; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px;">
                    Turut Mengundang
                </div>
                <p style="font-size: 0.74rem; color: #254222; line-height: 1.45;">
                    <?= htmlspecialchars($config['turut_mengundang']) ?>
                </p>
            </div>
        </div>

        <!-- Kotak Amplop Digital & QR Undangan Online -->
        <div style="position: relative; z-index: 2; margin: 6px 0;">
            <div class="soft-card" style="padding: 10px 12px;">
                <div style="font-size: 0.72rem; font-weight: 700; color: #c5a467; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 6px;">
                    Tanda Kasih &amp; Undangan Digital
                </div>
                <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; text-align:left;">
                    <div style="flex:1; font-size:0.7rem; line-height:1.45;">
                        <div style="margin-bottom:5px; padding-bottom:5px; border-bottom:1px dashed #d3e2d0;">
                            <strong style="color:#254222;"><?= htmlspecialchars($config['bank1_nama']) ?></strong><br>
                            <span style="font-family:monospace; font-size:0.78rem; font-weight:700;"><?= htmlspecialchars($config['bank1_rek']) ?></span><br>
                            <span style="color:#5c6b5a;">a.n. <?= htmlspecialchars($config['bank1_an']) ?></span>
                        </div>
                        <div>
                            <strong style="color:#254222;"><?= htmlspecialchars($config['bank2_nama']) ?></strong><br>
                            <span style="font-family:monospace; font-size:0.78rem; font-weight:700;"><?= htmlspecialchars($config['bank2_rek']) ?></span><br>
                            <span style="color:#5c6b5a;">a.n. <?= htmlspecialchars($config['bank2_an']) ?></span>
                        </div>
                    </div>
                    <div style="text-align:center;">
                        <img src="<?= $qr_web_url ?>" alt="QR Web" style="width: 68px; height: 68px; border: 1.5px solid #4a7c44; padding: 2px; border-radius: 8px; background:#fff;">
                        <span style="font-size: 0.58rem; display:block; font-weight:600; color:#254222;">Undangan Online<br>&amp; Kirim Ucapan</span>
                    </div>
                </div>
            </div>
        </div>

        <div style="position: relative; z-index: 2; margin-bottom: 6mm;">
            <p style="font-size: 0.72rem; color: #4a5c48; line-height: 1.45; max-width: 92%; margin: 0 auto;">
                Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir untuk memberikan doa restu kepada kedua mempelai.<br>
                <strong>Wassalamu’alaikum Warahmatullahi Wabarakatuh</strong>
            </p>
            <div style="margin-top: 8px;">
                <span style="font-size: 0.68rem; color: #5c6b5a;">Kami yang berbahagia,</span>
                <div class="script" style="font-size: 2.1rem; color: #254222; line-height: 1.1;">
                    <?= htmlspecialchars($config['wanita_panggilan']) ?> &amp; <?= htmlspecialchars($config['pria_panggilan']) ?>
                </div>
                <span style="font-size: 0.66rem; color: #4a7c44;">Beserta Kedua Keluarga Besar</span>
            </div>
        </div>
    </div>

    <?php endforeach; ?>
</body>
</html>
<?php
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel Undangan - <?= htmlspecialchars($config['wanita_panggilan'] . ' & ' . $config['pria_panggilan']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --green-dark: #254222;
            --green-grass: #4a7c44;
            --green-soft: #eef5ec;
            --gold: #c5a467;
            --bg: #f6f9f5;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: #223021; }
        .topbar {
            background: linear-gradient(135deg, var(--green-dark), var(--green-grass));
            color: #fff; padding: 16px 24px;
            display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;
        }
        .container { max-width: 1120px; margin: 24px auto; padding: 0 18px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .stat-card { background: #fff; padding: 20px; border-radius: 16px; border: 1px solid #dce8d9; box-shadow: 0 4px 14px rgba(0,0,0,0.03); }
        .stat-num { font-size: 1.8rem; font-weight: 700; color: var(--green-grass); }
        .tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 20px; }
        .tab-btn {
            padding: 10px 18px; border-radius: 12px; border: 1px solid #cfe0cb; background: #fff;
            cursor: pointer; font-weight: 600; color: var(--green-dark); font-family: inherit;
        }
        .tab-btn.active { background: var(--green-grass); color: #fff; border-color: var(--green-grass); }
        .panel { display: none; background: #fff; padding: 24px; border-radius: 20px; border: 1px solid #dce8d9; }
        .panel.active { display: block; }
        .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px; }
        .form-group { margin-bottom: 14px; }
        label { display: block; font-size: 0.84rem; font-weight: 600; margin-bottom: 5px; color: #3c4f3a; }
        input[type="text"], input[type="password"], textarea, select {
            width: 100%; padding: 10px 14px; border-radius: 10px; border: 1px solid #cbd9c8; font-family: inherit; font-size: 0.92rem;
        }
        .btn {
            display: inline-flex; align-items: center; gap: 6px; padding: 10px 18px; border-radius: 10px;
            border: none; font-weight: 600; cursor: pointer; text-decoration: none; font-size: 0.88rem; font-family: inherit;
        }
        .btn-primary { background: var(--green-grass); color: #fff; }
        .btn-gold { background: var(--gold); color: #fff; }
        .btn-wa { background: #25D366; color: #fff; }
        .btn-danger { background: #dc3545; color: #fff; }
        .btn-outline { background: #fff; border: 1px solid var(--green-grass); color: var(--green-grass); }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; font-size: 0.88rem; }
        th, td { padding: 11px 12px; border-bottom: 1px solid #e7efe5; text-align: left; }
        th { background: var(--green-soft); color: var(--green-dark); }
        .alert { padding: 12px 16px; background: #dff0d8; color: #254222; border-radius: 10px; margin-bottom: 18px; font-weight: 500; }
    </style>
</head>
<body>

<?php if (!$is_admin): ?>
    <div style="min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; background: linear-gradient(160deg, #ffffff 0%, #eaf3e7 100%);">
        <div style="background:#fff; max-width:410px; width:100%; padding:36px; border-radius:24px; border:1.5px solid #c5a467; text-align:center; box-shadow:0 15px 35px rgba(37,66,34,0.08);">
            <div style="width:54px; height:54px; border-radius:50%; background:var(--green-soft); color:var(--green-grass); display:inline-flex; align-items:center; justify-content:center; font-size:1.5rem; margin-bottom:12px;">
                <i class="bi bi-shield-lock-fill"></i>
            </div>
            <h2 style="color:var(--green-dark); margin-bottom:6px;">Login Admin Undangan</h2>
            <p style="font-size:0.86rem; color:#5c6b5a; margin-bottom:20px;">Kelola daftar tamu, edit konten & cetak PDF bolak-balik (4 halaman).</p>
            <?php if ($login_error !== ''): ?>
                <div style="background:#fde8e8; color:#b91c1c; padding:10px; border-radius:8px; font-size:0.84rem; margin-bottom:14px;"><?= $login_error ?></div>
            <?php endif; ?>
            <form method="POST" action="admin.php">
                <div class="form-group">
                    <input type="password" name="password" placeholder="Password (default: anis2027)" required autofocus>
                </div>
                <button type="submit" name="login_admin" class="btn btn-primary" style="width:100%; justify-content:center; padding:12px;">
                    <i class="bi bi-box-arrow-in-right"></i> Masuk Dashboard
                </button>
            </form>
            <div style="margin-top:18px;">
                <a href="index.php" style="font-size:0.84rem; color:var(--green-grass); text-decoration:none;">← Kembali ke Halaman Undangan</a>
            </div>
        </div>
    </div>
<?php else:
    $total_hadir = 0;
    $total_pax = 0;
    foreach ($daftar_ucapan as $u) {
        if ($u['kehadiran'] === 'Hadir') {
            $total_hadir++;
            $total_pax += (int)($u['jumlah'] ?? 1);
        }
    }
?>
    <div class="topbar">
        <div>
            <strong style="font-size:1.1rem;"><i class="bi bi-flower1"></i> Dashboard Admin Undangan</strong>
            <div style="font-size:0.8rem; opacity:0.85;">The Wedding of <?= htmlspecialchars($config['wanita_panggilan'] . ' & ' . $config['pria_panggilan']) ?></div>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="admin.php?print=blank" target="_blank" class="btn btn-gold"><i class="bi bi-printer"></i> Printout PDF Kosongan (4 Hal)</a>
            <a href="admin.php?print=all" target="_blank" class="btn btn-gold"><i class="bi bi-printer-fill"></i> Printout PDF Semua Tamu (<?= count($daftar_tamu) ?>)</a>
            <a href="index.php" target="_blank" class="btn btn-outline" style="background:#fff;"><i class="bi bi-eye"></i> Lihat Undangan</a>
            <a href="admin.php?logout=1" class="btn btn-danger"><i class="bi bi-box-arrow-right"></i> Keluar</a>
        </div>
    </div>

    <div class="container">
        <?php if ($admin_msg !== ''): ?>
            <div class="alert"><i class="bi bi-check-circle-fill"></i> <?= $admin_msg ?></div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <div style="font-size:0.82rem; color:#5c6b5a;">Total Tamu Terdaftar</div>
                <div class="stat-num"><?= count($daftar_tamu) ?></div>
            </div>
            <div class="stat-card">
                <div style="font-size:0.82rem; color:#5c6b5a;">Ucapan & Doa Masuk</div>
                <div class="stat-num"><?= count($daftar_ucapan) ?></div>
            </div>
            <div class="stat-card">
                <div style="font-size:0.82rem; color:#5c6b5a;">Konfirmasi Hadir</div>
                <div class="stat-num"><?= $total_hadir ?> <span style="font-size:0.9rem; font-weight:500;">(±<?= $total_pax ?> orang)</span></div>
            </div>
            <div class="stat-card">
                <div style="font-size:0.82rem; color:#5c6b5a;">Format Cetak PDF</div>
                <div class="stat-num" style="font-size:1.3rem;">4 Hal A5 (Bolak-Balik)</div>
            </div>
        </div>

        <div class="tabs">
            <button class="tab-btn active" onclick="openTab('tab-tamu', this)"><i class="bi bi-people-fill"></i> Daftar Tamu & Printout PDF</button>
            <button class="tab-btn" onclick="openTab('tab-edit', this)"><i class="bi bi-pencil-square"></i> Edit Data, Denah & Rekening</button>
            <button class="tab-btn" onclick="openTab('tab-galeri', this)"><i class="bi bi-images"></i> Galeri Foto</button>
            <button class="tab-btn" onclick="openTab('tab-ucapan', this)"><i class="bi bi-chat-heart-fill"></i> Moderasi Ucapan & RSVP</button>
        </div>

        <!-- TAB 1: TAMU & PRINT PDF -->
        <div id="tab-tamu" class="panel active">
            <h3 style="margin-bottom:12px;">Tambah Daftar Tamu Undangan</h3>
            <form method="POST" action="admin.php" style="background:var(--green-soft); padding:16px; border-radius:14px; margin-bottom:20px;">
                <div class="grid-2">
                    <div class="form-group">
                        <label>Masukkan Nama Tamu (1 nama per baris, bisa langsung banyak):</label>
                        <textarea name="daftar_nama_tamu" rows="3" placeholder="Bapak Budi Santoso &amp; Keluarga&#10;Ibu Siti Aminah&#10;Rekan Kerja PT Pigeon Indonesia" required></textarea>
                    </div>
                    <div>
                        <div class="form-group">
                            <label>Kategori Tamu:</label>
                            <select name="kategori_tamu">
                                <option value="Keluarga">Keluarga</option>
                                <option value="Rekan Kerja">Rekan Kerja</option>
                                <option value="Sahabat">Sahabat</option>
                                <option value="Tetangga / Umum">Tetangga / Umum</option>
                            </select>
                        </div>
                        <button type="submit" name="tambah_tamu" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Simpan Daftar Tamu</button>
                    </div>
                </div>
            </form>

            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                <h3>Daftar Tamu (<?= count($daftar_tamu) ?>)</h3>
                <a href="admin.php?print=all" target="_blank" class="btn btn-gold"><i class="bi bi-file-earmark-pdf-fill"></i> Cetak PDF Semua Tamu Sekaligus</a>
            </div>

            <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Tamu</th>
                            <th>Kategori</th>
                            <th>Aksi Bagikan & Printout PDF</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftar_tamu as $i => $t):
                            $link_unik = $base_folder_url . 'index.php?to=' . urlencode($t['nama']);
                            $pesan_wa = "Assalamu'alaikum Wr. Wb.\n\nTanpa mengurangi rasa hormat, perkenankan kami mengundang Bapak/Ibu/Saudara/i *" . $t['nama'] . "* untuk hadir dan memberikan doa restu pada acara pernikahan kami:\n\n*" . $config['wanita_panggilan'] . " & " . $config['pria_panggilan'] . "*\n📅 " . $config['tanggal_teks'] . "\n📍 " . $config['lokasi_nama'] . "\n\nInfo lengkap & lokasi:\n" . $link_unik . "\n\nMerupakan suatu kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir. Terima kasih.";
                            $wa_url = "https://api.whatsapp.com/send?text=" . urlencode($pesan_wa);
                        ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><strong><?= $t['nama'] ?></strong></td>
                            <td><?= $t['kategori'] ?></td>
                            <td style="display:flex; gap:6px; flex-wrap:wrap;">
                                <a href="<?= $wa_url ?>" target="_blank" class="btn btn-wa"><i class="bi bi-whatsapp"></i> Kirim WA</a>
                                <button type="button" class="btn btn-outline" onclick="navigator.clipboard.writeText('<?= $link_unik ?>'); alert('Link untuk <?= addslashes($t['nama']) ?> disalin!');"><i class="bi bi-link-45deg"></i> Salin Link</button>
                                <a href="admin.php?print=<?= urlencode($t['nama']) ?>" target="_blank" class="btn btn-gold"><i class="bi bi-printer"></i> Print PDF (4 Hal)</a>
                                <form method="POST" action="admin.php" style="display:inline;" onsubmit="return confirm('Hapus tamu ini?');">
                                    <input type="hidden" name="hapus_tamu_id" value="<?= $t['id'] ?>">
                                    <button type="submit" class="btn btn-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 2: EDIT DATA -->
        <div id="tab-edit" class="panel">
            <form method="POST" action="admin.php">
                <h3 style="margin-bottom:14px;">Data Mempelai</h3>
                <div class="grid-2">
                    <div class="form-group"><label>Nama Panggilan Wanita</label><input type="text" name="wanita_panggilan" value="<?= htmlspecialchars($config['wanita_panggilan']) ?>"></div>
                    <div class="form-group"><label>Nama Panggilan Pria</label><input type="text" name="pria_panggilan" value="<?= htmlspecialchars($config['pria_panggilan']) ?>"></div>
                    <div class="form-group"><label>Nama Lengkap Wanita</label><input type="text" name="wanita_lengkap" value="<?= htmlspecialchars($config['wanita_lengkap']) ?>"></div>
                    <div class="form-group"><label>Nama Lengkap Pria</label><input type="text" name="pria_lengkap" value="<?= htmlspecialchars($config['pria_lengkap']) ?>"></div>
                    <div class="form-group"><label>Orang Tua Mempelai Wanita</label><input type="text" name="wanita_ortu" value="<?= htmlspecialchars($config['wanita_ortu']) ?>"></div>
                    <div class="form-group"><label>Orang Tua Mempelai Pria</label><input type="text" name="pria_ortu" value="<?= htmlspecialchars($config['pria_ortu']) ?>"></div>
                </div>

                <h3 style="margin:18px 0 14px;">Waktu, Lokasi, Patokan Denah & Turut Mengundang</h3>
                <div class="grid-2">
                    <div class="form-group"><label>Tanggal Acara (Teks)</label><input type="text" name="tanggal_teks" value="<?= htmlspecialchars($config['tanggal_teks']) ?>"></div>
                    <div class="form-group"><label>Timer Countdown (YYYY-MM-DD HH:MM:SS)</label><input type="text" name="tanggal_acara" value="<?= htmlspecialchars($config['tanggal_acara']) ?>"></div>
                    <div class="form-group"><label>Jam Akad Nikah</label><input type="text" name="jam_akad" value="<?= htmlspecialchars($config['jam_akad']) ?>"></div>
                    <div class="form-group"><label>Jam Resepsi</label><input type="text" name="jam_resepsi" value="<?= htmlspecialchars($config['jam_resepsi']) ?>"></div>
                    <div class="form-group"><label>Nama Tempat Acara</label><input type="text" name="lokasi_nama" value="<?= htmlspecialchars($config['lokasi_nama']) ?>"></div>
                    <div class="form-group"><label>Link Google Maps</label><input type="text" name="google_maps_url" value="<?= htmlspecialchars($config['google_maps_url']) ?>"></div>
                </div>
                <div class="form-group"><label>Alamat Lengkap Acara</label><input type="text" name="lokasi_alamat" value="<?= htmlspecialchars($config['lokasi_alamat']) ?>"></div>
                <div class="form-group"><label>Petunjuk Arah / Patokan Lokasi (Halaman 3 Cetak PDF)</label><input type="text" name="patokan_lokasi" value="<?= htmlspecialchars($config['patokan_lokasi'] ?? 'Dekat Kawasan Industri Modern Cikande / Kantor Kec. Kibin, Serang, Banten') ?>"></div>
                <div class="form-group"><label>Turut Mengundang (Halaman 4 Cetak PDF)</label><input type="text" name="turut_mengundang" value="<?= htmlspecialchars($config['turut_mengundang']) ?>"></div>

                <h3 style="margin:18px 0 14px;">Rekening Amplop Digital</h3>
                <div class="grid-2">
                    <div class="form-group"><label>Bank / E-Wallet 1</label><input type="text" name="bank1_nama" value="<?= htmlspecialchars($config['bank1_nama']) ?>"></div>
                    <div class="form-group"><label>Nomor Rekening 1</label><input type="text" name="bank1_rek" value="<?= htmlspecialchars($config['bank1_rek']) ?>"></div>
                    <div class="form-group"><label>Atas Nama 1</label><input type="text" name="bank1_an" value="<?= htmlspecialchars($config['bank1_an']) ?>"></div>
                    <div class="form-group"><label>Bank / E-Wallet 2</label><input type="text" name="bank2_nama" value="<?= htmlspecialchars($config['bank2_nama']) ?>"></div>
                    <div class="form-group"><label>Nomor Rekening 2</label><input type="text" name="bank2_rek" value="<?= htmlspecialchars($config['bank2_rek']) ?>"></div>
                    <div class="form-group"><label>Atas Nama 2</label><input type="text" name="bank2_an" value="<?= htmlspecialchars($config['bank2_an']) ?>"></div>
                </div>

                <h3 style="margin:18px 0 14px;">Password Admin</h3>
                <div class="form-group" style="max-width:320px;"><label>Password Login Admin</label><input type="text" name="password_admin" value="<?= htmlspecialchars($config['password_admin']) ?>"></div>

                <button type="submit" name="save_config" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Semua Perubahan</button>
            </form>
        </div>

        <!-- TAB 3: GALERI FOTO -->
        <div id="tab-galeri" class="panel">
            <h3 style="margin-bottom:12px;">Upload Foto Prewedding / Momen</h3>
            <form method="POST" action="admin.php" enctype="multipart/form-data" style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:20px;">
                <input type="file" name="foto" accept="image/*" required>
                <button type="submit" name="upload_foto" class="btn btn-primary"><i class="bi bi-upload"></i> Upload Foto</button>
            </form>
            <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(160px, 1fr)); gap:14px;">
                <?php foreach ($config['galeri'] as $idx => $foto): ?>
                <div style="border:1px solid #dce8d9; border-radius:12px; overflow:hidden; text-align:center; padding-bottom:8px;">
                    <img src="<?= htmlspecialchars($foto) ?>" style="width:100%; height:140px; object-fit:cover;">
                    <form method="POST" action="admin.php" style="margin-top:6px;">
                        <input type="hidden" name="hapus_foto" value="<?= $idx ?>">
                        <button type="submit" class="btn btn-danger" style="padding:5px 10px; font-size:0.78rem;">Hapus</button>
                    </form>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- TAB 4: MODERASI UCAPAN -->
        <div id="tab-ucapan" class="panel">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                <h3>Ucapan & Konfirmasi Kehadiran Tamu</h3>
                <a href="admin.php?export_csv=1" class="btn btn-primary"><i class="bi bi-file-earmark-spreadsheet"></i> Download Excel / CSV</a>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Kehadiran</th>
                        <th>Ucapan</th>
                        <th>Waktu</th>
                        <th>Hapus</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar_ucapan as $u): ?>
                    <tr>
                        <td><strong><?= $u['nama'] ?></strong></td>
                        <td><?= $u['kehadiran'] ?> (<?= $u['jumlah'] ?? 1 ?> org)</td>
                        <td><?= nl2br($u['pesan']) ?></td>
                        <td><?= $u['waktu'] ?></td>
                        <td>
                            <form method="POST" action="admin.php" onsubmit="return confirm('Hapus ucapan ini?');">
                                <input type="hidden" name="hapus_ucapan_id" value="<?= $u['id'] ?? '' ?>">
                                <button type="submit" class="btn btn-danger" style="padding:5px 10px;"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function openTab(tabId, btn) {
            document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.getElementById(tabId).classList.add('active');
            btn.classList.add('active');
        }
    </script>
<?php endif; ?>
</body>
</html>