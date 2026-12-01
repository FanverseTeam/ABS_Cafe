<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Diagnostik Foto Menu</title>
<style>body{font-family:system-ui,sans-serif;background:#F2F5E2;color:#290024;margin:0;padding:20px}
table{border-collapse:collapse;width:100%;max-width:900px;background:#fff;margin-bottom:24px}
td,th{border:1px solid #E3DEA4;padding:8px 10px;text-align:left;font-size:14px;word-break:break-all}
th{background:#E3DEA4}pre{background:#290024;color:#F2F5E2;padding:12px;overflow:auto;max-width:900px;font-size:12px}</style></head>
<body>
<h2>Diagnostik Upload Foto Menu</h2>
<p>Kirim tangkapan layar halaman ini jika foto masih belum tampil.</p>
<table>@foreach($rows as $k => $v)<tr><th>{{ $k }}</th><td>{{ $v }}</td></tr>@endforeach</table>
<h3>10 menu terakhir</h3>
<table><tr><th>ID</th><th>Nama</th><th>image di database</th><th>File ada?</th></tr>
@foreach($menus as $m)<tr><td>{{ $m['id'] }}</td><td>{{ $m['nama'] }}</td><td>{{ $m['image_di_db'] }}</td><td>{{ $m['file_ada'] }}</td></tr>@endforeach</table>
<h3>Error terakhir di log</h3>
<pre>{{ $logTail ?: '(tidak ada error terkait foto)' }}</pre>
<p><a href="{{ route('admin.catalog.index') }}">&larr; Kembali ke Katalog</a></p>
</body></html>
