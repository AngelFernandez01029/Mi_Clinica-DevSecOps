# pipeline_calidad.ps1
param(
    [string]$EvalMode = "auto"
)

$ErrorActionPreference = "Stop"
$php = "C:\xampp\php\php.exe"
$outDir = "evidencias\despues"
New-Item -ItemType Directory -Force -Path $outDir | Out-Null

Write-Host "=== 1. Linter / Sintaxis PHP ===" -ForegroundColor Cyan
& $php -l sistema\controls\AgentController.php | Tee-Object -FilePath "$outDir\php_lint.txt"
& $php -l sistema\controls\agent\EnvLoader.php | Tee-Object -FilePath "$outDir\php_lint.txt" -Append
& $php -l sistema\controls\agent\OllamaClient.php | Tee-Object -FilePath "$outDir\php_lint.txt" -Append
& $php -l sistema\controls\agent\ClinicAgentRepository.php | Tee-Object -FilePath "$outDir\php_lint.txt" -Append
& $php -l sistema\controls\agent\FallbackResponder.php | Tee-Object -FilePath "$outDir\php_lint.txt" -Append
& $php -l sistema\chat_widget.php | Tee-Object -FilePath "$outDir\php_lint.txt" -Append

Write-Host "`n=== 2. Pruebas Unitarias ===" -ForegroundColor Cyan
& $php tests\AgentControllerTest.php | Tee-Object -FilePath "$outDir\pruebas_resultado.txt"
if ($LASTEXITCODE -ne 0) {
    throw "Fallaron las pruebas unitarias."
}

Write-Host "`n=== 3. Evaluacion de IA (5 criterios, modo: $EvalMode) ===" -ForegroundColor Cyan
& $php tests\eval_ia.php "--mode=$EvalMode"
if ($LASTEXITCODE -ne 0) {
    throw "La evaluacion de IA no alcanzo el umbral minimo."
}

Write-Host "`nPipeline completado con exito." -ForegroundColor Green
