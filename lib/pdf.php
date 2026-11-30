<?php
declare(strict_types=1);

/**
 * Generator PDF 1.4 murni PHP (tanpa library eksternal) untuk Bukti Pendaftaran Yudisium Digital.
 */
function pdf_esc(string $s): string {
  $s = preg_replace('/[^\x20-\x7E]/', ' ', $s) ?? '';
  return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);
}

function output_bukti_pdf(array $data): never {
  $no = (string)($data['no'] ?? '-');
  $nim = (string)($data['nim'] ?? '-');
  $nama = (string)($data['nama'] ?? '-');
  $prodi = (string)($data['prodi'] ?? '-');
  $wave = (string)($data['wave'] ?? '-');
  $submitted = (string)($data['submitted'] ?? '-');
  $status = (string)($data['status'] ?? '-');
  $jadwal = trim((string)($data['jadwal'] ?? ''));

  $lines = [];
  // Institutional header bar
  $lines[] = '0.114 0.310 0.569 rg 48 742 499 54 re f';
  $lines[] = 'BT /F2 13 Tf 1 1 1 rg 64 774 Td (' . pdf_esc('SISTEM PENDAFTARAN YUDISIUM TERPADU (SISRI)') . ') Tj ET';
  $lines[] = 'BT /F1 10 Tf 1 1 1 rg 64 756 Td (' . pdf_esc('Fakultas Teknik, Universitas Trunodjoyo Madura') . ') Tj ET';

  // Document title
  $lines[] = 'BT /F2 15 Tf 0.06 0.09 0.16 rg 48 708 Td (' . pdf_esc('BUKTI PENDAFTARAN YUDISIUM (DIGITAL)') . ') Tj ET';
  $lines[] = '0.80 0.84 0.88 RG 1 w 48 696 m 547 696 l S';

  // Key-value rows
  $rows = [
    ['No. Pendaftaran', $no],
    ['NIM / Nama', $nim . ' / ' . $nama],
    ['Program Studi', $prodi],
    ['Gelombang', $wave],
    ['Waktu Pengiriman', $submitted],
    ['Status Pendaftaran', $status],
  ];
  if ($jadwal !== '') {
    $rows[] = ['Jadwal Yudisium', substr($jadwal, 0, 72)];
  }

  $y = 666;
  foreach ($rows as [$k, $v]) {
    $lines[] = 'BT /F2 10 Tf 0.35 0.40 0.48 rg 48 ' . $y . ' Td (' . pdf_esc($k) . ') Tj ET';
    $lines[] = 'BT /F1 11 Tf 0.06 0.09 0.16 rg 200 ' . $y . ' Td (' . pdf_esc($v) . ') Tj ET';
    $y -= 10;
    $lines[] = '0.90 0.92 0.94 RG 0.6 w 48 ' . $y . ' m 547 ' . $y . ' l S';
    $y -= 20;
  }

  // Verification box
  $boxTop = $y - 12;
  $lines[] = '0.95 0.97 0.99 rg 48 ' . ($boxTop - 58) . ' 499 58 re f';
  $lines[] = '0.75 0.83 0.92 RG 0.8 w 48 ' . ($boxTop - 58) . ' 499 58 re S';
  $lines[] = 'BT /F2 9.5 Tf 0.11 0.31 0.57 rg 62 ' . ($boxTop - 22) . ' Td (' . pdf_esc('Keterangan Sah Digital:') . ') Tj ET';
  $lines[] = 'BT /F1 9 Tf 0.20 0.25 0.33 rg 62 ' . ($boxTop - 38) . ' Td (' . pdf_esc('Dokumen ini diterbitkan otomatis oleh sistem setelah verifikasi unit terkait.') . ') Tj ET';
  $lines[] = 'BT /F1 9 Tf 0.20 0.25 0.33 rg 62 ' . ($boxTop - 50) . ' Td (' . pdf_esc('Tidak diperlukan pencetakan berkas fisik maupun surat bebas tanggungan kertas.') . ') Tj ET';

  // Footer
  $lines[] = '0.85 0.87 0.90 RG 0.6 w 48 64 m 547 64 l S';
  $lines[] = 'BT /F1 8.5 Tf 0.42 0.47 0.54 rg 48 48 Td (' . pdf_esc('Dicetak/diunduh pada: ' . date('Y-m-d H:i') . ' WIB | SISRI FT UTM') . ') Tj ET';

  $stream = implode("\n", $lines) . "\n";

  $objs = [];
  $objs[1] = "<< /Type /Catalog /Pages 2 0 R >>";
  $objs[2] = "<< /Type /Pages /Kids [3 0 R] /Count 1 >>";
  $objs[3] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >>";
  $objs[4] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream";
  $objs[5] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
  $objs[6] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";

  $pdf = "%PDF-1.4\n";
  $offsets = [0];
  foreach ($objs as $num => $body) {
    $offsets[$num] = strlen($pdf);
    $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
  }
  $xrefPos = strlen($pdf);
  $pdf .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
  for ($i = 1; $i <= count($objs); $i++) {
    $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
  }
  $pdf .= "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefPos . "\n%%EOF";

  $safeNim = preg_replace('/[^A-Za-z0-9_-]/', '_', $nim);
  header('Content-Type: application/pdf');
  header('Content-Disposition: attachment; filename="bukti-yudisium-' . $safeNim . '.pdf"');
  header('Content-Length: ' . strlen($pdf));
  echo $pdf;
  exit;
}
