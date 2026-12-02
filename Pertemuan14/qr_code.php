<?php
/**
 * Generator QR Code murni berbasis PHP 8.3 dan GD (ISO/IEC 18004, Byte Mode, ECC Level M).
 * Menghasilkan file PNG valid ke direktori target tanpa ketergantungan ekstensi eksternal.
 */

if (!function_exists('generate_qr_png')) {
    /**
     * Membuat file PNG QR Code dari teks input dan menyimpannya ke $outputPath.
     */
    function generate_qr_png(string $text, string $outputPath, int $pixelPerModule = 6, int $quietZone = 4): bool
    {
        if (!function_exists('imagecreatetruecolor') || !function_exists('imagepng')) {
            return false;
        }

        $matrix = qr_encode_matrix($text);
        $size = count($matrix);
        $imgSize = ($size + 2 * $quietZone) * $pixelPerModule;

        $img = imagecreatetruecolor($imgSize, $imgSize);
        if ($img === false) {
            return false;
        }

        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);
        imagefilledrectangle($img, 0, 0, $imgSize - 1, $imgSize - 1, $white);

        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($matrix[$r][$c] === 1) {
                    $x1 = ($c + $quietZone) * $pixelPerModule;
                    $y1 = ($r + $quietZone) * $pixelPerModule;
                    imagefilledrectangle(
                        $img,
                        $x1,
                        $y1,
                        $x1 + $pixelPerModule - 1,
                        $y1 + $pixelPerModule - 1,
                        $black
                    );
                }
            }
        }

        $dir = dirname($outputPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $saved = imagepng($img, $outputPath);
        imagedestroy($img);

        return $saved;
    }

    /**
     * Menghasilkan matriks QR biner (0/1) untuk teks input menggunakan ECC Level M (Versi 1-10).
     *
     * @return array<int, array<int, int>>
     */
    function qr_encode_matrix(string $text): array
    {
        // Spesifikasi ECC Level M untuk Versi 1..10:
        // [totalDataCodewords, ecPerBlock, group1Blocks, group1Data, group2Blocks, group2Data, alignCenters, remainderBits]
        $specs = [
            1  => [16,  10, 1, 16, 0, 0, [],            0],
            2  => [28,  16, 1, 28, 0, 0, [6, 18],       7],
            3  => [44,  26, 1, 44, 0, 0, [6, 22],       7],
            4  => [64,  18, 2, 32, 0, 0, [6, 26],       7],
            5  => [86,  24, 2, 43, 0, 0, [6, 30],       7],
            6  => [108, 16, 4, 27, 0, 0, [6, 34],       7],
            7  => [124, 18, 4, 31, 0, 0, [6, 22, 38],   0],
            8  => [154, 22, 2, 38, 2, 39, [6, 24, 42],  0],
            9  => [182, 22, 3, 36, 2, 37, [6, 26, 46],  0],
            10 => [216, 26, 4, 43, 1, 44, [6, 28, 50],  0],
        ];

        $bytes = array_values(unpack('C*', $text) ?: []);
        $dataLen = count($bytes);

        $version = 10;
        foreach ($specs as $v => $cfg) {
            $charCountBits = $v <= 9 ? 8 : 16;
            $requiredBits = 4 + $charCountBits + ($dataLen * 8);
            if ($requiredBits <= $cfg[0] * 8) {
                $version = $v;
                break;
            }
        }

        $cfg = $specs[$version];
        $maxDataBytes = $cfg[0];
        $charCountBits = $version <= 9 ? 8 : 16;
        $maxPayloadBytes = intdiv($maxDataBytes * 8 - 4 - $charCountBits, 8);
        if ($dataLen > $maxPayloadBytes) {
            $bytes = array_slice($bytes, 0, $maxPayloadBytes);
            $dataLen = $maxPayloadBytes;
        }

        // Bangun bitstream mode Byte (0100)
        $bits = [];
        qr_push_bits($bits, 0b0100, 4);
        qr_push_bits($bits, $dataLen, $charCountBits);
        foreach ($bytes as $b) {
            qr_push_bits($bits, $b, 8);
        }

        $capacityBits = $maxDataBytes * 8;
        $terminator = min(4, $capacityBits - count($bits));
        qr_push_bits($bits, 0, $terminator);
        while ((count($bits) % 8) !== 0) {
            $bits[] = 0;
        }

        $dataCodewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $val = 0;
            for ($j = 0; $j < 8; $j++) {
                $val = ($val << 1) | $bits[$i + $j];
            }
            $dataCodewords[] = $val;
        }

        $padBytes = [0xEC, 0x11];
        $padIdx = 0;
        while (count($dataCodewords) < $maxDataBytes) {
            $dataCodewords[] = $padBytes[$padIdx % 2];
            $padIdx++;
        }

        // Bagi menjadi blok data & hitung Reed-Solomon EC codewords
        $ecLen = $cfg[1];
        $dataBlocks = [];
        $ecBlocks = [];
        $offset = 0;

        for ($b = 0; $b < $cfg[2]; $b++) {
            $block = array_slice($dataCodewords, $offset, $cfg[3]);
            $offset += $cfg[3];
            $dataBlocks[] = $block;
            $ecBlocks[] = qr_rs_compute($block, $ecLen);
        }
        for ($b = 0; $b < $cfg[4]; $b++) {
            $block = array_slice($dataCodewords, $offset, $cfg[5]);
            $offset += $cfg[5];
            $dataBlocks[] = $block;
            $ecBlocks[] = qr_rs_compute($block, $ecLen);
        }

        // Interleave data dan EC codewords
        $finalCodewords = [];
        $maxBlockData = max($cfg[3], $cfg[5]);
        for ($i = 0; $i < $maxBlockData; $i++) {
            foreach ($dataBlocks as $block) {
                if (isset($block[$i])) {
                    $finalCodewords[] = $block[$i];
                }
            }
        }
        for ($i = 0; $i < $ecLen; $i++) {
            foreach ($ecBlocks as $ec) {
                $finalCodewords[] = $ec[$i];
            }
        }

        $allBits = [];
        foreach ($finalCodewords as $cw) {
            qr_push_bits($allBits, $cw, 8);
        }
        for ($i = 0; $i < $cfg[7]; $i++) {
            $allBits[] = 0;
        }

        // Siapkan grid fungsi + data
        $size = 17 + 4 * $version;
        $modules = array_fill(0, $size, array_fill(0, $size, 0));
        $isFunction = array_fill(0, $size, array_fill(0, $size, false));

        qr_draw_function_patterns($modules, $isFunction, $version, $cfg[6]);
        qr_place_codewords($modules, $isFunction, $allBits);

        // Pilih mask terbaik berdasarkan penalti terendah
        $bestMask = 0;
        $bestPenalty = PHP_INT_MAX;
        $bestMatrix = $modules;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = qr_apply_mask($modules, $isFunction, $mask);
            qr_draw_format_bits($candidate, $mask);
            $penalty = qr_penalty_score($candidate);
            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $bestMask = $mask;
                $bestMatrix = $candidate;
            }
        }

        return $bestMatrix;
    }

    /**
     * Menambahkan $bitCount bit MSB-first ke array bit.
     *
     * @param array<int, int> $bits
     */
    function qr_push_bits(array &$bits, int $val, int $bitCount): void
    {
        for ($i = $bitCount - 1; $i >= 0; $i--) {
            $bits[] = ($val >> $i) & 1;
        }
    }

    /**
     * Menghitung Reed-Solomon error correction bytes pada GF(256) polinomial 0x11D.
     *
     * @param array<int, int> $data
     * @return array<int, int>
     */
    function qr_rs_compute(array $data, int $ecCount): array
    {
        $gen = [1];
        for ($i = 0; $i < $ecCount; $i++) {
            $root = qr_gf_pow2($i);
            $next = array_fill(0, count($gen) + 1, 0);
            for ($j = 0; $j < count($gen); $j++) {
                $next[$j] ^= $gen[$j];
                $next[$j + 1] ^= qr_gf_mul($gen[$j], $root);
            }
            $gen = $next;
        }

        $res = array_fill(0, $ecCount, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ $res[0];
            array_shift($res);
            $res[] = 0;
            for ($i = 0; $i < $ecCount; $i++) {
                $res[$i] ^= qr_gf_mul($gen[$i + 1], $factor);
            }
        }

        return $res;
    }

    function qr_gf_pow2(int $exp): int
    {
        $val = 1;
        for ($i = 0; $i < $exp; $i++) {
            $val <<= 1;
            if ($val >= 256) {
                $val ^= 0x11D;
            }
        }
        return $val;
    }

    function qr_gf_mul(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * 0x11D);
            if ((($y >> $i) & 1) !== 0) {
                $z ^= $x;
            }
        }
        return $z;
    }

    /**
     * Menggambar finder, timing, alignment, dark module, serta reserve area format & versi.
     *
     * @param array<int, array<int, int>> $modules
     * @param array<int, array<int, bool>> $isFunction
     * @param array<int, int> $alignCenters
     */
    function qr_draw_function_patterns(array &$modules, array &$isFunction, int $version, array $alignCenters): void
    {
        $size = count($modules);

        // Timing patterns
        for ($i = 0; $i < $size; $i++) {
            $bit = ($i % 2 === 0) ? 1 : 0;
            $modules[6][$i] = $bit;
            $isFunction[6][$i] = true;
            $modules[$i][6] = $bit;
            $isFunction[$i][6] = true;
        }

        // Finder patterns + separators
        qr_draw_finder($modules, $isFunction, 3, 3);
        qr_draw_finder($modules, $isFunction, $size - 4, 3);
        qr_draw_finder($modules, $isFunction, 3, $size - 4);

        // Alignment patterns
        $numAlign = count($alignCenters);
        for ($i = 0; $i < $numAlign; $i++) {
            for ($j = 0; $j < $numAlign; $j++) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $numAlign - 1) || ($i === $numAlign - 1 && $j === 0)) {
                    continue;
                }
                qr_draw_alignment($modules, $isFunction, $alignCenters[$i], $alignCenters[$j]);
            }
        }

        // Reserve format information areas
        for ($i = 0; $i <= 8; $i++) {
            if ($i !== 6) {
                $isFunction[8][$i] = true;
                $isFunction[$i][8] = true;
            }
        }
        for ($i = $size - 8; $i < $size; $i++) {
            $isFunction[8][$i] = true;
            $isFunction[$i][8] = true;
        }
        // Dark module
        $modules[$size - 8][8] = 1;
        $isFunction[$size - 8][8] = true;

        // Version information (untuk versi >= 7)
        if ($version >= 7) {
            $rem = $version;
            for ($i = 0; $i < 12; $i++) {
                $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
            }
            $bits = ($version << 12) | $rem;
            for ($i = 0; $i < 18; $i++) {
                $bit = ($bits >> $i) & 1;
                $a = $size - 11 + ($i % 3);
                $b = intdiv($i, 3);
                $modules[$a][$b] = $bit;
                $isFunction[$a][$b] = true;
                $modules[$b][$a] = $bit;
                $isFunction[$b][$a] = true;
            }
        }
    }

    function qr_draw_finder(array &$modules, array &$isFunction, int $cx, int $cy): void
    {
        $size = count($modules);
        for ($dy = -4; $dy <= 4; $dy++) {
            for ($dx = -4; $dx <= 4; $dx++) {
                $r = $cy + $dy;
                $c = $cx + $dx;
                if ($r < 0 || $r >= $size || $c < 0 || $c >= $size) {
                    continue;
                }
                $dist = max(abs($dx), abs($dy));
                $modules[$r][$c] = ($dist !== 2 && $dist !== 4) ? 1 : 0;
                $isFunction[$r][$c] = true;
            }
        }
    }

    function qr_draw_alignment(array &$modules, array &$isFunction, int $cx, int $cy): void
    {
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                $dist = max(abs($dx), abs($dy));
                $modules[$cy + $dy][$cx + $dx] = ($dist !== 1) ? 1 : 0;
                $isFunction[$cy + $dy][$cx + $dx] = true;
            }
        }
    }

    /**
     * Menempatkan bit codeword dalam pola zigzag standar QR Code.
     *
     * @param array<int, array<int, int>> $modules
     * @param array<int, array<int, bool>> $isFunction
     * @param array<int, int> $allBits
     */
    function qr_place_codewords(array &$modules, array $isFunction, array $allBits): void
    {
        $size = count($modules);
        $bitIdx = 0;
        $totalBits = count($allBits);

        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $size; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $upward = ((($right + 1) & 2) === 0);
                    $y = $upward ? ($size - 1 - $vert) : $vert;
                    if (!$isFunction[$y][$x] && $bitIdx < $totalBits) {
                        $modules[$y][$x] = $allBits[$bitIdx];
                        $bitIdx++;
                    }
                }
            }
        }
    }

    /**
     * Menerapkan pola mask 0..7 pada modul non-fungsi.
     *
     * @param array<int, array<int, int>> $modules
     * @param array<int, array<int, bool>> $isFunction
     * @return array<int, array<int, int>>
     */
    function qr_apply_mask(array $modules, array $isFunction, int $mask): array
    {
        $size = count($modules);
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($isFunction[$r][$c]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => (($r + $c) % 2) === 0,
                    1 => ($r % 2) === 0,
                    2 => ($c % 3) === 0,
                    3 => (($r + $c) % 3) === 0,
                    4 => ((intdiv($r, 2) + intdiv($c, 3)) % 2) === 0,
                    5 => (($r * $c) % 2 + ($r * $c) % 3) === 0,
                    6 => (((($r * $c) % 2) + (($r * $c) % 3)) % 2) === 0,
                    7 => (((($r + $c) % 2) + (($r * $c) % 3)) % 2) === 0,
                    default => false,
                };
                if ($invert) {
                    $modules[$r][$c] ^= 1;
                }
            }
        }
        return $modules;
    }

    /**
     * Mengisi 15-bit format information untuk ECC Level M (indikator 00) dan $mask.
     *
     * @param array<int, array<int, int>> $modules
     */
    function qr_draw_format_bits(array &$modules, int $mask): void
    {
        $size = count($modules);
        // ECC Level M = 00
        $data = (0b00 << 3) | $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;

        for ($i = 0; $i <= 5; $i++) {
            $modules[8][$i] = ($bits >> $i) & 1;
        }
        $modules[8][7] = ($bits >> 6) & 1;
        $modules[8][8] = ($bits >> 7) & 1;
        $modules[7][8] = ($bits >> 8) & 1;
        for ($i = 9; $i < 15; $i++) {
            $modules[14 - $i][8] = ($bits >> $i) & 1;
        }

        for ($i = 0; $i < 8; $i++) {
            $modules[$size - 1 - $i][8] = ($bits >> $i) & 1;
        }
        for ($i = 8; $i < 15; $i++) {
            $modules[8][$size - 15 + $i] = ($bits >> $i) & 1;
        }
        $modules[$size - 8][8] = 1;
    }

    /**
     * Menghitung skor penalti untuk pemilihan mask QR terbaik.
     *
     * @param array<int, array<int, int>> $modules
     */
    function qr_penalty_score(array $modules): int
    {
        $size = count($modules);
        $score = 0;

        // Penalti baris & kolom berurutan
        for ($r = 0; $r < $size; $r++) {
            $runColor = $modules[$r][0];
            $runLen = 1;
            for ($c = 1; $c < $size; $c++) {
                if ($modules[$r][$c] === $runColor) {
                    $runLen++;
                } else {
                    if ($runLen >= 5) {
                        $score += 3 + ($runLen - 5);
                    }
                    $runColor = $modules[$r][$c];
                    $runLen = 1;
                }
            }
            if ($runLen >= 5) {
                $score += 3 + ($runLen - 5);
            }
        }

        for ($c = 0; $c < $size; $c++) {
            $runColor = $modules[0][$c];
            $runLen = 1;
            for ($r = 1; $r < $size; $r++) {
                if ($modules[$r][$c] === $runColor) {
                    $runLen++;
                } else {
                    if ($runLen >= 5) {
                        $score += 3 + ($runLen - 5);
                    }
                    $runColor = $modules[$r][$c];
                    $runLen = 1;
                }
            }
            if ($runLen >= 5) {
                $score += 3 + ($runLen - 5);
            }
        }

        // Penalti blok 2x2
        for ($r = 0; $r < $size - 1; $r++) {
            for ($c = 0; $c < $size - 1; $c++) {
                $v = $modules[$r][$c];
                if ($v === $modules[$r][$c + 1] && $v === $modules[$r + 1][$c] && $v === $modules[$r + 1][$c + 1]) {
                    $score += 3;
                }
            }
        }

        return $score;
    }
}
