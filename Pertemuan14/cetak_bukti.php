<?php
/**
 * Generator Bukti Pendaftaran Siswa Baru (A4 Portrait) dengan FPDF, Pas Foto, dan QR Code Verifikasi.
 */

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/fpdf/fpdf.php';
require_once __DIR__ . '/qr_code.php';

function pdf_text(string $text): string
{
    $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text);
    return $converted !== false ? $converted : $text;
}

function tanggal_indonesia(string $dateStr): string
{
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return $dateStr;
    }
    $m = (int) date('n', $ts);
    return date('d', $ts) . ' ' . ($bulan[$m] ?? date('F', $ts)) . ' ' . date('Y', $ts);
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id <= 0) {
    header('Location: daftar.php?error=' . urlencode('ID pendaftar tidak valid.'));
    exit;
}

$sql = 'SELECT id, nama, email, telepon, alamat, tanggal_lahir, jenis_kelamin, foto, tanggal_daftar FROM siswa WHERE id = ? LIMIT 1';
$stmt = mysqli_prepare($connect, $sql);
if (!$stmt) {
    header('Location: daftar.php?error=' . urlencode('Gagal menyiapkan kueri data siswa.'));
    exit;
}

mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$siswa = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if (!$siswa) {
    header('Location: daftar.php?error=' . urlencode('Data pendaftar tidak ditemukan.'));
    exit;
}

$noRegistrasi = 'REG-' . date('Y') . '-' . str_pad((string) $siswa['id'], 4, '0', STR_PAD_LEFT);
$qrPayload = $noRegistrasi . ' | ' . (string) $siswa['nama'];
$qrTempPath = __DIR__ . '/uploads/qr/qr_' . $siswa['id'] . '_' . bin2hex(random_bytes(6)) . '.png';
$qrCreated = generate_qr_png($qrPayload, $qrTempPath, 6, 3);

$pdf = new FPDF('P', 'mm', 'A4');
$pdf->SetTitle(pdf_text('Bukti Pendaftaran - ' . $noRegistrasi));
$pdf->SetAuthor(pdf_text('SMK Negeri 2 Langsa'));
$pdf->SetMargins(15, 14, 15);
$pdf->SetAutoPageBreak(true, 16);
$pdf->AddPage();

// 1. Kop & Logo Sekolah
$logoPath = __DIR__ . '/assets/logo.png';
if (is_file($logoPath) && @getimagesize($logoPath) !== false) {
    $pdf->Image($logoPath, 15, 13, 22, 22);
}

$pdf->SetXY(40, 14);
$pdf->SetFont('Arial', 'B', 11);
$pdf->SetTextColor(51, 65, 85);
$pdf->Cell(155, 5.5, pdf_text('PANITIA PENERIMAAN PESERTA DIDIK BARU (PPDB)'), 0, 1, 'C');

$pdf->SetX(40);
$pdf->SetFont('Arial', 'B', 15);
$pdf->SetTextColor(15, 45, 92);
$pdf->Cell(155, 7, pdf_text('SMK NEGERI 2 LANGSA'), 0, 1, 'C');

$pdf->SetX(40);
$pdf->SetFont('Arial', '', 9);
$pdf->SetTextColor(71, 85, 105);
$pdf->Cell(155, 5, pdf_text('Jl. Jenderal Ahmad Yani, Kota Langsa | Email: ppdb@smkn2langsa.sch.id'), 0, 1, 'C');

$pdf->SetDrawColor(15, 45, 92);
$pdf->SetLineWidth(0.8);
$pdf->Line(15, 38, 195, 38);
$pdf->SetLineWidth(0.25);
$pdf->Line(15, 39.3, 195, 39.3);

// 2. Judul Dokumen
$pdf->SetY(44);
$pdf->SetFont('Arial', 'B', 14);
$pdf->SetTextColor(15, 23, 42);
$pdf->Cell(0, 8, pdf_text('BUKTI PENDAFTARAN SISWA BARU'), 0, 1, 'C');

$pdf->SetFont('Arial', '', 9.5);
$pdf->SetTextColor(100, 116, 139);
$pdf->Cell(0, 5, pdf_text('Dokumen ini merupakan tanda bukti resmi pendaftaran peserta didik baru.'), 0, 1, 'C');

