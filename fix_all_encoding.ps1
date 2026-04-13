# Script to fix encoding issues in city names
$encodingFixes = @{
    "KÃ¶ln" = "Köln"
    "MÃ¼nchen" = "München"
    "DÃ¼sseldorf" = "Düsseldorf"
    "NÃ¼rnberg" = "Nürnberg"
    "GÃ¶ttingen" = "Göttingen"
    "LÃ¼beck" = "Lübeck"
    "LÃ¼denscheid" = "Lüdenscheid"
    "LÃ¼neburg" = "Lüneburg"
    "LÃ¼nen" = "Lünen"
    "MÃ¼hlheim" = "Mühlheim"
    "MÃ¼nster" = "Münster"
    "SchwÃ¤bisch" = "Schwäbisch"
    "TÃ¶nisvorst" = "Tönisvorst"
    "KÃ¶nigswinter" = "Königswinter"
    "RÃ¼benberge" = "Rübenberge"
    "WiedenbrÃ¼ck" = "Wiedenbrück"
    "RoÃYlau" = "Roßlau"
    "WeinstraÃYe" = "Weinstraße"
    "HÃ¶he" = "Höhe"
    "GmÃ¼nd" = "Gmünd"
    "MÃ¶hlheim" = "Mühlheim"
    "MÃ¶nchen" = "München"
    "MÃ¶nster" = "Münster"
    "NÃ¶rnberg" = "Nürnberg"
    "DÃ¶sseldorf" = "Düsseldorf"
}

$files = Get-ChildItem -Path "cities" -Filter "*.html"
$updatedCount = 0

foreach ($file in $files) {
    $content = Get-Content -Path $file.FullName -Raw -Encoding UTF8
    $originalContent = $content
    $updated = $false
    
    foreach ($wrong in $encodingFixes.Keys) {
        $correct = $encodingFixes[$wrong]
        if ($content.Contains($wrong)) {
            $content = $content.Replace($wrong, $correct)
            $updated = $true
        }
    }
    
    if ($updated) {
        Set-Content -Path $file.FullName -Value $content -Encoding UTF8 -NoNewline
        $updatedCount++
        Write-Host "Fixed: $($file.Name)"
    }
}

Write-Host "`nDone! Fixed encoding in $updatedCount files."

