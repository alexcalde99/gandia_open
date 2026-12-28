<#
.SYNOPSIS
    Despliegue automatizado de gandia_open con el deployment guardado de PhpStorm ("DEV Torneo").
.DESCRIPTION
    El destino NO se escribe a mano: se lee en caliente de .idea/deployment.xml (mapping
    deploy = docroot) y .idea/webServers.xml (SFTP host/puerto/usuario) del server indicado.
    Fases: (1) destino, (2) identidad remota, (3) backup remoto de lo sobrescrito, (4) migraciones
    primero (scp migrations + migrate), (5) scp uno por fichero, (6) md5 local vs remoto,
    (7) cache:clear, (8) smoke HTTP publico.
    Runbook: .cline/rules/deployment.md
.EXAMPLE
    powershell -NoProfile -ExecutionPolicy Bypass -File scripts/deploy.ps1 -ProbeOnly
    powershell -NoProfile -ExecutionPolicy Bypass -File scripts/deploy.ps1 templates/admin
    powershell -NoProfile -ExecutionPolicy Bypass -File scripts/deploy.ps1 migrations src/Command -NoSmoke
#>
[CmdletBinding(PositionalBinding = $false)]
param(
    [string]$Server = 'DEV Torneo',
    [switch]$ProbeOnly,
    [switch]$DryRun,
    [switch]$NoBackup,
    [switch]$NoMigrate,
    [switch]$NoCache,
    [switch]$NoSmoke,
    [switch]$AllowAuthPrompt,
    [Parameter(ValueFromRemainingArguments = $true)][string[]]$Paths
)

$ErrorActionPreference = 'Stop'
$RepoRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path

# (1) Destino: deployment guardado en .idea (unica fuente de verdad)
$depFile = Join-Path $RepoRoot '.idea\deployment.xml'
$srvFile = Join-Path $RepoRoot '.idea\webServers.xml'
foreach ($x in @($depFile, $srvFile)) {
    if (-not (Test-Path -LiteralPath $x)) { throw "Falta $x : guarda el deployment en PhpStorm (Tools > Deployment)" }
}
$dep = [xml](Get-Content -LiteralPath $depFile -Raw -Encoding UTF8)
$srv = [xml](Get-Content -LiteralPath $srvFile -Raw -Encoding UTF8)

$names = @($dep.SelectNodes('//paths') | ForEach-Object { $_.GetAttribute('name') })
if ($names -notcontains $Server) { throw "Deployment '$Server' no existe en deployment.xml (disponibles: $($names -join ', '))" }
$map = $dep.SelectSingleNode("//paths[@name='$Server']//mapping")
if (-not $map) { throw "Deployment '$Server' sin nodo <mapping>" }
if ($map.GetAttribute('local') -ne '$PROJECT_DIR$') { throw "Mapping local inesperado: $($map.GetAttribute('local'))" }
$DocRoot = $map.GetAttribute('deploy').TrimEnd('/')

$ws = $srv.SelectSingleNode("//webServer[@name='$Server']/fileTransfer")
if (-not $ws) { throw "Web server '$Server' no existe en webServers.xml" }
if ($ws.GetAttribute('accessType') -ne 'SFTP') { throw "accessType no soportado: $($ws.GetAttribute('accessType')) (solo SFTP/scp)" }
$HostName = $ws.GetAttribute('host')
$Port = [int]$ws.GetAttribute('port')
$sshConfig = $ws.GetAttribute('sshConfig')
if ($sshConfig -notmatch '^([^@]+)@') { throw "sshConfig sin usuario: $sshConfig" }
$User = $Matches[1]
if ($ws.GetAttribute('keyPair') -ne 'true') { Write-Host '[WARN] keyPair!=true en webServers.xml: puede pedir contrasena por teclado' }

if ($DocRoot -notmatch '^/home/sailer99/web/torneotenis\.') { throw "Docroot inesperado (no es torneotenis): $DocRoot" }
$Domain = 'torneotenis.alexcalderon.es'
if ($DocRoot -match '/web/([^/]+)/') { $Domain = $Matches[1] }
Write-Host "[OK] DESTINO $Server -> ${User}@${HostName}:${Port} docroot=$DocRoot"

