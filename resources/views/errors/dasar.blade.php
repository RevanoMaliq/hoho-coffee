{{-- Halaman galat berdiri sendiri: tidak membaca database dan tidak memuat berkas lain, supaya tetap tampil saat server bermasalah. --}}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>@yield('judul') | HOHO Coffee</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<style>
@font-face{font-family:Ruma;src:url({{ rescue(fn () => Vite::asset('resources/huruf/ruma.woff2'), '', false) }}) format('woff2');font-weight:400 750;font-stretch:100% 125%;font-display:swap}
*{box-sizing:border-box;margin:0}
body{display:grid;min-height:100dvh;place-items:center;padding:24px;background:#47593d;color:#fff;font:440 17px/1.55 Ruma,system-ui,sans-serif}
main{display:grid;justify-items:start;gap:14px;width:min(100%,560px)}
b{margin-bottom:clamp(40px,14vh,140px);font-size:21px;font-weight:740;font-stretch:125%}
b span{font-weight:560}
h1{font-size:clamp(36px,8vw,60px);font-weight:560;font-stretch:122%;line-height:1.04;letter-spacing:-.036em;text-wrap:balance}
p{font-size:19px;text-wrap:pretty}
a{display:inline-block;margin-top:14px;padding:16px 24px;border-radius:8px;background:#fff;color:#1e2519;font-weight:600;text-decoration:none}
a:focus-visible{outline:2px solid #fff;outline-offset:3px}
</style>
</head>
<body>
<main>
  <b>HOHO <span>COFFEE</span></b>
  <h1>@yield('judul')</h1>
  <p>@yield('isi')</p>
  @hasSection('aksi')@yield('aksi')@else<a href="{{ url(request()->is('kelola*') ? '/kelola' : '/') }}">{{ request()->is('kelola*') ? 'Kembali ke panel' : 'Ke halaman depan' }}</a>@endif
</main>
</body>
</html>