// 3. Kotak Nomor Registrasi & Status Badge
$pdf->SetY(60);
$pdf->SetFillColor(239, 246, 255);
$pdf->SetDrawColor(147, 197, 253);
$pdf->SetLineWidth(0.3);
$pdf->Rect(15, 60, 180, 14, 'DF');

$pdf->SetXY(19, 62.5);
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetTextColor(71, 85, 105);
$pdf->Cell(38, 9, pdf_text('NOMOR REGISTRASI :'), 0, 0, 'L');

$pdf->SetFont('Arial', 'B', 12);
$pdf->SetTextColor(30, 64, 175);
$pdf->Cell(80, 9, pdf_text($noRegistrasi), 0, 0, 'L');

// Status badge "STATUS: TERDAFTAR"
$pdf->SetFillColor(22, 163, 74);
$pdf->SetDrawColor(21, 128, 61);
$pdf->Rect(145, 62.5, 46, 9, 'DF');
$pdf->SetXY(145, 62.5);
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(46, 9, pdf_text('STATUS: TERDAFTAR'), 0, 1, 'C');

// 4. Biodata Lengkap Siswa + 5. Pas Foto 3x4
$biodataStartY = 82;
$photoX = 156;
$photoY = $biodataStartY;
$photoW = 36;
$photoH = 48;

$fotoFile = basename((string) ($siswa['foto'] ?? ''));
$fotoPath = $fotoFile !== '' ? __DIR__ . '/uploads/' . $fotoFile : '';
$hasValidPhoto = ($fotoPath !== '' && is_file($fotoPath) && @getimagesize($fotoPath) !== false);

$pdf->SetDrawColor(148, 163, 184);
$pdf->SetLineWidth(0.35);
$pdf->Rect($photoX, $photoY, $photoW, $photoH);

if ($hasValidPhoto) {
    $pdf->Image($fotoPath, $photoX + 0.8, $photoY + 0.8, $photoW - 1.6, $photoH - 1.6);
} else {
    $pdf->SetFillColor(248, 250, 252);
    $pdf->Rect($photoX + 0.5, $photoY + 0.5, $photoW - 1, $photoH - 1, 'F');
    $pdf->SetXY($photoX, $photoY + 19);
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->SetTextColor(100, 116, 139);
    $pdf->Cell($photoW, 5, pdf_text('Pas Foto 3x4'), 0, 1, 'C');
    $pdf->SetX($photoX);
    $pdf->SetFont('Arial', '', 7.5);
    $pdf->Cell($photoW, 4, pdf_text('(Belum diunggah)'), 0, 0, 'C');
}

$fields = [
    ['Nama Lengkap', (string) $siswa['nama'], false],
    ['Alamat Email', (string) $siswa['email'], false],
    ['Nomor Telepon', (string) $siswa['telepon'], false],
    ['Tanggal Lahir', tanggal_indonesia((string) $siswa['tanggal_lahir']), false],
    ['Jenis Kelamin', (string) $siswa['jenis_kelamin'], false],
    ['Tanggal Daftar', date('d-m-Y H:i', strtotime((string) $siswa['tanggal_daftar'])) . ' WIB', false],
    ['Alamat Lengkap', (string) $siswa['alamat'], true],
];

$curY = $biodataStartY;
$labelW = 38;
$sepW = 5;
$valW = 92;

foreach ($fields as [$label, $value, $isMulti]) {
    $pdf->SetXY(15, $curY);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetTextColor(51, 65, 85);
    $pdf->Cell($labelW, 7.5, pdf_text($label), 0, 0, 'L');
    $pdf->Cell($sepW, 7.5, ':', 0, 0, 'C');

    $pdf->SetFont('Arial', '', 10);
    $pdf->SetTextColor(15, 23, 42);

    if ($isMulti) {
        $pdf->MultiCell($valW, 6.2, pdf_text($value), 0, 'L');
        $curY = $pdf->GetY() + 2;
    } else {
        $pdf->Cell($valW, 7.5, pdf_text($value), 0, 1, 'L');
        $curY += 8.2;
    }

    // Garis pemisah tipis antarbaris biodata
    $pdf->SetDrawColor(226, 232, 240);
    $pdf->SetLineWidth(0.2);
    $pdf->Line(15, $curY - 0.8, 148, $curY - 0.8);
}