$opts = @('-o', 'ConnectTimeout=10')
if (-not $AllowAuthPrompt) { $opts += @('-o', 'BatchMode=yes') }
$sshOpts = @('-p', "$Port") + $opts
$scpOpts = @('-P', "$Port") + $opts

function Invoke-Remote([string]$Command) {
    $prev = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    $out = & ssh @sshOpts "$User@$HostName" $Command 2>&1
    $code = $LASTEXITCODE
    $ErrorActionPreference = $prev
    $lines = @()
    foreach ($l in @($out)) { $lines += "$l" }
    return @{ Output = $lines; Code = $code }
}

# (2) Identidad remota: marcador del proyecto + huellas md5 (basta con que UNA coincida:
#     la tarea en curso puede estar modificando otra)
$Marker = 'src/Tournament/GandiaOpenRoster.php'
$Fingerprints = @(
    'src/Tournament/ScoringRule.php',
    'src/Tournament/StandingsCalculator.php',
    'templates/base.html.twig',
    'templates/admin/_layout.html.twig'
)
$fpLocal = @{}
$fpRemote = @()
foreach ($fp in $Fingerprints) {
    $fpFull = Join-Path $RepoRoot $fp
    if (-not (Test-Path -LiteralPath $fpFull)) { Write-Host "[FAIL] Huella local inexistente: $fp"; exit 2 }
    $fpLocal[$fp] = (Get-FileHash -Algorithm MD5 -LiteralPath $fpFull).Hash.ToLower()
    $fpRemote += "$DocRoot/$fp"
}
$res = Invoke-Remote ("md5sum " + ($fpRemote -join ' ') + "; test -f $DocRoot/$Marker && echo MARKER_OK")
$markerOk = $false
$fpMatch = @()
foreach ($line in $res.Output) {
    if ($line.Trim() -eq 'MARKER_OK') { $markerOk = $true }
    $m = [regex]::Match($line, '^([0-9a-f]{32})\s+(.+)$')
    if ($m.Success) {
        $rMd5 = $m.Groups[1].Value
        $rPath = $m.Groups[2].Value.Trim()
        foreach ($fp in $Fingerprints) {
            if ($rPath -eq "$DocRoot/$fp" -and $rMd5 -eq $fpLocal[$fp]) { $fpMatch += $fp }
        }
    }
}
if (-not ($markerOk -and $fpMatch.Count -gt 0)) {
    Write-Host "[FAIL] IDENTITY_FAIL marker=$markerOk huellas_ok=$($fpMatch.Count)/$($Fingerprints.Count)"
    foreach ($fp in $Fingerprints) { Write-Host "       local  $fp = $($fpLocal[$fp])" }
    Write-Host "       El docroot $DocRoot no parece gandia_open. No se sube nada."
    exit 2
}
Write-Host "[OK] IDENTITY_OK docroot=$DocRoot (huella: $($fpMatch -join ', '))"
if ($ProbeOnly) { exit 0 }

if (-not $Paths -or $Paths.Count -eq 0) {
    Write-Host '[FAIL] Sin rutas. Uso: scripts/deploy.ps1 <ruta> [<ruta>...]   (-ProbeOnly para solo comprobar identidad)'
    exit 1
}

