@php
    $isJatidiri = ($penawaran->tipe_surat ?? 'hexa') === 'jatidiri';
@endphp
<style>
    @font-face {
        font-family: 'Sora';
        src: url('{{ public_path('fonts/Sora-Regular.ttf') }}') format('truetype');
        font-weight: 400;
        font-style: normal;
    }
    @font-face {
        font-family: 'Sora';
        src: url('{{ public_path('fonts/Sora-Bold.ttf') }}') format('truetype');
        font-weight: 700;
        font-style: normal;
    }

    @page {
        size: a4 portrait;
        margin: 0;
    }

    * {
        box-sizing: border-box;
    }

    html, body {
        margin: 0;
        padding: 0;
        font-family: 'Sora', sans-serif;
        color: #1D1D1F;
        background-color: {{ $isJatidiri ? '#F4F6FD' : '#FFFFFF' }};
        font-size: 9px;
        line-height: 1.45;
    }

    .pdf-header-fixed {
        position: fixed;
        top: 0;
        left: 0;
        width: 595px;
        height: {{ $isJatidiri ? '84px' : '80px' }};
        z-index: {{ $isJatidiri ? '10' : '-1' }};
    }

    .pdf-footer-fixed {
        position: fixed;
        bottom: 0;
        left: 0;
        width: 595px;
        height: {{ $isJatidiri ? '64px' : '82px' }};
        z-index: {{ $isJatidiri ? '10' : '-1' }};
    }
</style>
