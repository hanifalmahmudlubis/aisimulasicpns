<?php

namespace App\Services\Questions;

use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use Throwable;
use ZipArchive;

/** Format Excel untuk impor soal: templat dan pembacaannya. */
class QuestionSheet
{
    private const MAX_UNZIPPED_BYTES = 50 * 1024 * 1024;

    private const MAX_COLUMNS = 50;

    public const LETTERS = ['a', 'b', 'c', 'd', 'e'];

    private const REQUIRED = [
        'kode_subtes', 'kode_submateri', 'kesulitan', 'soal', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'pembahasan', 'sumber', 'lisensi',
    ];

    private const COLUMNS = [
        'kode_subtes', 'kode_submateri', 'kesulitan', 'tahun_pola', 'soal', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'kunci',
        'bobot_a', 'bobot_b', 'bobot_c', 'bobot_d', 'bobot_e', 'pembahasan', 'sumber', 'lisensi',
    ];

    private const EXAMPLES = [
        ['TIU', 'berhitung', 'mudah', '', 'Hasil dari 15 × 4 + 20 adalah ...', '60', '70', '80', '90', '100', 'C',
            '', '', '', '', '', 'Kerjakan perkalian lebih dulu: 15 × 4 = 60, lalu 60 + 20 = 80.', 'Tim penyusun', 'Milik platform'],
        ['TKP', 'pelayanan-publik', 'sedang', '', 'Seorang warga lanjut usia kesulitan mengisi formulir di loket Anda saat antrean panjang. Sikap Anda ...',
            'Mendampingi warga tersebut mengisi formulir sambil meminta rekan membantu antrean',
            'Menunjukkan contoh pengisian lalu melayani warga berikutnya',
            'Memintanya menunggu sampai antrean berkurang',
            'Memintanya datang kembali bersama keluarga',
            'Mengembalikan formulir karena belum lengkap', '',
            5, 4, 3, 2, 1, 'Pelayanan terbaik membantu kebutuhan warga tanpa mengorbankan antrean.', 'Tim penyusun', 'Milik platform'],
    ];

    public function writeTemplate(string $target): void
    {
        // Format teks mencegah Excel mengubah "1/2" menjadi tanggal saat baris contoh ditimpa.
        $text = (new Style)->setFormat('@');

        $writer = new Writer;
        $writer->openToFile($target);
        $writer->addRow(Row::fromValues(self::COLUMNS, (new Style)->setFontBold()));
        foreach (self::EXAMPLES as $row) {
            $writer->addRow(Row::fromValues($row, $text));
        }
        $writer->close();
    }

    /**
     * Baris berisi dari lembar pertama. Baris kosong dilewati, nomor barisnya tetap nomor baris Excel.
     *
     * @return array<int, array<string, mixed>> [nomor baris => [kolom => nilai mentah]]
     *
     * @throws RuntimeException dengan pesan untuk pengguna
     */
    public function read(string $path, int $maxRows): array
    {
        $options = new Options;
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
        $reader = new Reader($options);
        $rows = [];
        $tooMany = false;

        try {
            $this->assertReasonableSize($path);
            $reader->open($path);
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $number => $row) {
                    $values = array_map($this->valueOf(...), array_slice($row->getCells(), 0, self::MAX_COLUMNS));
                    if (array_filter($values, fn ($value) => $value !== null) !== []) {
                        $rows[$number] = $values;
                    }
                    // Nomor baris juga dibatasi: satu sel di baris dua miliar membuat pembaca mengulang dua miliar baris kosong.
                    if ($tooMany = count($rows) > $maxRows + 1 || $number > $maxRows + 1000) {
                        break;
                    }
                }
                break;
            }
        } catch (Throwable) {
            throw new RuntimeException('Berkas tidak bisa dibaca. Simpan ulang sebagai Excel (.xlsx) lalu unggah lagi.');
        } finally {
            $reader->close();
        }

        if ($tooMany) {
            throw new RuntimeException("Maksimal $maxRows baris per berkas. Bagi menjadi beberapa berkas.");
        }

        return $this->named($rows);
    }

    /** Berkas 5 MB bisa mengembang menjadi beberapa GB saat dibuka. */
    private function assertReasonableSize(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('Bukan berkas xlsx.');
        }
        $size = array_sum(array_map(fn (int $i) => $zip->statIndex($i)['size'], $zip->numFiles ? range(0, $zip->numFiles - 1) : []));
        $zip->close();

        if ($size > self::MAX_UNZIPPED_BYTES) {
            throw new RuntimeException('Isi berkas terlalu besar.');
        }
    }

    /** Teks sebuah sel, atau null bila kosong. */
    public static function text(array $row, string $column): ?string
    {
        $value = $row[$column] ?? null;

        // "1/2" yang diketik di sel biasa tersimpan sebagai tanggal; isi aslinya sudah hilang.
        if ($value !== null && (! is_scalar($value) || is_bool($value))) {
            throw ValidationException::withMessages([$column => "Kolom $column terbaca sebagai tanggal atau nilai logika. Ubah format selnya menjadi Teks lalu ketik ulang."]);
        }

        return match (true) {
            is_float($value) => str_replace('.', ',', (string) $value),
            $value === null => null,
            default => (string) $value,
        };
    }

    private function valueOf(Cell $cell): mixed
    {
        $value = $cell instanceof FormulaCell ? $cell->getComputedValue() : $cell->getValue();

        if (is_string($value)) {
            // Karakter kendali ditolak PostgreSQL atau merusak tampilan.
            $value = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', str_replace("\u{00A0}", ' ', $value)));
        }

        return $value === '' ? null : $value;
    }

    private function named(array $rows): array
    {
        $first = array_key_first($rows);
        $header = array_map(fn ($name) => is_string($name) ? mb_strtolower($name) : '', $rows[$first] ?? []);
        if ($missing = array_diff(self::REQUIRED, $header)) {
            throw new RuntimeException('Kolom tidak ditemukan: '.implode(', ', $missing).'. Gunakan templat yang disediakan.');
        }
        unset($rows[$first]);

        return array_map(fn ($row) => array_combine($header, array_map(fn ($column) => $row[$column] ?? null, array_keys($header))), $rows);
    }
}
