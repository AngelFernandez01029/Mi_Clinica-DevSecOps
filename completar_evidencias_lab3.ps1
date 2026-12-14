# completar_evidencias_lab3.ps1
# Ejecuta las pruebas locales pendientes de LAB-TE2-03 en C:\xampp\htdocs\Mi_Clinica_DevSecOps
$ErrorActionPreference = "Continue"
$repoRoot = "C:\xampp\htdocs\Mi_Clinica_DevSecOps"
Set-Location $repoRoot

New-Item -ItemType Directory -Force -Path "$repoRoot\evidencias\k8s" | Out-Null
New-Item -ItemType Directory -Force -Path "$repoRoot\evidencias\despues" | Out-Null

Write-Host "=== 1. Paso 8: Obtener SHAs reales (40 chars) de GitHub Actions ===" -ForegroundColor Cyan
$shaOut = "$repoRoot\evidencias\despues\actions_shas.txt"
"--- actions/checkout v4 ---" | Out-File $shaOut -Encoding utf8
git ls-remote --tags https://github.com/actions/checkout "v4*" | Select-Object -Last 6 | Out-File $shaOut -Append -Encoding utf8
"--- aquasecurity/trivy-action v0.35.0 ---" | Out-File $shaOut -Append -Encoding utf8
git ls-remote --tags https://github.com/aquasecurity/trivy-action "0.35.0*" "v0.35.0*" | Out-File $shaOut -Append -Encoding utf8
"--- actions/upload-artifact v4 ---" | Out-File $shaOut -Append -Encoding utf8
git ls-remote --tags https://github.com/actions/upload-artifact "v4*" | Select-Object -Last 6 | Out-File $shaOut -Append -Encoding utf8
Get-Content $shaOut

Write-Host "`n=== 2. Paso 5: Verificacion Gitleaks (sin secretos en repo) ===" -ForegroundColor Cyan
docker run --rm -v "${repoRoot}:/repo" zricethezav/gitleaks:latest detect --source /repo --redact -f json -r /repo/evidencias/despues/gitleaks_repo.json --exit-code 0
Get-Content "$repoRoot\evidencias\despues\gitleaks_repo.json"

Write-Host "`n=== 3. Paso 7: Conftest (politicas actuales + prueba de violacion) ===" -ForegroundColor Cyan
$conftestOut = "$repoRoot\evidencias\k8s\paso7_conftest.txt"
"=== Validacion normal Dockerfile ===" | Out-File $conftestOut -Encoding utf8
docker run --rm -v "${repoRoot}:/project" openpolicyagent/conftest:latest test /project/servicio/Dockerfile --policy /project/policy/docker 2>&1 | Out-File $conftestOut -Append -Encoding utf8
"=== Validacion normal K8s ===" | Out-File $conftestOut -Append -Encoding utf8
docker run --rm -v "${repoRoot}:/project" openpolicyagent/conftest:latest test /project/k8s --policy /project/policy/k8s 2>&1 | Out-File $conftestOut -Append -Encoding utf8

# Violacion controlada de regla propia (automountServiceAccountToken)
$k8sFile = "$repoRoot\k8s\deployment.yaml"
$origK8s = Get-Content $k8sFile -Raw
try {
    $badK8s = $origK8s -replace "automountServiceAccountToken:\s*false", "automountServiceAccountToken: true"
    Set-Content $k8sFile -Value $badK8s -Encoding utf8
    "=== Violacion provocada (automountServiceAccountToken: true) ===" | Out-File $conftestOut -Append -Encoding utf8
    docker run --rm -v "${repoRoot}:/project" openpolicyagent/conftest:latest test /project/k8s --policy /project/policy/k8s 2>&1 | Out-File $conftestOut -Append -Encoding utf8
} finally {
    Set-Content $k8sFile -Value $origK8s -Encoding utf8
}
Get-Content $conftestOut

Write-Host "`n=== 4. Paso 9: Reaplicar Deployment endurecido en kind (mi-clinica-kind) ===" -ForegroundColor Cyan
$clusterName = "mi-clinica-kind"
kubectl config use-context "kind-$clusterName" | Out-Null
kubectl apply -f $k8sFile
kubectl -n mi-clinica rollout status deployment/sistema-api --timeout=120s
kubectl -n mi-clinica get pods -o wide

$claveActiva = ((Get-Content "$repoRoot\servicio\.env" | Where-Object { $_ -like "API_KEY=*" }) -replace "^API_KEY=", "").Trim()
$clusterIP = (kubectl -n mi-clinica get svc sistema-api -o jsonpath="{.spec.clusterIP}").Trim()
$nodeContainer = "$clusterName-control-plane"

Write-Host "`n=== 5. Paso 10: Resiliencia (muerte de pod + imagen inexistente) ===" -ForegroundColor Cyan
$p10Out = "$repoRoot\evidencias\k8s\paso10_resiliencia.txt"
"=== Prueba 1: Muerte de un pod con trafico continuo via Service ClusterIP ($clusterIP) ===" | Out-File $p10Out -Encoding utf8

