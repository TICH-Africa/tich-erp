param([string]$Path, [string]$PdfPath)
$ErrorActionPreference = "Stop"
$w = New-Object -ComObject Word.Application
$w.Visible = $false
try {
  $d = $w.Documents.Open($Path)
  foreach ($t in $d.TablesOfContents) { $t.Update() }
  $d.Content.Fields.Update() | Out-Null
  $d.Repaginate()
  $pages = $d.ComputeStatistics(2)
  $d.Save()
  if ($PdfPath) { $d.ExportAsFixedFormat($PdfPath, 17) }
  $d.Close($false)
  Write-Output ("finalized pages=" + $pages)
} catch {
  Write-Output ("FAILED: " + $_.Exception.Message)
} finally {
  $w.Quit()
}
