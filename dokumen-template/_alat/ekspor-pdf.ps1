param(
    [string]$FolderDocx = (Join-Path $PSScriptRoot '..\surat-terbit\docx'),
    [string]$FolderPdf = (Join-Path $PSScriptRoot '..\surat-terbit\pdf')
)

# Mengekspor setiap .docx ke PDF memakai Microsoft Word.
# Berkas .docx disalin dulu ke folder sementara, sehingga aslinya tidak dikunci atau diubah.
# Hasil PDF dipakai sistem sebagai contoh template (lihat App\Services\ContohDokumenRegistry).
$FolderDocx = (Resolve-Path $FolderDocx).Path
New-Item -ItemType Directory -Force -Path $FolderPdf | Out-Null
$FolderPdf = (Resolve-Path $FolderPdf).Path
$sementara = Join-Path ([System.IO.Path]::GetTempPath()) ('ekspor-pdf-' + [guid]::NewGuid().ToString('N'))
New-Item -ItemType Directory -Force -Path $sementara | Out-Null

$word = New-Object -ComObject Word.Application
$word.Visible = $true
$word.DisplayAlerts = 0
try {
    foreach ($berkas in Get-ChildItem -Path $FolderDocx -Filter *.docx) {
        $salinan = Join-Path $sementara $berkas.Name
        Copy-Item -LiteralPath $berkas.FullName -Destination $salinan
        $doc = $word.Documents.Open([string]$salinan)
        $keluaran = Join-Path $FolderPdf ($berkas.BaseName + '.pdf')
        $doc.SaveAs2([string]$keluaran, [int]17)
        $doc.Close($false)
        Write-Host "PDF  $keluaran"
    }

    $permohonan = Join-Path $sementara 'peminjaman-gedung-1-surat-permohonan.docx'
    $izin = Join-Path $sementara 'peminjaman-gedung-2-surat-izin-kegiatan.docx'
    if ((Test-Path -LiteralPath $permohonan) -and (Test-Path -LiteralPath $izin)) {
        $doc = $word.Documents.Open([string]$permohonan)
        $selection = $word.Selection
        $selection.EndKey(6) | Out-Null
        $selection.InsertBreak(2)
        $selection.InsertFile([string]$izin)
        $keluaran = Join-Path $FolderPdf 'peminjaman-gedung-pratinjau.pdf'
        $doc.SaveAs2([string]$keluaran, [int]17)
        $doc.Close($false)
        Write-Host "PDF  $keluaran"
    }
}
finally {
    $word.Quit()
    Remove-Item -Recurse -Force $sementara -ErrorAction SilentlyContinue
}
