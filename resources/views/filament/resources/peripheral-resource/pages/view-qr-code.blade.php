@php
use SimpleSoftwareIO\QrCode\Facades\QrCode;

$qrCode = null;
if ($record) {
    $logoPath = public_path('images/doe_logo.png');
    $url = route('public.peripheral.qr-code', ['token' => $record->token], true);
    $qrCode = QrCode::format('png')
                    ->size(250)
                    ->errorCorrection('H')
                    ->merge($logoPath, 0.2, true)
                    ->generate($url);
    $qrCode = base64_encode($qrCode);
}
@endphp

<div class="flex justify-center items-center h-full">
    @if($qrCode)
        <div class="qr-code">
            <img src="data:image/png;base64,{{ $qrCode }}" alt="QR Code">
        </div>
    @else
        <p>QR Code will be generated after saving.</p>
    @endif
</div>