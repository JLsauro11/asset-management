<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $asset->asset_code }} | RS8 Property Tag</title>
    <link rel="stylesheet" href="{{ asset('assets/css/qr-print.css') }}?v=11">
</head>

<body>

@php
    $code = str_replace('RS8-', '', $asset->asset_code);
@endphp

<div class="qr-page">

    <div class="asset-sticker preview-sticker">
        <div class="sticker-header">
            <div class="logo-box">
                <img src="{{ asset('assets/images/rs8-logo.png') }}">
            </div>

            <div class="property-ribbon">PROPERTY TAG</div>
        </div>

        <div class="sticker-body">
            <div class="qr-wrapper">
                <div class="corner tl"></div>
                <div class="corner tr"></div>
                <div class="corner bl"></div>
                <div class="corner br"></div>
                {!! $qrCode !!}
            </div>

            <div class="asset-code">
                <span class="rs8">RS8</span>-{{ $code }}
            </div>

            <div class="asset-label">ASSET CODE</div>

            <div class="info-list">
                <div class="info-item">
                    <div class="icon">🏷</div>
                    <div class="info">
                        <small>CATEGORY</small>
                        <strong>{{ $asset->category->category_name ?? 'N/A' }}</strong>
                    </div>
                </div>

                <div class="info-item">
                    <div class="icon">🖥</div>
                    <div class="info">
                        <small>BRAND / MODEL</small>
                        <strong>{{ $asset->brand ?? 'N/A' }} {{ $asset->model ?? '' }}</strong>
                    </div>
                </div>

                <div class="info-item">
                    <div class="icon">🏢</div>
                    <div class="info">
                        <small>BRANCH</small>
                        <strong>{{ $asset->branch->branch_name ?? 'N/A' }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="sticker-footer">
            TRACK • MANAGE • PROTECT
        </div>
    </div>

    <div id="downloadSticker">

        <img src="{{ asset('assets/images/rs8-logo.png') }}" class="download-logo" alt="RS8 Logo">

        <div class="qr-frame">
            <div class="corner tl"></div>
            <div class="corner tr"></div>
            <div class="corner bl"></div>
            <div class="corner br"></div>

            {!! $qrCode !!}
        </div>

        <div class="asset-code">
            <span class="rs8">RS8</span>-{{ str_replace('RS8-','',$asset->asset_code) }}
        </div>

        <div class="asset-label">
            ASSET CODE
        </div>

    </div>

    <div class="print-area">
        <button id="downloadBtn">📥 Save as PNG</button>
        <p>Download high quality QR Sticker</p>
    </div>

</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

<script>
    document.getElementById('downloadBtn').addEventListener('click', function () {
        const sticker = document.getElementById('downloadSticker');

        html2canvas(sticker, {
            scale: 5,
            backgroundColor: "#ffffff",
            useCORS: true
        }).then(function (canvas) {
            const link = document.createElement("a");
            link.download = "{{ $asset->asset_code }}.png";
            link.href = canvas.toDataURL("image/png");
            link.click();
        });
    });
</script>

</body>
</html>