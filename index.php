<?php
require_once __DIR__ . '/config.php';

// Handler AJAX Kirim Ucapan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'kirim_ucapan') {
    header('Content-Type: application/json');
    $nama = htmlspecialchars(trim($_POST['nama'] ?? ''), ENT_QUOTES, 'UTF-8');
    $kehadiran = htmlspecialchars(trim($_POST['kehadiran'] ?? 'Hadir'), ENT_QUOTES, 'UTF-8');
    $jumlah = max(1, min(10, (int)($_POST['jumlah'] ?? 1)));
    $pesan = htmlspecialchars(trim($_POST['pesan'] ?? ''), ENT_QUOTES, 'UTF-8');

    if ($nama === '' || $pesan === '') {
        echo json_encode(['status' => 'error', 'message' => 'Nama dan ucapan wajib diisi.']);
        exit;
    }

    $entri = [
        'id' => uniqid(),
        'nama' => $nama,
        'kehadiran' => $kehadiran,
        'jumlah' => $jumlah,
        'pesan' => $pesan,
        'waktu' => date('d M Y, H:i') . ' WIB'
    ];
    array_unshift($daftar_ucapan, $entri);
    file_put_contents($file_ucapan, json_encode($daftar_ucapan, JSON_PRETTY_PRINT));
    echo json_encode(['status' => 'success', 'data' => $entri]);
    exit;
}

