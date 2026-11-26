@php
    $isJatidiri = ($penawaran->tipe_surat ?? 'hexa') === 'jatidiri';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Penawaran {{ $penawaran->nomor_surat }}</title>
    @include('admin.penawaran.templates._pdf_base_styles')
</head>
<body>
    <img src="{{ public_path($isJatidiri ? 'penawaran/header-jatidiri.png' : 'penawaran/header-hexa.png') }}" class="pdf-header-fixed" alt="Header">
    <img src="{{ public_path($isJatidiri ? 'penawaran/footer-jatidiri.png' : 'penawaran/footer-hexa.png') }}" class="pdf-footer-fixed" alt="Footer">

    @include($isJatidiri ? 'admin.penawaran.templates.jatidiri' : 'admin.penawaran.templates.hexa', ['penawaran' => $penawaran, 'isWebPreview' => false])
</body>
</html>
