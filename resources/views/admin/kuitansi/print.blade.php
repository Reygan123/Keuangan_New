<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kwitansi {{ $kuitansi->nomor_kuitansi }}</title>
    @include('admin.kuitansi.templates._pdf_base_styles')
</head>
<body>
    <img src="{{ public_path('kuitansi/bg-jd.png') }}" class="pdf-bg" alt="">
    <div class="pdf-page-content">
        @include('admin.kuitansi.templates.jatidiri', ['kuitansi' => $kuitansi, 'terbilang' => $terbilang ?? null, 'isWebPreview' => false])
    </div>
</body>
</html>
