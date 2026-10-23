<!DOCTYPE html>
<html>
<head>
    <title>Bulk QR Codes</title>
    <style>
.qr-code {
  display: inline-block;
  text-align: center;
  border: 1px solid #ccc;
  padding: 10px;
}

.qr-code img {
  width: 100px;
  height: 100px;
}

.qr-code p {
  margin: 0;
}
    </style>
</head>
<body>
    @foreach($qrCodes as $qrCode)
        <div class="qr-code">
            <img src="data:image/png;base64,{{ $qrCode['qr_code'] }}" alt="QR Code">
            <p>{{ $qrCode['sn'] ? $qrCode['sn'] : 'No Serial Number' }}</p>
        </div>
    @endforeach
</body>
</html>