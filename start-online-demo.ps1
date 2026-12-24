$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

if (Test-Path 'public\hot') {
    Remove-Item -Force 'public\hot'
}

if (-not (Test-Path 'public\build\manifest.json')) {
    Write-Host 'Membangun aset Vite terlebih dahulu...' -ForegroundColor Yellow
    npm.cmd run build
}

php artisan config:clear | Out-Null

$cloudflaredCmd = Get-Command cloudflared -ErrorAction SilentlyContinue
$cloudflaredPath = if ($cloudflaredCmd) {
    $cloudflaredCmd.Source
} else {
    @(
        "$env:LOCALAPPDATA\Microsoft\WinGet\Links\cloudflared.exe",
        'C:\Program Files (x86)\cloudflared\cloudflared.exe',
        'C:\Program Files\cloudflared\cloudflared.exe'
    ) | Where-Object { Test-Path $_ } | Select-Object -First 1
}

if (-not $cloudflaredPath) {
    Write-Host 'cloudflared belum ditemukan. Jalankan: winget install --id Cloudflare.cloudflared --exact' -ForegroundColor Red
    exit 1
}

Write-Host ''
Write-Host 'Menjalankan server Laravel lokal di http://127.0.0.1:8000 ...' -ForegroundColor Cyan
$serverProcess = Start-Process -FilePath 'php' -ArgumentList 'artisan', 'serve', '--host=127.0.0.1', '--port=8000' -WorkingDirectory $PSScriptRoot -PassThru -WindowStyle Hidden

Start-Sleep -Seconds 2

try {
    Write-Host 'Menghubungkan ke Cloudflare Quick Tunnel...' -ForegroundColor Cyan
    Write-Host 'Salin URL https://xxxx.trycloudflare.com yang muncul di bawah untuk dibagikan.' -ForegroundColor Green
    Write-Host 'Tekan Ctrl+C untuk menghentikan demo online.' -ForegroundColor Yellow
    Write-Host ''

    & $cloudflaredPath tunnel --url http://127.0.0.1:8000
}
finally {
    if ($serverProcess -and -not $serverProcess.HasExited) {
        Stop-Process -Id $serverProcess.Id -Force -ErrorAction SilentlyContinue
        Write-Host 'Server Laravel lokal telah dihentikan.' -ForegroundColor Gray
    }
}