$stopFlag = "$env:TEMP\stop_p10.flag"
if (Test-Path $stopFlag) { Remove-Item $stopFlag -Force }
$job = Start-Job -ScriptBlock {
    param($node, $ip, $key, $flag)
    $codigos = @()
    while (-not (Test-Path $flag)) {
        $c = docker exec $node curl -s -o /dev/null -w "%{http_code}" -H "X-API-Key: $key" "http://${ip}:8000/api/resumen"
        $codigos += $c
        Start-Sleep -Milliseconds 300
    }
    $codigos
} -ArgumentList $nodeContainer, $clusterIP, $claveActiva, $stopFlag

Start-Sleep -Seconds 2
$podVictim = (kubectl -n mi-clinica get pods -l app=sistema-api -o name | Select-Object -First 1)
"Eliminando pod: $podVictim" | Out-File $p10Out -Append -Encoding utf8
kubectl -n mi-clinica delete $podVictim 2>&1 | Out-File $p10Out -Append -Encoding utf8
kubectl -n mi-clinica rollout status deployment/sistema-api --timeout=60s 2>&1 | Out-File $p10Out -Append -Encoding utf8
Start-Sleep -Seconds 2
New-Item -ItemType File -Path $stopFlag -Force | Out-Null
$codigosP10 = Receive-Job -Job $job -Wait
Remove-Job $job
Remove-Item $stopFlag -Force -ErrorAction SilentlyContinue

"Codigos recibidos durante muerte de pod:" | Out-File $p10Out -Append -Encoding utf8
($codigosP10 | Group-Object | ForEach-Object { "$($_.Name): $($_.Count)" }) | Out-File $p10Out -Append -Encoding utf8

"`n=== Prueba 2: Actualizacion defectuosa (sistema-api:no-existe) ===" | Out-File $p10Out -Append -Encoding utf8
kubectl -n mi-clinica set image deployment/sistema-api api=sistema-api:no-existe 2>&1 | Out-File $p10Out -Append -Encoding utf8
Start-Sleep -Seconds 5
kubectl -n mi-clinica get pods 2>&1 | Out-File $p10Out -Append -Encoding utf8
kubectl -n mi-clinica rollout status deployment/sistema-api --timeout=20s 2>&1 | Out-File $p10Out -Append -Encoding utf8
"=== Rollout undo ===" | Out-File $p10Out -Append -Encoding utf8
kubectl -n mi-clinica rollout undo deployment/sistema-api 2>&1 | Out-File $p10Out -Append -Encoding utf8
kubectl -n mi-clinica rollout status deployment/sistema-api --timeout=60s 2>&1 | Out-File $p10Out -Append -Encoding utf8
Get-Content $p10Out

Write-Host "`n=== 6. Paso 11: Escalado horizontal (5 replicas + 30 peticiones) ===" -ForegroundColor Cyan
$p11Out = "$repoRoot\evidencias\k8s\paso11_escalado.txt"
kubectl -n mi-clinica scale deployment/sistema-api --replicas=5 2>&1 | Out-File $p11Out -Encoding utf8
kubectl -n mi-clinica rollout status deployment/sistema-api --timeout=90s 2>&1 | Out-File $p11Out -Append -Encoding utf8
kubectl -n mi-clinica get pods -o wide 2>&1 | Out-File $p11Out -Append -Encoding utf8

$instancias = 1..30 | ForEach-Object {
    $resp = docker exec $nodeContainer curl -s -H "X-API-Key: $claveActiva" "http://${clusterIP}:8000/api/resumen"
    ($resp | ConvertFrom-Json).instancia
}
"`n=== Reparto entre replicas (30 peticiones) ===" | Out-File $p11Out -Append -Encoding utf8
($instancias | Group-Object | ForEach-Object { "$($_.Count) $($_.Name)" }) | Out-File $p11Out -Append -Encoding utf8

kubectl -n mi-clinica scale deployment/sistema-api --replicas=2 2>&1 | Out-File $p11Out -Append -Encoding utf8
kubectl -n mi-clinica rollout status deployment/sistema-api --timeout=60s 2>&1 | Out-File $p11Out -Append -Encoding utf8
Get-Content $p11Out

Write-Host "`n=== 7. Paso 12: Observabilidad (logs JSON + /metrics) ===" -ForegroundColor Cyan
$p12Out = "$repoRoot\evidencias\k8s\paso12_observabilidad.txt"
1..5 | ForEach-Object { docker exec $nodeContainer curl -s -o /dev/null "http://${clusterIP}:8000/api/resumen" }
"=== Logs JSON (eventos 401 no autorizado) ===" | Out-File $p12Out -Encoding utf8
kubectl -n mi-clinica logs -l app=sistema-api --tail=30 --prefix | Select-String "no autorizado|resumen consultado" | Out-File $p12Out -Append -Encoding utf8
"`n=== Metricas Prometheus (/metrics) ===" | Out-File $p12Out -Append -Encoding utf8
docker exec $nodeContainer curl -s "http://${clusterIP}:8000/metrics" | Select-String "peticiones_total" | Out-File $p12Out -Append -Encoding utf8
Get-Content $p12Out

Write-Host "`nListo. Evidencias guardadas en $repoRoot\evidencias\" -ForegroundColor Green
