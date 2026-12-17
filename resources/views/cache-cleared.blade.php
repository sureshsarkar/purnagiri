<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Cache Clear</title>
    <style>
        *{box-sizing:border-box}body{margin:0;padding:20px;font-family:"Segoe UI","Noto Sans Devanagari",system-ui,sans-serif;background:#fff8ec;color:#2b1d12}
        .box{max-width:640px;margin:20px auto;background:#fff;border:1px solid #e7cf9b;border-radius:16px;padding:22px;box-shadow:0 2px 10px rgb(0 0 0/.06)}
        h1{margin:0 0 4px;font-size:22px;color:#7f1d1d}.sub{margin:0 0 16px;color:#57534e}
        .ok{border-left:5px solid #15803d}.warn{border-left:5px solid #c2410c}
        ul{list-style:none;margin:0;padding:0}li{display:flex;gap:10px;padding:9px 0;border-bottom:1px dashed #eadfc6;align-items:flex-start}
        li:last-child{border-bottom:0}.t{flex:1}.d{font-size:13px;color:#78716c}.good{color:#15803d;font-weight:700}.bad{color:#b91c1c;font-weight:700}
        a.btn{display:inline-block;margin-top:16px;padding:11px 22px;border-radius:999px;background:linear-gradient(90deg,#ea580c,#8a1c1c);color:#fff;text-decoration:none;font-weight:700}
    </style>
</head>
<body>
<div class="box {{ $failed ? 'warn' : 'ok' }}">
    <h1>{{ $failed ? 'कैश आंशिक रूप से साफ़ हुआ' : '✅ सारा कैश साफ़ हो गया' }}</h1>
    <p class="sub">जय माता दी 🙏 &nbsp;·&nbsp; {{ $failed ? $failed.' step(s) did not run — see below.' : 'Config, routes, views, app & permission caches were cleared. Reload your site.' }}</p>
    <ul>
        @foreach($steps as [$label, $ok, $detail])
            <li><span class="{{ $ok ? 'good' : 'bad' }}">{{ $ok ? '✔' : '✖' }}</span><span class="t">{{ $label }}@if($detail)<div class="d">{{ $detail }}</div>@endif</span></li>
        @endforeach
    </ul>
    <a class="btn" href="{{ url('/') }}">होम पेज खोलें</a>
</div>
</body>
</html>
