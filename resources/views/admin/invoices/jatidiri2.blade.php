<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $invoice->nomor_invoice }}</title>
    @include('admin.invoices.templates._pdf_base_styles')
</head>
<body>
    <img src="{{ public_path('invoice/bg-jd.png') }}" class="pdf-bg" alt="">
    <div class="pdf-page-content">
        @include('admin.invoices.templates.jatidiri-2', ['invoice' => $invoice, 'isWebPreview' => false])
    </div>
</body>
</html>