// Kotak Catatan Penting
$afterBioY = max($curY + 8, $photoY + $photoH + 10);
$pdf->SetFillColor(248, 250, 252);
$pdf->SetDrawColor(203, 213, 225);
$pdf->Rect(15, $afterBioY, 180, 22, 'DF');

$pdf->SetXY(19, $afterBioY + 3);
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetTextColor(15, 45, 92);
$pdf->Cell(172, 5, pdf_text('CATATAN VERIFIKASI PENDAFTARAN:'), 0, 1, 'L');

$pdf->SetX(19);
$pdf->SetFont('Arial', '', 8.5);
$pdf->SetTextColor(51, 65, 85);
$pdf->MultiCell(
    172,
    4.5,
    pdf_text('Harap simpan bukti pendaftaran ini dan bawa saat verifikasi berkas fisik di sekretariat PPDB SMK Negeri 2 Langsa. QR Code di bawah memuat identitas nomor registrasi resmi peserta.'),
    0,
    'L'
);

// 6. QR Code Verifikasi & 7. Tanggal Cetak + Area Tanda Tangan
$footerBlockY = max($afterBioY + 32, 195);

// Area QR Code (kiri)
$pdf->SetDrawColor(203, 213, 225);
$pdf->Rect(15, $footerBlockY, 44, 52);
if ($qrCreated && is_file($qrTempPath)) {
    $pdf->Image($qrTempPath, 19, $footerBlockY + 3, 36, 36);
}
$pdf->SetXY(15, $footerBlockY + 40);
$pdf->SetFont('Arial', 'B', 8);
$pdf->SetTextColor(15, 23, 42);
$pdf->Cell(44, 4.5, pdf_text('QR VERIFIKASI'), 0, 1, 'C');
$pdf->SetX(15);
$pdf->SetFont('Arial', '', 7.5);
$pdf->SetTextColor(71, 85, 105);
$pdf->Cell(44, 4, pdf_text($noRegistrasi), 0, 0, 'C');

// Area Tanggal Cetak & Tanda Tangan Kepala Sekolah / Panitia PPDB (kanan)
$signX = 115;
$pdf->SetXY($signX, $footerBlockY + 2);
$pdf->SetFont('Arial', '', 9.5);
$pdf->SetTextColor(15, 23, 42);
$pdf->Cell(80, 5.5, pdf_text('Langsa, ' . tanggal_indonesia(date('Y-m-d'))), 0, 1, 'C');

$pdf->SetX($signX);
$pdf->SetFont('Arial', 'B', 9.5);
$pdf->Cell(80, 5.5, pdf_text('Mengetahui,'), 0, 1, 'C');

$pdf->SetX($signX);
$pdf->Cell(80, 5.5, pdf_text('Kepala Sekolah / Panitia PPDB'), 0, 1, 'C');

$pdf->SetXY($signX, $footerBlockY + 39);
$pdf->SetDrawColor(15, 23, 42);
$pdf->Line($signX + 12, $footerBlockY + 39, $signX + 68, $footerBlockY + 39);
$pdf->SetFont('Arial', 'B', 9.5);
$pdf->Cell(80, 5.5, pdf_text('Drs. H. Zulkarnain, M.Pd'), 0, 1, 'C');
$pdf->SetX($signX);
$pdf->SetFont('Arial', '', 8.5);
$pdf->SetTextColor(71, 85, 105);
$pdf->Cell(80, 4.5, pdf_text('NIP. 19690814 199512 1 002'), 0, 0, 'C');

// Footer halaman bawah
$pdf->SetY(-16);
$pdf->SetFont('Arial', 'I', 8);
$pdf->SetTextColor(100, 116, 139);
$pdf->Cell(0, 6, pdf_text('Dicetak secara otomatis melalui Sistem PPDB SMK Negeri 2 Langsa pada ' . date('d-m-Y H:i:s')), 0, 0, 'C');

$mode = (($_GET['mode'] ?? '') === 'download') ? 'D' : 'I';
$filename = 'Bukti_Pendaftaran_' . $noRegistrasi . '.pdf';
$pdfBytes = $pdf->Output('S');

if (is_file($qrTempPath)) {
    unlink($qrTempPath);
}

header('Content-Type: application/pdf');
header('Content-Disposition: ' . ($mode === 'D' ? 'attachment' : 'inline') . '; filename="' . $filename . '"');
header('Content-Length: ' . strlen($pdfBytes));
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

echo $pdfBytes;
exit;