# Expansion de rutas -> lista de ficheros relativos al proyecto
$forbidden = @('vendor/', 'var/', 'node_modules/', '.idea/', '.cline/', '.phpunit.cache/', 'bin/', 'scripts/')
$files = New-Object System.Collections.Generic.List[string]
$seen = @{}
foreach ($p in $Paths) {
    $rel = $p.Replace('\', '/').Trim('/')
    if ($rel -eq '') { continue }
    $full = Join-Path $RepoRoot $rel
    if (-not (Test-Path -LiteralPath $full)) { Write-Host "[FAIL] No existe: $rel"; exit 1 }
    $relSlash = "$rel/"
    foreach ($bad in $forbidden) {
        if ($relSlash.StartsWith($bad) -or $relSlash.Contains("/$bad")) { Write-Host "[FAIL] Prohibido desplegar: $rel"; exit 1 }
    }
    $leaf = Split-Path $rel -Leaf
    if ($leaf -match '^(_probe|_tmp|\.env|\.clinerules|\.clineignore)') { Write-Host "[FAIL] Temporal o prohibido: $rel"; exit 1 }
    $item = Get-Item -LiteralPath $full
    if ($item.PSIsContainer) {
        foreach ($f in @(Get-ChildItem -LiteralPath $full -Recurse -File)) {
            if ($f.Name -match '^(_probe|_tmp|\.env|\.clinerules|\.clineignore)' -or $f.Extension -in @('.zip', '.db', '.log')) { continue }
            $sub = $f.FullName.Substring($RepoRoot.Length + 1).Replace('\', '/')
            if (-not $seen.ContainsKey($sub)) { $seen[$sub] = $true; $files.Add($sub) }
        }
    } elseif (-not $seen.ContainsKey($rel)) {
        $seen[$rel] = $true
        $files.Add($rel)
    }
}
if ($files.Count -eq 0) { Write-Host '[FAIL] Nada que desplegar'; exit 1 }
Write-Host "[INFO] $($files.Count) fichero(s) a desplegar"
if ($DryRun) {
    foreach ($f in $files) { Write-Host "  [DRY] $f" }
    Write-Host '[DONE] DryRun: no se ha tocado el servidor'
    exit 0
}

# (3) Directorios remotos (nunca scp -r: anidaria la carpeta) y backup de lo que se sobrescribe
$dirSeen = @{}
$dirList = @()
foreach ($f in $files) {
    $ci = $f.LastIndexOf('/')
    if ($ci -gt 0) {
        $d = $f.Substring(0, $ci)
        if (-not $dirSeen.ContainsKey($d)) { $dirSeen[$d] = $true; $dirList += $d }
    }
}
if ($dirList.Count -gt 0) {
    $r = Invoke-Remote ("cd $DocRoot; mkdir -p " + ($dirList -join ' '))
    if ($r.Code -ne 0) { Write-Host '[FAIL] mkdir -p remoto'; $r.Output | ForEach-Object { Write-Host "  $_" }; exit 3 }
}

$BackupDir = ''
if (-not $NoBackup) {
    $BackupDir = '/tmp/deploy_backup_' + (Get-Date -Format 'yyyyMMdd_HHmmss')
    $r = Invoke-Remote "mkdir -p $BackupDir"
    for ($i = 0; $i -lt $files.Count; $i += 40) {
        $last = [Math]::Min($i + 39, $files.Count - 1)
        $chunk = ($files[$i..$last] -join ' ')
        $r = Invoke-Remote "cd $DocRoot; for f in $chunk; do if [ -f $f ]; then cp --parents $f $BackupDir/; fi; done"
        if ($r.Code -ne 0) { Write-Host "[FAIL] backup remoto: $($r.Output -join ' ')"; exit 3 }
    }
    Write-Host "[OK] backup remoto de lo sobrescrito en $BackupDir (fuera del docroot)"
}

# (4) Migraciones PRIMERO: subir migrations/*.php y ejecutar migrate antes del resto del codigo
$migFiles = @($files | Where-Object { $_ -like 'migrations/*.php' })
$rest = @($files | Where-Object { $_ -notlike 'migrations/*.php' })
if ($migFiles.Count -gt 0 -and -not $NoMigrate) {
    foreach ($f in $migFiles) {
        & scp @scpOpts (Join-Path $RepoRoot $f) "$User@${HostName}:$DocRoot/$f"
        if ($LASTEXITCODE -ne 0) { Write-Host "[FAIL] scp $f"; exit 3 }
        Write-Host "[OK] scp $f"
    }
    $r = Invoke-Remote ('cd ' + $DocRoot + '; php bin/console doctrine:migrations:migrate --no-interaction 2>&1 | tail -8; echo RC=${PIPESTATUS[0]}')
    $rc = 'RC=?'
    foreach ($line in $r.Output) { if ($line -like 'RC=*') { $rc = $line } }
    if ($rc -ne 'RC=0') { Write-Host "[FAIL] migrate ($rc)"; $r.Output | ForEach-Object { Write-Host "  $_" }; exit 5 }
    Write-Host '[OK] doctrine:migrations:migrate'
} elseif ($migFiles.Count -gt 0) {
    $rest = @($files)
    Write-Host '[WARN] -NoMigrate: las migraciones se suben pero NO se ejecutan (esquema desincronizado)'
}

# (5) scp uno por fichero (los bucles de scp fallan en silencio)
foreach ($f in $rest) {
    & scp @scpOpts (Join-Path $RepoRoot $f) "$User@${HostName}:$DocRoot/$f"
    if ($LASTEXITCODE -ne 0) { Write-Host "[FAIL] scp $f"; exit 3 }
    Write-Host "[OK] scp $f"
}

# (6) Verificacion md5 local vs remoto
$ok = 0
$bad = @()
for ($i = 0; $i -lt $files.Count; $i += 40) {
    $last = [Math]::Min($i + 39, $files.Count - 1)
    $chunk = @($files[$i..$last])
    $r = Invoke-Remote ("cd $DocRoot; md5sum " + ($chunk -join ' '))
    $md5map = @{}
    foreach ($line in $r.Output) {
        $m = [regex]::Match($line, '^([0-9a-f]{32})\s+(.+)$')
        if ($m.Success) { $md5map[$m.Groups[2].Value.Trim()] = $m.Groups[1].Value }
    }
    foreach ($f in $chunk) {
        $loc = (Get-FileHash -Algorithm MD5 -LiteralPath (Join-Path $RepoRoot $f)).Hash.ToLower()
        if ($md5map[$f] -eq $loc) { $ok++; Write-Host "[OK] md5 $f" }
        else { Write-Host "[FAIL] md5 $f local=$loc remote=$($md5map[$f])"; $bad += $f }
    }
}
if ($bad.Count -gt 0) { Write-Host "[FAIL] md5 distinto en $($bad.Count) fichero(s)"; exit 4 }

# (7) cache:clear (obligatorio tras tocar src/, config/, templates/ o .env*)
if (-not $NoCache) {
    $r = Invoke-Remote ('cd ' + $DocRoot + '; php bin/console cache:clear 2>&1 | tail -6; echo RC=${PIPESTATUS[0]}')
    $rc = 'RC=?'
    foreach ($line in $r.Output) { if ($line -like 'RC=*') { $rc = $line } }
    if ($rc -ne 'RC=0') { Write-Host "[FAIL] cache:clear ($rc)"; $r.Output | ForEach-Object { Write-Host "  $_" }; exit 6 }
    Write-Host '[OK] cache:clear'
}

# (8) Smoke HTTP publico (sin navegador)
if (-not $NoSmoke) {
    $base = "https://$Domain"
    $smokeBad = 0
    foreach ($path in @('/', '/ficha-tecnica', '/preguntas-frecuentes', '/guia', '/noticias', '/admin/login')) {
        $code = & curl.exe -s -o NUL -w '%{http_code}' ($base + $path)
        if ("$code".Trim() -eq '200') { Write-Host "[OK] smoke $path 200" } else { Write-Host "[FAIL] smoke $path $code"; $smokeBad++ }
    }
    $prof = & curl.exe -s -o NUL -w '%{http_code}' "$base/_profiler"
    if ("$prof".Trim() -eq '404') { Write-Host '[OK] smoke /_profiler 404 (prod sin profiler)' } else { Write-Host "[WARN] /_profiler devuelve $prof (esperado 404)" }
    if ($smokeBad -gt 0) { Write-Host "[FAIL] $smokeBad ruta(s) del smoke no devuelven 200"; exit 7 }
}

Write-Host "[DONE] $ok fichero(s) verificados en $DocRoot  backup=$BackupDir"
exit 0


