<?php
/**
 * Generator Laporan PDF Data Mahasiswa (A5 Landscape) menggunakan Library FPDF 1.86.
 */

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/fpdf/fpdf.php';

/**
 * Mengonversi teks UTF-8 ke ISO-8859-1 tanpa memakai utf8_decode() yang deprecated di PHP 8.2+.
 */
function pdf_text(string $text): string
{
    $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text);
    return $converted !== false ? $converted : $text;
}

class PDF extends FPDF
{
    public function Header(): void
    {
        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor(15, 45, 92);
        $this->Cell(0, 7, pdf_text('SEKOLAH MENENGAH KEJURUAN NEGERI 2 LANGSA'), 0, 1, 'C');

        $this->SetFont('Arial', 'B', 10);
        $this->SetTextColor(51, 65, 85);
        $this->Cell(0, 6, pdf_text('DAFTAR SISWA KELAS IX JURUSAN REKAYASA PERANGKAT LUNAK'), 0, 1, 'C');

        $this->SetDrawColor(15, 45, 92);
        $this->SetLineWidth(0.7);
        $this->Line(10, 25, 200, 25);
        $this->SetLineWidth(0.2);
        $this->Line(10, 26.5, 200, 26.5);

        $this->Ln(6);

        // Header kolom tabel (total lebar 190 mm untuk A5 Landscape)
        $this->SetFont('Arial', 'B', 9);
        $this->SetFillColor(15, 45, 92);
        $this->SetTextColor(255, 255, 255);
        $this->SetDrawColor(203, 213, 225);

        $this->Cell(12, 8, 'NO', 1, 0, 'C', true);
        $this->Cell(34, 8, 'NIM', 1, 0, 'C', true);
        $this->Cell(68, 8, 'NAMA MAHASISWA', 1, 0, 'C', true);
        $this->Cell(38, 8, 'NO HP', 1, 0, 'C', true);
        $this->Cell(38, 8, 'TANGGAL LAHIR', 1, 1, 'C', true);
    }

    public function Footer(): void
    {
        $this->SetY(-14);
        $this->SetDrawColor(203, 213, 225);
        $this->SetLineWidth(0.2);
        $this->Line(10, $this->GetY(), 200, $this->GetY());

        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(100, 116, 139);
        $this->Cell(95, 7, pdf_text('Dicetak pada: ' . date('d-m-Y H:i')), 0, 0, 'L');
        $this->Cell(95, 7, pdf_text('Halaman ' . $this->PageNo() . ' / {nb}'), 0, 0, 'R');
    }
}

$pdf = new PDF('L', 'mm', 'A5');
$pdf->SetTitle(pdf_text('Laporan Data Mahasiswa - SMK Negeri 2 Langsa'));
$pdf->SetAuthor(pdf_text('SMK Negeri 2 Langsa'));
$pdf->AliasNbPages();
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 18);
$pdf->AddPage();

$query = 'SELECT nim, nama_lengkap, tanggal_lahir, no_hp FROM mahasiswa ORDER BY nim ASC';
$result = mysqli_query($connect, $query);

$pdf->SetFont('Arial', '', 9);
$pdf->SetDrawColor(203, 213, 225);

$no = 1;
if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $isEven = ($no % 2 === 0);
        if ($isEven) {
            $pdf->SetFillColor(241, 245, 249);
        } else {
            $pdf->SetFillColor(255, 255, 255);
        }
        $pdf->SetTextColor(15, 23, 42);

        $tglLahir = date('d-m-Y', strtotime((string) $row['tanggal_lahir']));

        $pdf->Cell(12, 7.5, (string) $no, 1, 0, 'C', true);
        $pdf->Cell(34, 7.5, pdf_text((string) $row['nim']), 1, 0, 'C', true);
        $pdf->Cell(68, 7.5, pdf_text(' ' . (string) $row['nama_lengkap']), 1, 0, 'L', true);
        $pdf->Cell(38, 7.5, pdf_text((string) $row['no_hp']), 1, 0, 'C', true);
        $pdf->Cell(38, 7.5, pdf_text($tglLahir), 1, 1, 'C', true);

        $no++;
    }
    mysqli_free_result($result);
} else {
    $pdf->SetFillColor(255, 255, 255);
    $pdf->SetTextColor(100, 116, 139);
    $pdf->Cell(190, 10, pdf_text('Tidak ada data mahasiswa yang tersedia.'), 1, 1, 'C', true);
}

$mode = (($_GET['mode'] ?? '') === 'download') ? 'D' : 'I';
$pdf->Output($mode, 'Laporan_Mahasiswa_A5.pdf');
exit;