$nama_tamu = isset($_GET['to']) ? htmlspecialchars(trim($_GET['to']), ENT_QUOTES, 'UTF-8') : 'Bapak/Ibu/Saudara/i';
$qr_tamu_url = 'https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=' . urlencode($nama_tamu);
$gcal_url = 'https://calendar.google.com/calendar/render?action=TEMPLATE&text=' . urlencode('Pernikahan ' . $config['wanita_panggilan'] . ' & ' . $config['pria_panggilan']) . '&dates=20270201T020000Z/20270201T080000Z&location=' . urlencode($config['lokasi_alamat']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>The Wedding of <?= htmlspecialchars($config['wanita_panggilan'] . ' & ' . $config['pria_panggilan']) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,400;1,600&family=Great+Vibes&family=Plus+Jakarta+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --white-pure: #ffffff;
            --white-soft: #fafcf9;
            --cream-glam: #f4f7f2;
            --green-grass: #4a7c44;
            --green-sage: #739e6d;
            --green-dark: #254222;
            --green-light: #e5efe3;
            --gold-glam: #c5a467;
            --gold-soft: #e6d5b2;
            --text-dark: #243023;
            --text-muted: #5c6b5a;
            --shadow-soft: 0 15px 40px rgba(37, 66, 34, 0.08);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--white-soft);
            color: var(--text-dark);
            overflow-x: hidden;
            background-image:
                radial-gradient(circle at 15% 20%, rgba(115, 158, 109, 0.09) 0%, transparent 45%),
                radial-gradient(circle at 85% 75%, rgba(197, 164, 103, 0.09) 0%, transparent 45%);
        }
        h1, h2, h3, .serif { font-family: 'Cormorant Garamond', serif; }
        .script { font-family: 'Great Vibes', cursive; }

        #petals-canvas { position: fixed; inset: 0; pointer-events: none; z-index: 50; }

        #cover-overlay {
            position: fixed; inset: 0; z-index: 999;
            background: linear-gradient(160deg, #ffffff 0%, #f1f7ef 55%, #e1eedd 100%);
            display: flex; align-items: center; justify-content: center; text-align: center; padding: 24px;
            transition: transform 1.1s cubic-bezier(0.77, 0, 0.175, 1), opacity 0.9s ease;
        }
        #cover-overlay.opened { transform: translateY(-100%); opacity: 0; pointer-events: none; }
        .cover-card {
            position: relative; max-width: 460px; width: 100%;
            background: rgba(255, 255, 255, 0.88); backdrop-filter: blur(14px);
            border: 1.5px solid rgba(197, 164, 103, 0.45);
            border-radius: 220px 220px 28px 28px;
            padding: 52px 28px 40px;
            box-shadow: 0 25px 60px rgba(37, 66, 34, 0.12);
        }
        .cover-card::before {
            content: ''; position: absolute; inset: 10px;
            border: 1px solid rgba(74, 124, 68, 0.25);
            border-radius: 210px 210px 20px 20px; pointer-events: none;
        }
        .rose-badge { width: 92px; height: 92px; margin: 0 auto 12px; animation: floatSlow 4s ease-in-out infinite; }
        @keyframes floatSlow { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-7px); } }
        .guest-box {
            margin: 20px auto 24px; padding: 14px 20px;
            background: linear-gradient(135deg, #f6faf4, #ffffff);
            border: 1px dashed var(--green-sage); border-radius: 16px;
        }
        .btn-glam {
            display: inline-flex; align-items: center; gap: 9px;
            background: linear-gradient(135deg, var(--green-grass), var(--green-dark));
            color: #fff; border: 1px solid var(--gold-soft);
            padding: 13px 28px; border-radius: 50px;
            font-size: 0.92rem; font-weight: 500; cursor: pointer;
            box-shadow: 0 10px 25px rgba(74, 124, 68, 0.3);
            transition: all 0.35s ease; text-decoration: none;
        }
        .btn-glam:hover { transform: translateY(-3px); box-shadow: 0 14px 30px rgba(74, 124, 68, 0.42); }
        .btn-outline-glam {
            display: inline-flex; align-items: center; gap: 8px;
            background: #fff; color: var(--green-grass);
            border: 1.5px solid var(--green-grass);
            padding: 11px 22px; border-radius: 50px;
            font-size: 0.88rem; font-weight: 600; text-decoration: none;
            transition: all 0.3s ease;
        }
        .btn-outline-glam:hover { background: var(--green-grass); color: #fff; }

        .container { max-width: 800px; margin: 0 auto; padding: 0 20px; position: relative; }
        section { padding: 68px 0; position: relative; }
        .section-header { text-align: center; margin-bottom: 38px; }
        .section-subtitle { font-size: 0.78rem; text-transform: uppercase; letter-spacing: 3px; color: var(--green-grass); font-weight: 600; margin-bottom: 6px; display: block; }
        .section-title { font-size: 2.45rem; color: var(--green-dark); font-weight: 700; line-height: 1.15; }
        .divider-floral { display: flex; align-items: center; justify-content: center; gap: 12px; margin-top: 10px; color: var(--gold-glam); }
        .divider-floral span { height: 1px; width: 65px; background: linear-gradient(90deg, transparent, var(--gold-glam), transparent); }

        .hero {
            min-height: 94vh; display: flex; align-items: center; justify-content: center; text-align: center;
            padding: 76px 20px 56px;
            background: radial-gradient(circle at top center, rgba(229, 239, 227, 0.85) 0%, rgba(255,255,255,0) 70%), linear-gradient(180deg, #ffffff 0%, #f4f9f2 100%);
            position: relative; overflow: hidden;
        }
        .corner-floral { position: absolute; width: 210px; max-width: 44vw; pointer-events: none; opacity: 0.92; }
        .corner-tl { top: -10px; left: -10px; }
        .corner-tr { top: -10px; right: -10px; transform: scaleX(-1); }
        .corner-bl { bottom: -10px; left: -10px; transform: scaleY(-1); }
        .corner-br { bottom: -10px; right: -10px; transform: scale(-1, -1); }
        .hero-frame {
            background: rgba(255, 255, 255, 0.82); backdrop-filter: blur(12px);
            border: 1px solid rgba(197, 164, 103, 0.45); border-radius: 32px;
            padding: 46px 26px; max-width: 620px; width: 100%;
            box-shadow: var(--shadow-soft); position: relative; z-index: 2;
        }
        .couple-names-hero { font-size: 3.9rem; color: var(--green-dark); margin: 12px 0; line-height: 1.1; }
        .countdown-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; max-width: 400px; margin: 24px auto 0; }
        .count-box { background: linear-gradient(145deg, #ffffff, #edf5eb); border: 1px solid rgba(115, 158, 109, 0.35); border-radius: 16px; padding: 12px 6px; }
        .count-num { font-family: 'Cormorant Garamond', serif; font-size: 1.85rem; font-weight: 700; color: var(--green-grass); display: block; line-height: 1; }
        .count-label { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); margin-top: 4px; display: block; }

        .couple-grid { display: grid; grid-template-columns: 1fr auto 1fr; gap: 22px; align-items: center; }
        .person-card {
            background: var(--white-pure); border-radius: 28px; padding: 34px 22px; text-align: center;
            border: 1px solid rgba(115, 158, 109, 0.25); box-shadow: var(--shadow-soft); transition: transform 0.35s ease;
        }
        .person-card:hover { transform: translateY(-6px); }
        .avatar-ring {
            width: 118px; height: 118px; border-radius: 50%; margin: 0 auto 16px; padding: 6px;
            background: linear-gradient(135deg, var(--gold-glam), var(--green-sage));
        }
        .avatar-inner {
            width: 100%; height: 100%; border-radius: 50%; background: var(--cream-glam);
            display: flex; align-items: center; justify-content: center;
            font-family: 'Great Vibes', cursive; font-size: 2.5rem; color: var(--green-dark);
        }

        .story-timeline { display: flex; flex-direction: column; gap: 18px; }
        .story-card {
            background: #fff; border-radius: 22px; padding: 24px 26px;
            border-left: 5px solid var(--green-grass);
            box-shadow: var(--shadow-soft);
        }
        .story-badge {
            display: inline-block; background: var(--green-light); color: var(--green-dark);
            font-size: 0.76rem; font-weight: 700; padding: 4px 12px; border-radius: 20px; margin-bottom: 8px;
        }

        .event-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 22px; }
        .event-card {
            background: linear-gradient(180deg, #ffffff 0%, #f5faf3 100%);
            border: 1.5px solid rgba(197, 164, 103, 0.35); border-radius: 26px;
            padding: 32px 24px; text-align: center; box-shadow: var(--shadow-soft);
        }
        .event-icon {
            width: 56px; height: 56px; border-radius: 50%; background: var(--green-light); color: var(--green-grass);
            display: inline-flex; align-items: center; justify-content: center; font-size: 1.45rem; margin-bottom: 14px;
        }

        .gallery-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; }
        .gallery-item { border-radius: 18px; overflow: hidden; border: 2px solid #fff; box-shadow: var(--shadow-soft); cursor: pointer; }
        .gallery-item img { width: 100%; height: 220px; object-fit: cover; transition: transform 0.4s ease; display: block; }
        .gallery-item:hover img { transform: scale(1.06); }

        .gift-section {
            background: linear-gradient(135deg, #eef6ec 0%, #ffffff 50%, #f4f8f2 100%);
            border-radius: 34px; padding: 48px 24px; border: 1px solid rgba(115, 158, 109, 0.3); box-shadow: var(--shadow-soft);
        }
        .bank-cards-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 18px; margin-top: 24px; }
        .atm-card {
            background: linear-gradient(135deg, #ffffff 0%, #f3f8f1 100%);
            border: 1.5px solid var(--gold-soft); border-radius: 22px; padding: 24px 22px;
            box-shadow: 0 10px 24px rgba(37, 66, 34, 0.07);
        }
        .atm-chip { width: 40px; height: 28px; border-radius: 6px; background: linear-gradient(135deg, #e5cf9b, #c5a467); margin-bottom: 14px; }
        .rek-number { font-size: 1.3rem; font-weight: 700; letter-spacing: 1.5px; color: var(--green-dark); margin: 6px 0 4px; font-family: monospace; }
        .btn-copy {
            margin-top: 12px; display: inline-flex; align-items: center; gap: 8px;
            background: #fff; color: var(--green-grass); border: 1.5px solid var(--green-grass);
            padding: 8px 16px; border-radius: 50px; font-size: 0.84rem; font-weight: 600; cursor: pointer; transition: all 0.25s ease;
        }
        .btn-copy:hover, .btn-copy.copied { background: var(--green-grass); color: #fff; }

        .wishes-wrapper {
            background: var(--white-pure); border-radius: 30px; padding: 34px 24px;
            border: 1px solid rgba(115, 158, 109, 0.28); box-shadow: var(--shadow-soft);
        }
        .form-group { margin-bottom: 14px; }
        .form-control {
            width: 100%; padding: 12px 15px; border-radius: 14px; border: 1.5px solid #dce7d9;
            background: var(--white-soft); font-family: inherit; font-size: 0.94rem; color: var(--text-dark);
        }
        .form-control:focus { outline: none; border-color: var(--green-grass); background: #fff; }
        .wishes-list { margin-top: 26px; max-height: 380px; overflow-y: auto; display: flex; flex-direction: column; gap: 12px; }
        .wish-item { background: var(--white-soft); border-left: 4px solid var(--green-sage); border-radius: 14px; padding: 15px 17px; }
        .badge-hadir { font-size: 0.72rem; padding: 3px 10px; border-radius: 20px; background: var(--green-light); color: var(--green-dark); font-weight: 600; }

        .reveal { opacity: 0; transform: translateY(28px); transition: all 0.8s cubic-bezier(0.22, 1, 0.36, 1); }
        .reveal.active { opacity: 1; transform: translateY(0); }
        .floating-nav { position: fixed; bottom: 20px; right: 20px; z-index: 90; display: flex; flex-direction: column; gap: 10px; }
        .fab-btn {
            width: 46px; height: 46px; border-radius: 50%; background: var(--green-grass); color: #fff;
            border: 1.5px solid var(--gold-soft); box-shadow: 0 8px 20px rgba(37, 66, 34, 0.25);
            display: flex; align-items: center; justify-content: center; font-size: 1.15rem; cursor: pointer; text-decoration: none;
        }
        @media (max-width: 680px) {
            .couple-grid { grid-template-columns: 1fr; }
            .couple-names-hero { font-size: 2.9rem; }
            .section-title { font-size: 2rem; }
        }
    </style>
</head>
<body>

    <canvas id="petals-canvas"></canvas>

    <audio id="bg-music" loop>
        <source src="musik.mp3" type="audio/mpeg">
    </audio>

    <svg style="display:none;" xmlns="http://www.w3.org/2000/svg">
        <symbol id="white-rose-bouquet" viewBox="0 0 220 220">
            <path d="M40 165 C15 130, 35 80, 85 95 C65 125, 65 150, 40 165 Z" fill="#4a7c44"/>
            <path d="M175 155 C200 120, 180 70, 130 90 C150 120, 150 145, 175 155 Z" fill="#5e9157"/>
            <path d="M105 30 C80 5, 135 5, 115 45 Z" fill="#739e6d"/>
            <path d="M30 110 C5 95, 15 65, 55 82 Z" fill="#739e6d"/>
            <path d="M185 105 C210 90, 200 60, 160 78 Z" fill="#4a7c44"/>
            <path d="M60 180 Q35 120 20 75" stroke="#4a7c44" stroke-width="3" fill="none" stroke-linecap="round"/>
            <path d="M160 180 Q185 120 198 72" stroke="#5e9157" stroke-width="3" fill="none" stroke-linecap="round"/>
            <circle cx="110" cy="110" r="46" fill="#f2f6f0" stroke="#dce6d8" stroke-width="1.5"/>
            <path d="M72 105 C72 72, 148 72, 148 105 C148 142, 72 142, 72 105 Z" fill="#ffffff" stroke="#e2e8df" stroke-width="1.5"/>
            <path d="M84 108 C84 84, 136 84, 136 108 C136 132, 84 132, 84 108 Z" fill="#fafcf8" stroke="#d5dfd1" stroke-width="1.5"/>
            <path d="M95 110 C95 95, 125 95, 125 110 C125 123, 95 123, 95 110 Z" fill="#ffffff" stroke="#c5a467" stroke-width="1.2"/>
            <circle cx="110" cy="110" r="7" fill="#f3ebd9"/>
            <circle cx="65" cy="138" r="24" fill="#ffffff" stroke="#dce6d8" stroke-width="1.5"/>
            <circle cx="155" cy="136" r="22" fill="#ffffff" stroke="#dce6d8" stroke-width="1.5"/>
        </symbol>
    </svg>

    <!-- COVER OVERLAY -->
    <div id="cover-overlay">
        <div class="cover-card">
            <svg class="rose-badge"><use href="#white-rose-bouquet"/></svg>
            <span class="section-subtitle">The Wedding Celebration of</span>
            <h1 class="script" style="font-size: 3.3rem; color: var(--green-dark); margin: 4px 0;">
                <?= htmlspecialchars($config['wanita_panggilan'] . ' & ' . $config['pria_panggilan']) ?>
            </h1>
            <p style="font-size: 0.9rem; color: var(--text-muted);"><?= htmlspecialchars($config['tanggal_teks']) ?></p>

            <div class="guest-box">
                <span style="font-size: 0.78rem; color: var(--text-muted); display: block;">Kepada Yth. Bapak/Ibu/Saudara/i:</span>
                <strong style="font-size: 1.15rem; color: var(--green-dark); display: block; margin-top: 4px;"><?= $nama_tamu ?></strong>
            </div>

            <button class="btn-glam" id="btn-open-invitation">
                <i class="bi bi-envelope-open-heart"></i> Buka Undangan
            </button>
        </div>
    </div>

    <!-- HERO -->
    <header class="hero">
        <svg class="corner-floral corner-tl"><use href="#white-rose-bouquet"/></svg>
        <svg class="corner-floral corner-tr"><use href="#white-rose-bouquet"/></svg>
        <svg class="corner-floral corner-bl"><use href="#white-rose-bouquet"/></svg>
        <svg class="corner-floral corner-br"><use href="#white-rose-bouquet"/></svg>

        <div class="hero-frame reveal">
            <svg style="width: 80px; height: 80px; margin-bottom: 6px;"><use href="#white-rose-bouquet"/></svg>
            <span class="section-subtitle">We Are Getting Married</span>
            <h1 class="script couple-names-hero">
                <?= htmlspecialchars($config['wanita_panggilan']) ?> <span style="color: var(--gold-glam);">&amp;</span> <?= htmlspecialchars($config['pria_panggilan']) ?>
            </h1>
            <p style="font-size: 0.98rem; color: var(--text-muted); max-width: 450px; margin: 0 auto 14px;">
                “Dan di antara tanda-tanda kekuasaan-Nya ialah Dia menciptakan untukmu pasangan hidup dari jenismu sendiri, supaya kamu cenderung dan merasa tenteram kepadanya.”
            </p>
            <div style="display: inline-block; padding: 8px 22px; border-radius: 50px; background: var(--green-light); color: var(--green-dark); font-weight: 600; font-size: 0.92rem;">
                <i class="bi bi-calendar-heart"></i> <?= htmlspecialchars($config['tanggal_teks']) ?>
            </div>

            <div class="countdown-grid">
                <div class="count-box"><span class="count-num" id="cd-days">00</span><span class="count-label">Hari</span></div>
                <div class="count-box"><span class="count-num" id="cd-hours">00</span><span class="count-label">Jam</span></div>
                <div class="count-box"><span class="count-num" id="cd-minutes">00</span><span class="count-label">Menit</span></div>
                <div class="count-box"><span class="count-num" id="cd-seconds">00</span><span class="count-label">Detik</span></div>
            </div>
        </div>
    </header>

    <!-- MEMPELAI -->
    <section id="mempelai">
        <div class="container">
            <div class="section-header reveal">
                <span class="section-subtitle">Assalamu’alaikum Warahmatullahi Wabarakatuh</span>
                <h2 class="section-title">Mempelai Berbahagia</h2>
                <div class="divider-floral"><span></span><i class="bi bi-flower1"></i><span></span></div>
            </div>

            <div class="couple-grid reveal">
                <div class="person-card">
                    <div class="avatar-ring"><div class="avatar-inner"><?= substr($config['wanita_panggilan'], 0, 1) ?></div></div>
                    <h3 style="font-size: 1.7rem; color: var(--green-dark); margin-bottom: 6px;"><?= htmlspecialchars($config['wanita_lengkap']) ?></h3>
                    <p style="font-size: 0.88rem; color: var(--text-muted); margin-bottom: 8px;"><?= htmlspecialchars($config['wanita_ortu']) ?></p>
                    <span style="font-size: 0.82rem; color: var(--green-grass); font-weight: 600;"><i class="bi bi-instagram"></i> <?= htmlspecialchars($config['wanita_ig']) ?></span>
                </div>
                <div class="script" style="font-size: 3.5rem; color: var(--gold-glam); text-align: center;">&amp;</div>
                <div class="person-card">
                    <div class="avatar-ring"><div class="avatar-inner"><?= substr($config['pria_panggilan'], 0, 1) ?></div></div>
                    <h3 style="font-size: 1.7rem; color: var(--green-dark); margin-bottom: 6px;"><?= htmlspecialchars($config['pria_lengkap']) ?></h3>
                    <p style="font-size: 0.88rem; color: var(--text-muted); margin-bottom: 8px;"><?= htmlspecialchars($config['pria_ortu']) ?></p>
                    <span style="font-size: 0.82rem; color: var(--green-grass); font-weight: 600;"><i class="bi bi-instagram"></i> <?= htmlspecialchars($config['pria_ig']) ?></span>
                </div>
            </div>
        </div>
    </section>

    <!-- LOVE STORY -->
    <section id="story">
        <div class="container">
            <div class="section-header reveal">
                <span class="section-subtitle">Our Journey</span>
                <h2 class="section-title">Kisah Cinta Kami</h2>
                <div class="divider-floral"><span></span><i class="bi bi-heart-fill"></i><span></span></div>
            </div>
            <div class="story-timeline reveal">
                <div class="story-card">
                    <span class="story-badge"><?= htmlspecialchars($config['story1_tahun']) ?></span>
                    <h3 style="font-size: 1.45rem; color: var(--green-dark); margin-bottom: 4px;"><?= htmlspecialchars($config['story1_judul']) ?></h3>
                    <p style="font-size: 0.9rem; color: var(--text-muted); line-height: 1.55;"><?= htmlspecialchars($config['story1_isi']) ?></p>
                </div>
                <div class="story-card">
                    <span class="story-badge"><?= htmlspecialchars($config['story2_tahun']) ?></span>
                    <h3 style="font-size: 1.45rem; color: var(--green-dark); margin-bottom: 4px;"><?= htmlspecialchars($config['story2_judul']) ?></h3>
                    <p style="font-size: 0.9rem; color: var(--text-muted); line-height: 1.55;"><?= htmlspecialchars($config['story2_isi']) ?></p>
                </div>
                <div class="story-card">
                    <span class="story-badge"><?= htmlspecialchars($config['story3_tahun']) ?></span>
                    <h3 style="font-size: 1.45rem; color: var(--green-dark); margin-bottom: 4px;"><?= htmlspecialchars($config['story3_judul']) ?></h3>
                    <p style="font-size: 0.9rem; color: var(--text-muted); line-height: 1.55;"><?= htmlspecialchars($config['story3_isi']) ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- ACARA -->
    <section id="acara" style="background: linear-gradient(180deg, transparent, rgba(229, 239, 227, 0.45), transparent);">
        <div class="container">
            <div class="section-header reveal">
                <span class="section-subtitle">Save The Date</span>
                <h2 class="section-title">Rangkaian Acara</h2>
                <div class="divider-floral"><span></span><i class="bi bi-flower2"></i><span></span></div>
            </div>

            <div class="event-grid reveal">
                <div class="event-card">
                    <div class="event-icon"><i class="bi bi-gem"></i></div>
                    <h3 style="font-size: 1.75rem; color: var(--green-dark); margin-bottom: 8px;">Akad Nikah</h3>
                    <p style="font-weight: 600; color: var(--green-grass); margin-bottom: 4px;"><?= htmlspecialchars($config['tanggal_teks']) ?></p>
                    <p style="font-size: 0.9rem; color: var(--text-muted); margin-bottom: 14px;"><i class="bi bi-clock"></i> <?= htmlspecialchars($config['jam_akad']) ?></p>
                    <hr style="border: 0; border-top: 1px dashed #cfe0cb; margin: 12px 0;">
                    <strong style="display: block; font-size: 0.94rem;"><?= htmlspecialchars($config['lokasi_nama']) ?></strong>
                    <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 4px;"><?= htmlspecialchars($config['lokasi_alamat']) ?></p>
                </div>

                <div class="event-card">
                    <div class="event-icon"><i class="bi bi-hearts"></i></div>
                    <h3 style="font-size: 1.75rem; color: var(--green-dark); margin-bottom: 8px;">Resepsi &amp; Ramah Tamah</h3>
                    <p style="font-weight: 600; color: var(--green-grass); margin-bottom: 4px;"><?= htmlspecialchars($config['tanggal_teks']) ?></p>
                    <p style="font-size: 0.9rem; color: var(--text-muted); margin-bottom: 14px;"><i class="bi bi-clock"></i> <?= htmlspecialchars($config['jam_resepsi']) ?></p>
                    <hr style="border: 0; border-top: 1px dashed #cfe0cb; margin: 12px 0;">
                    <strong style="display: block; font-size: 0.94rem;"><?= htmlspecialchars($config['lokasi_nama']) ?></strong>
                    <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 4px;"><?= htmlspecialchars($config['lokasi_alamat']) ?></p>
                </div>
            </div>

            <div style="display: flex; justify-content: center; gap: 12px; flex-wrap: wrap; margin-top: 28px;" class="reveal">
                <a href="<?= htmlspecialchars($config['google_maps_url']) ?>" target="_blank" class="btn-glam">
                    <i class="bi bi-geo-alt-fill"></i> Buka Google Maps
                </a>
                <a href="<?= $gcal_url ?>" target="_blank" class="btn-outline-glam">
                    <i class="bi bi-calendar-plus"></i> Simpan ke Kalender
                </a>
            </div>
        </div>
    </section>

    <!-- GALERI -->
    <?php if (!empty($config['galeri'])): ?>
    <section id="galeri">
        <div class="container">
            <div class="section-header reveal">
                <span class="section-subtitle">Our Moments</span>
                <h2 class="section-title">Galeri Bahagia</h2>
                <div class="divider-floral"><span></span><i class="bi bi-camera"></i><span></span></div>
            </div>
            <div class="gallery-grid reveal">
                <?php foreach ($config['galeri'] as $foto): ?>
                <div class="gallery-item" onclick="window.open('<?= htmlspecialchars($foto) ?>', '_blank')">
                    <img src="<?= htmlspecialchars($foto) ?>" alt="Foto Mempelai">
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- AMPLOP DIGITAL -->
    <section id="amplop">
        <div class="container">
            <div class="gift-section reveal">
                <div class="section-header" style="margin-bottom: 16px;">
                    <span class="section-subtitle">Wedding Gift</span>
                    <h2 class="section-title">Amplop Digital</h2>
                    <div class="divider-floral"><span></span><i class="bi bi-gift"></i><span></span></div>
                    <p style="max-width: 520px; margin: 12px auto 0; color: var(--text-muted); font-size: 0.92rem;">
                        Doa restu Bapak/Ibu/Saudara/i merupakan karunia yang sangat berarti bagi kami. Namun jika memberi adalah ungkapan tanda kasih, kami menyediakan kotak amplop digital berikut:
                    </p>
                </div>

                <div class="bank-cards-grid">
                    <div class="atm-card">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div class="atm-chip"></div>
                            <span style="font-weight: 700; color: #003d79; font-size: 0.95rem;"><?= htmlspecialchars($config['bank1_nama']) ?></span>
                        </div>
                        <span style="font-size: 0.78rem; color: var(--text-muted);">Nomor Rekening:</span>
                        <div class="rek-number"><?= htmlspecialchars($config['bank1_rek']) ?></div>
                        <div style="font-size: 0.9rem; font-weight: 500;">a.n. <?= htmlspecialchars($config['bank1_an']) ?></div>
                        <button type="button" class="btn-copy" onclick="copyRekening('<?= htmlspecialchars($config['bank1_rek']) ?>', this)">
                            <i class="bi bi-copy"></i> Salin Nomor
                        </button>
                    </div>

                    <div class="atm-card">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div class="atm-chip"></div>
                            <span style="font-weight: 700; color: #2d5a27; font-size: 0.95rem;"><?= htmlspecialchars($config['bank2_nama']) ?></span>
                        </div>
                        <span style="font-size: 0.78rem; color: var(--text-muted);">Nomor Rekening / E-Wallet:</span>
                        <div class="rek-number"><?= htmlspecialchars($config['bank2_rek']) ?></div>
                        <div style="font-size: 0.9rem; font-weight: 500;">a.n. <?= htmlspecialchars($config['bank2_an']) ?></div>
                        <button type="button" class="btn-copy" onclick="copyRekening('<?= htmlspecialchars($config['bank2_rek']) ?>', this)">
                            <i class="bi bi-copy"></i> Salin Nomor
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- KOTAK UCAPAN -->
    <section id="ucapan">
        <div class="container">
            <div class="section-header reveal">
                <span class="section-subtitle">RSVP &amp; Wishes</span>
                <h2 class="section-title">Kotak Ucapan &amp; Doa</h2>
                <div class="divider-floral"><span></span><i class="bi bi-chat-heart"></i><span></span></div>
            </div>

            <div class="wishes-wrapper reveal">
                <div style="text-align:center; margin-bottom:24px; padding:16px; background:var(--cream-glam); border-radius:18px; border:1px dashed var(--green-sage);">
                    <img src="<?= $qr_tamu_url ?>" alt="QR Tamu" style="width:110px; height:110px; border-radius:10px; background:#fff; padding:6px; border:1px solid var(--gold-soft);">
                    <div style="font-size:0.82rem; font-weight:600; color:var(--green-dark); margin-top:6px;">QR Check-In: <?= $nama_tamu ?></div>
                    <span style="font-size:0.74rem; color:var(--text-muted);">Tunjukkan QR ini di meja penerima tamu saat hadir</span>
                </div>

                <form id="form-ucapan">
                    <div class="form-group">
                        <input type="text" name="nama" class="form-control" placeholder="Nama Lengkap Anda" value="<?= $nama_tamu !== 'Bapak/Ibu/Saudara/i' ? $nama_tamu : '' ?>" required>
                    </div>
                    <div style="display:grid; grid-template-columns: 2fr 1fr; gap:10px;" class="form-group">
                        <select name="kehadiran" class="form-control">
                            <option value="Hadir">InsyaAllah Hadir</option>
                            <option value="Masih Ragu">Masih Menyesuaikan</option>
                            <option value="Berhalangan">Maaf, Belum Bisa Hadir</option>
                        </select>
                        <select name="jumlah" class="form-control">
                            <option value="1">1 Orang</option>
                            <option value="2" selected>2 Orang</option>
                            <option value="3">3 Orang</option>
                            <option value="4">4 Orang</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <textarea name="pesan" rows="3" class="form-control" placeholder="Tuliskan doa dan ucapan manis untuk kedua mempelai..." required></textarea>
                    </div>
                    <button type="submit" class="btn-glam" style="width: 100%; justify-content: center;">
                        <i class="bi bi-send-heart"></i> Kirim Ucapan &amp; Konfirmasi
                    </button>
                </form>

                <div class="wishes-list" id="wishes-list">
                    <?php foreach ($daftar_ucapan as $item): ?>
                    <div class="wish-item">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; flex-wrap: wrap; gap: 6px;">
                            <strong style="color: var(--green-dark); font-size: 0.95rem;"><?= $item['nama'] ?></strong>
                            <span class="badge-hadir"><?= $item['kehadiran'] ?> (<?= $item['jumlah'] ?? 1 ?> org)</span>
                        </div>
                        <p style="font-size: 0.89rem; line-height: 1.5; margin-bottom: 6px;"><?= nl2br($item['pesan']) ?></p>
                        <small style="color: var(--text-muted); font-size: 0.74rem;"><i class="bi bi-clock"></i> <?= $item['waktu'] ?></small>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <footer style="text-align: center; padding: 40px 20px 64px; color: var(--text-muted); font-size: 0.86rem;">
        <svg style="width: 60px; height: 60px; margin-bottom: 8px;"><use href="#white-rose-bouquet"/></svg>
        <p>Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir dan memberikan doa restu.</p>
        <h3 class="script" style="font-size: 2.3rem; color: var(--green-dark); margin: 10px 0 4px;">
            <?= htmlspecialchars($config['wanita_panggilan'] . ' & ' . $config['pria_panggilan']) ?>
        </h3>
        <div style="margin-top: 14px;">
            <a href="admin.php" style="color: var(--text-muted); text-decoration: none; font-size: 0.76rem; opacity: 0.75;"><i class="bi bi-lock"></i> Halaman Admin</a>
        </div>
    </footer>

    <div class="floating-nav">
        <button type="button" class="fab-btn" id="btn-music" title="Putar / Jeda Musik"><i class="bi bi-music-note-beamed"></i></button>
        <a href="#amplop" class="fab-btn" title="Amplop Digital"><i class="bi bi-gift"></i></a>
        <a href="#ucapan" class="fab-btn" title="Kotak Ucapan"><i class="bi bi-chat-heart"></i></a>
    </div>

    <script>
        const coverOverlay = document.getElementById('cover-overlay');
        const bgMusic = document.getElementById('bg-music');
        const btnMusic = document.getElementById('btn-music');
        let isPlaying = false;

        document.getElementById('btn-open-invitation').addEventListener('click', () => {
            coverOverlay.classList.add('opened');
            triggerScrollReveal();
            bgMusic.play().then(() => { isPlaying = true; }).catch(() => {});
        });

        btnMusic.addEventListener('click', () => {
            if (isPlaying) {
                bgMusic.pause();
                btnMusic.innerHTML = '<i class="bi bi-volume-mute"></i>';
            } else {
                bgMusic.play();
                btnMusic.innerHTML = '<i class="bi bi-music-note-beamed"></i>';
            }
            isPlaying = !isPlaying;
        });

        const targetDate = new Date("<?= $config['tanggal_acara'] ?>").getTime();
        setInterval(() => {
            const diff = targetDate - new Date().getTime();
            if (diff <= 0) return;
            document.getElementById('cd-days').innerText = String(Math.floor(diff / (1000 * 60 * 60 * 24))).padStart(2, '0');
            document.getElementById('cd-hours').innerText = String(Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60))).padStart(2, '0');
            document.getElementById('cd-minutes').innerText = String(Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60))).padStart(2, '0');
            document.getElementById('cd-seconds').innerText = String(Math.floor((diff % (1000 * 60)) / 1000)).padStart(2, '0');
        }, 1000);

        function copyRekening(nomor, btn) {
            navigator.clipboard.writeText(nomor).then(() => {
                const orig = btn.innerHTML;
                btn.classList.add('copied');
                btn.innerHTML = '<i class="bi bi-check2-circle"></i> Tersalin!';
                setTimeout(() => { btn.classList.remove('copied'); btn.innerHTML = orig; }, 2200);
            });
        }

        document.getElementById('form-ucapan').addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            fd.append('action', 'kirim_ucapan');
            const res = await fetch('index.php', { method: 'POST', body: fd });
            const json = await res.json();
            if (json.status === 'success') {
                const d = json.data;
                const div = document.createElement('div');
                div.className = 'wish-item';
                div.innerHTML = `
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px; flex-wrap:wrap; gap:6px;">
                        <strong style="color:var(--green-dark); font-size:0.95rem;">${d.nama}</strong>
                        <span class="badge-hadir">${d.kehadiran} (${d.jumlah} org)</span>
                    </div>
                    <p style="font-size:0.89rem; line-height:1.5; margin-bottom:6px;">${d.pesan.replace(/\n/g, '<br>')}</p>
                    <small style="color:var(--text-muted); font-size:0.74rem;"><i class="bi bi-clock"></i> ${d.waktu}</small>
                `;
                document.getElementById('wishes-list').prepend(div);
                e.target.reset();
            }
        });

        function triggerScrollReveal() {
            document.querySelectorAll('.reveal').forEach(el => {
                if (el.getBoundingClientRect().top < window.innerHeight - 50) el.classList.add('active');
            });
        }
        window.addEventListener('scroll', triggerScrollReveal);
        window.addEventListener('load', triggerScrollReveal);

        const canvas = document.getElementById('petals-canvas');
        const ctx = canvas.getContext('2d');
        function resize() { canvas.width = window.innerWidth; canvas.height = window.innerHeight; }
        window.addEventListener('resize', resize); resize();

        const colors = ['rgba(255,255,255,0.88)', 'rgba(242,248,240,0.82)', 'rgba(115,158,109,0.35)', 'rgba(197,164,103,0.25)'];
        const petals = Array.from({ length: 28 }, () => ({
            x: Math.random() * canvas.width, y: Math.random() * canvas.height,
            r: Math.random() * 6 + 3, speedY: Math.random() * 0.85 + 0.3, speedX: Math.random() * 0.5 - 0.25,
            angle: Math.random() * Math.PI * 2, spin: Math.random() * 0.02 - 0.01,
            color: colors[Math.floor(Math.random() * colors.length)]
        }));

        (function loop() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            petals.forEach(p => {
                ctx.save(); ctx.translate(p.x, p.y); ctx.rotate(p.angle);
                ctx.fillStyle = p.color; ctx.beginPath(); ctx.ellipse(0, 0, p.r, p.r * 0.55, 0, 0, Math.PI * 2); ctx.fill();
                ctx.restore();
                p.y += p.speedY; p.x += p.speedX + Math.sin(p.angle) * 0.25; p.angle += p.spin;
                if (p.y > canvas.height + 10) { p.y = -10; p.x = Math.random() * canvas.width; }
            });
            requestAnimationFrame(loop);
        })();
    </script>
</body>
</html>