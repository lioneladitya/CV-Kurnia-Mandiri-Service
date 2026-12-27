param(
    [ValidateSet('auto', 'cloudflare', 'ssh')]
    [string]$Mode = 'auto'
)

$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

if (Test-Path 'public\hot') {
    Remove-Item -Force 'public\hot'
}

if (-not (Test-Path 'public\build\manifest.json')) {
    Write-Host 'Membangun aset Vite terlebih dahulu...' -ForegroundColor Yellow
    npm.cmd run build
}

$phpCmd = Get-Command php -ErrorAction SilentlyContinue
if (-not $phpCmd) {
    Write-Host 'php belum ditemukan di PATH. Pastikan PHP/XAMPP sudah terpasang.' -ForegroundColor Red
    exit 1
}

& $phpCmd.Source artisan config:clear | Out-Null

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

$sshCmd = Get-Command ssh -ErrorAction SilentlyContinue
$sshPath = if ($sshCmd) { $sshCmd.Source } else { $null }

if ($Mode -eq 'cloudflare' -and -not $cloudflaredPath) {
    Write-Host 'cloudflared belum ditemukan. Jalankan: winget install --id Cloudflare.cloudflared --exact' -ForegroundColor Red
    exit 1
}

if ($Mode -eq 'ssh' -and -not $sshPath) {
    Write-Host 'ssh.exe belum ditemukan di Windows.' -ForegroundColor Red
    exit 1
}

if ($Mode -eq 'auto' -and -not $cloudflaredPath -and -not $sshPath) {
    Write-Host 'cloudflared maupun ssh.exe tidak ditemukan.' -ForegroundColor Red
    exit 1
}

Write-Host ''
Write-Host 'Menjalankan server Laravel lokal di http://127.0.0.1:8000 ...' -ForegroundColor Cyan
$serverProcess = Start-Process -FilePath $phpCmd.Source -ArgumentList 'artisan', 'serve', '--host=127.0.0.1', '--port=8000' -WorkingDirectory $PSScriptRoot -PassThru -WindowStyle Hidden

$ready = $false
for ($i = 0; $i -lt 20; $i++) {
    if ($serverProcess.HasExited) {
        break
    }
    try {
        $client = New-Object System.Net.Sockets.TcpClient
        $client.Connect('127.0.0.1', 8000)
        $client.Close()
        $ready = $true
        break
    }
    catch {
        Start-Sleep -Milliseconds 500
    }
}

if (-not $ready) {
    if ($serverProcess -and -not $serverProcess.HasExited) {
        Stop-Process -Id $serverProcess.Id -Force -ErrorAction SilentlyContinue
    }
    Write-Host 'Server Laravel gagal listening di http://127.0.0.1:8000 dalam 10 detik. Pastikan port 8000 tidak bentrok.' -ForegroundColor Red
    exit 1
}

Write-Host 'Server Laravel siap di http://127.0.0.1:8000' -ForegroundColor Green

$ErrorActionPreference = 'Continue'
$cfExit = $null

try {
    if (($Mode -eq 'auto' -or $Mode -eq 'cloudflare') -and $cloudflaredPath) {
        Write-Host ''
        Write-Host 'Menghubungkan ke Cloudflare Quick Tunnel (IPv4 / HTTP2)...' -ForegroundColor Cyan
        Write-Host 'Salin URL https://xxxx.trycloudflare.com yang muncul di bawah untuk dibagikan.' -ForegroundColor Green
        Write-Host 'Tekan Ctrl+C untuk menghentikan demo online.' -ForegroundColor Yellow
        Write-Host ''

        & $cloudflaredPath tunnel --edge-ip-version 4 --protocol http2 --url http://127.0.0.1:8000
        $cfExit = $LASTEXITCODE
    }

    $shouldFallbackToSsh = ($Mode -eq 'ssh') -or ($Mode -eq 'auto' -and (-not $cloudflaredPath -or $cfExit -ne 0))
    if ($shouldFallbackToSsh) {
        if (-not $sshPath) {
            Write-Host 'ssh.exe tidak ditemukan untuk fallback localhost.run.' -ForegroundColor Red
            exit 1
        }

        if ($Mode -eq 'auto' -and $cloudflaredPath -and $cfExit -ne 0) {
            Write-Host ''
            Write-Host 'Cloudflare Quick Tunnel gagal terhubung (biasanya diblokir ISP/IPv6).' -ForegroundColor Yellow
            Write-Host 'Otomatis beralih ke localhost.run (IPv4 SSH)...' -ForegroundColor Yellow
        }

        Write-Host ''
        Write-Host 'Menghubungkan ke localhost.run (IPv4 SSH)...' -ForegroundColor Cyan
        Write-Host 'Salin URL https://xxxx.lhr.life yang muncul di bawah untuk dibagikan.' -ForegroundColor Green
        Write-Host 'Tekan Ctrl+C untuk menghentikan demo online.' -ForegroundColor Yellow
        Write-Host ''

        & $sshPath -4 -o StrictHostKeyChecking=accept-new -o ServerAliveInterval=30 -R 80:127.0.0.1:8000 nokey@localhost.run
    }
}
finally {
    if ($serverProcess -and -not $serverProcess.HasExited) {
        Stop-Process -Id $serverProcess.Id -Force -ErrorAction SilentlyContinue
        Write-Host 'Server Laravel lokal telah dihentikan.' -ForegroundColor Gray
    }
}
