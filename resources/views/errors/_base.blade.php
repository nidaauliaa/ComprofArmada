<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $code }} – {{ $title }} | New Armada</title>
    <style>
        body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f1f5f9;color:#0f172a;font:16px/1.6 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif}
        .box{max-width:520px;margin:24px;padding:34px 30px;background:#fff;border-radius:16px;box-shadow:0 18px 40px rgba(15,23,42,.12);text-align:center}
        .code{font-size:54px;font-weight:800;color:#ff5733;line-height:1}
        h1{margin:10px 0 8px;font-size:22px}
        p{margin:0 0 20px;color:#475569}
        a,button{display:inline-block;margin:4px;padding:10px 18px;border-radius:8px;border:1px solid #0a7bb8;background:#0a7bb8;color:#fff;font:600 14px system-ui,sans-serif;text-decoration:none;cursor:pointer}
        a.alt,button.alt{background:#fff;color:#0a7bb8}
    </style>
</head>
<body>
    <div class="box">
        <div class="code">{{ $code }}</div>
        <h1>{{ $title }}</h1>
        <p>{!! $message !!}</p>
        <button type="button" class="alt" onclick="history.length > 1 ? history.back() : location.assign('/')">Kembali</button>
        <a href="{{ url('/') }}">Ke beranda</a>
    </div>
</body>
</html>
