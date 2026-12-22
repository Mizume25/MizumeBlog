# Composer de este proyecto SIN credenciales: no lee el auth.json global (AppData\Roaming\Composer),
# donde está el token del trabajo. Usa su propia carpeta .composer (ignorada en git) y la caché de siempre.
#
#   .\composer.ps1 require vendor/paquete
#   .\composer.ps1 install
#
# Sin token, GitHub limita las descargas por hora. Si Composer pide un token, cancela con Ctrl+C:
# guardarlo lo dejaría en .composer, no en la configuración global.

$previousHome = $env:COMPOSER_HOME
$previousCache = $env:COMPOSER_CACHE_DIR

try {
    $env:COMPOSER_HOME = Join-Path $PSScriptRoot '.composer'
    $env:COMPOSER_CACHE_DIR = Join-Path $env:LOCALAPPDATA 'Composer'
    composer @args
} finally {
    # Solo para este comando: el `composer` normal de la terminal sigue con la configuración global
    $env:COMPOSER_HOME = $previousHome
    $env:COMPOSER_CACHE_DIR = $previousCache
}

exit $LASTEXITCODE
