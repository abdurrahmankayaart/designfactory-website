<?php require_once __DIR__ . '/config.php'; http_response_code(404); ?>
<!DOCTYPE html><html lang="tr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sayfa Bulunamadı</title>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;1,400;1,500;1,600&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css?v=<?= ASSET_VER ?>">
</head><body>
<div style="min-height:100vh;display:grid;place-items:center;text-align:center;padding:2rem;background:var(--bg);position:relative;overflow:hidden">
  <div style="position:absolute;inset:0;background:radial-gradient(70% 80% at 50% 0%,rgba(201,169,106,.12),transparent 60%)"></div>
  <div style="position:relative">
    <div style="font-family:var(--display);font-style:italic;font-size:clamp(5rem,20vw,11rem);line-height:.9;color:var(--gold-dk)">404</div>
    <h1 style="font-family:var(--display);font-weight:400;font-size:clamp(1.6rem,4vw,2.4rem);margin:.6rem 0 1rem">Sayfa bulunamadı</h1>
    <p style="color:var(--muted);margin-bottom:2rem;font-family:var(--sans)">Aradığınız sayfa taşınmış ya da hiç var olmamış olabilir.</p>
    <a href="/" class="btn btn-fill">Ana Sayfaya Dön</a>
  </div>
</div>
</body></html>
