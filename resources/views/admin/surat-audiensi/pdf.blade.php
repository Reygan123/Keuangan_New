<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Permohonan Audiensi - {{ $audiensi->nomor_surat }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 0;
        }
        @font-face {
            font-family: 'Sora';
            font-style: normal;
            font-weight: 400;
            src: url('{{ public_path('fonts/Sora-Regular.ttf') }}') format('truetype');
        }
        @font-face {
            font-family: 'Sora';
            font-style: normal;
            font-weight: 700;
            src: url('{{ public_path('fonts/Sora-Bold.ttf') }}') format('truetype');
        }
        * {
            box-sizing: border-box;
        }
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            background-color: #F0F7FD;
            color: #374151;
            font-family: 'Sora', Helvetica, Arial, sans-serif;
            font-size: 9.5pt;
        }
        .pdf-header-fixed {
            position: fixed;
            top: 0;
            left: 0;
            width: 595px;
            height: 84px;
            z-index: 10;
        }
        .pdf-footer-fixed {
            position: fixed;
            bottom: 0;
            left: 0;
            width: 595px;
            height: 64px;
            z-index: 10;
        }
    </style>
</head>
<body>
    <img src="{{ public_path('penawaran/header-jatidiri.png') }}" class="pdf-header-fixed" alt="Header Jatidiri">
    <img src="{{ public_path('penawaran/footer-jatidiri.png') }}" class="pdf-footer-fixed" alt="Footer Jatidiri">

    @include('admin.surat-audiensi.templates.jatidiri', [
        'audiensi' => $audiensi,
        'isWebPreview' => false,
    ])
</body>
</html>
