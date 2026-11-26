<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Faktur {{ $faktur->nomor_faktur }}</title>
    @include('admin.faktur.templates._pdf_base_styles')
</head>
<body>
    <img src="{{ public_path('faktur/bg-hexa.png') }}" class="pdf-bg" alt="">
    <div class="pdf-page-content">
        @include('admin.faktur.templates.hexa', ['faktur' => $faktur, 'isWebPreview' => false])
    </div>
</body>
</html>
