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
        width: 595px;
        font-family: 'Sora', sans-serif;
        color: #111827;
        font-size: 12px;
        line-height: 1.45;
    }

    .pdf-bg {
        position: fixed;
        top: 0;
        left: 0;
        width: 595px;
        height: 842px;
        z-index: -1;
    }

    .pdf-page-content {
        padding: 28px 31px 52px 31px;
        position: relative;
    }
</style>
