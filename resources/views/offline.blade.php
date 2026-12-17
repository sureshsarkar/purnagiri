<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#8a1c1c">
    <meta name="robots" content="noindex">
    <title>इंटरनेट नहीं है | {{ $site['site_name'] ?? 'Yatra' }}</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;min-height:100dvh;display:flex;align-items:center;justify-content:center;padding:24px;text-align:center;font-family:"Noto Sans Devanagari","Nirmala UI",system-ui,sans-serif;color:#fff8ec;background:radial-gradient(circle at 50% 30%,#b3261e,#7a1414 55%,#3d0808)}
        .card{max-width:420px}img{width:120px;height:120px;border-radius:50%;border:4px solid #f5c542;background:#fff}
        h1{margin:18px 0 6px;font-size:26px;color:#fcd34d}p{margin:6px 0;line-height:1.6;font-size:17px}
        button{margin-top:22px;border:0;border-radius:999px;padding:14px 32px;font-size:18px;font-weight:700;color:#4a0c0c;background:linear-gradient(90deg,#f5b82e,#e6a817);cursor:pointer}
    </style>
</head>
<body>
    <div class="card">
        <img src="{{ asset('pwa/icon-192.png') }}" alt="" width="120" height="120">
        <h1>जय माता दी 🙏</h1>
        <p>इस समय आपके फ़ोन में इंटरनेट नहीं है।</p>
        <p>कृपया नेटवर्क चालू करके दोबारा प्रयास करें।</p>
        <button type="button" onclick="location.reload()">दोबारा प्रयास करें</button>
    </div>
</body>
</html>
