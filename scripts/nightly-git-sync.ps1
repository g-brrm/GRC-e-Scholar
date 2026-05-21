$ErrorActionPreference = 'Stop'

$repos = @(
    'E:\attendance-grcV2',
    'E:\attendance-grcV2-backup',
    'E:\GRC-e-Clearance-backup',
    'E:\GRC-e-Clearance-testing',
    'E:\GRC-e-Queueing',
    'E:\Prototype-UI-Sysarch'
)

$timestamp = Get-Date -Format 'yyyy-MM-dd HH:mm'

foreach ($repo in $repos) {
    if (-not (Test-Path (Join-Path $repo '.git'))) {
        Write-Host "[SKIP] $repo (not a git repo)"
        continue
    }

    Write-Host "\n[REPO] $repo"

    $branch = (git -C $repo rev-parse --abbrev-ref HEAD).Trim()
    if (-not $branch) {
        Write-Host "[SKIP] Unable to detect branch"
        continue
    }

    $status = git -C $repo status --porcelain
    if (-not $status) {
        Write-Host "[CLEAN] No changes"
        continue
    }

    git -C $repo add -A

    $commitMessage = "chore: nightly auto-save $timestamp"
    $commitOutput = git -C $repo commit -m $commitMessage 2>&1
    if ($LASTEXITCODE -ne 0) {
        if ($commitOutput -join "`n" -match 'nothing to commit') {
            Write-Host "[CLEAN] Nothing to commit after add"
            continue
        }

        Write-Host ($commitOutput -join "`n")
        Write-Host "[ERROR] Commit failed"
        continue
    }

    $upstream = git -C $repo rev-parse --abbrev-ref --symbolic-full-name '@{u}' 2>$null
    if ($LASTEXITCODE -eq 0 -and $upstream) {
        git -C $repo push
    } else {
        git -C $repo push -u origin $branch
    }

    if ($LASTEXITCODE -eq 0) {
        $hash = (git -C $repo rev-parse --short HEAD).Trim()
        Write-Host "[PUSHED] $branch @ $hash"
    } else {
        Write-Host "[ERROR] Push failed on $branch"
    }
}
