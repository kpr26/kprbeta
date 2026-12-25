<?php

namespace App\Services\Billing;

/**
 * Pure-PHP Streaming ZIP writer (PKZIP v2.0 dengan Data Descriptor 0x0808 & UTF-8).
 * Menulis langsung ke output stream HTTP tanpa membuat file ZIP sementara di disk server,
 * dan menjaga penggunaan memori tetap minimal (mengirim file gambar besar per chunk 64 KB).
 */
class StreamingZipWriter
{
    /** @var callable(string):void */
    private $writer;

    /** @var array<int, array<string, mixed>> */
    private array $entries = [];

    private int $bytesWritten = 0;

    private bool $finished = false;

    public function __construct(?callable $writer = null)
    {
        $this->writer = $writer ?? static function (string $chunk): void {
            echo $chunk;
        };
    }

    /**
     * Tambahkan entri dari konten string di memori (misal PDF per unit, CSV, README).
     */
    public function addFromString(string $archivePath, string $data, bool $compress = true, ?int $timestamp = null): void
    {
        $name = $this->normalizeEntryName($archivePath);
        $dos  = $this->dosDateTime($timestamp ?? time());

        $canDeflate = $compress && function_exists('deflate_init');
        $method = $canDeflate ? 8 : 0;

        $this->writeLocalHeader($name, $method, $dos['time'], $dos['date']);

        $offset   = $this->entries[array_key_last($this->entries)]['offset'];
        $crcCtx   = hash_init('crc32b');
        $origSize = strlen($data);
        $compSize = 0;

        hash_update($crcCtx, $data);

        if ($canDeflate) {
            $deflate = deflate_init(ZLIB_ENCODING_RAW, ['level' => 6]);
            if ($deflate !== false) {
                $compressed = deflate_add($deflate, $data, ZLIB_FINISH);
                if ($compressed !== false) {
                    $compSize = strlen($compressed);
                    $this->write($compressed);
                } else {
                    // Fallback aman jika deflate_add gagal: tulis tanpa kompresi? Header sudah terkirim method 8,
                    // jadi pastikan stream deflate kosong selalu valid.
                    $compSize = 0;
                }
            }
        } else {
            $compSize = $origSize;
            $this->write($data);
        }

        $crc = (int) hexdec(hash_final($crcCtx));
        $this->finalizeEntry($offset, $name, $method, $dos['time'], $dos['date'], $crc, $compSize, $origSize);
    }

    /**
     * Tambahkan entri langsung dari file di disk secara streaming per chunk 64 KB.
     * File foto (JPEG/PNG/WebP) sudah terkompresi sehingga default menggunakan STORE (method 0)
     * agar sangat cepat dan hemat CPU.
     */
    public function addFromFile(string $archivePath, string $filePath, bool $compress = false): bool
    {
        if (! is_file($filePath) || ! is_readable($filePath)) {
            return false;
        }

        $handle = @fopen($filePath, 'rb');
        if (! $handle) {
            return false;
        }

        $mtime = @filemtime($filePath) ?: time();
        $name  = $this->normalizeEntryName($archivePath);
        $dos   = $this->dosDateTime($mtime);

        $canDeflate = $compress && function_exists('deflate_init');
        $deflate    = $canDeflate ? deflate_init(ZLIB_ENCODING_RAW, ['level' => 6]) : false;
        $method     = ($deflate !== false) ? 8 : 0;

        $this->writeLocalHeader($name, $method, $dos['time'], $dos['date']);
        $offset = $this->entries[array_key_last($this->entries)]['offset'];

        $crcCtx   = hash_init('crc32b');
        $origSize = 0;
        $compSize = 0;

        try {
            while (! feof($handle)) {
                $chunk = fread($handle, 65536);
                if ($chunk === false || $chunk === '') {
                    break;
                }

                $origSize += strlen($chunk);
                hash_update($crcCtx, $chunk);

                if ($deflate !== false) {
                    $out = deflate_add($deflate, $chunk, ZLIB_NO_FLUSH);
                    if ($out !== false && $out !== '') {
                        $compSize += strlen($out);
                        $this->write($out);
                    }
                } else {
                    $compSize += strlen($chunk);
                    $this->write($chunk);
                }
            }

            if ($deflate !== false) {
                $tail = deflate_add($deflate, '', ZLIB_FINISH);
                if ($tail !== false && $tail !== '') {
                    $compSize += strlen($tail);
                    $this->write($tail);
                }
            }
        } finally {
            fclose($handle);
        }

        $crc = (int) hexdec(hash_final($crcCtx));
        $this->finalizeEntry($offset, $name, $method, $dos['time'], $dos['date'], $crc, $compSize, $origSize);

        return true;
    }

    /**
     * Tulis Central Directory dan End of Central Directory untuk menutup arsip ZIP.
     */
    public function finish(): void
    {
        if ($this->finished) {
            return;
        }
        $this->finished = true;

        $cdOffset = $this->bytesWritten;
        $cdSize   = 0;

        foreach ($this->entries as $entry) {
            $name   = $entry['name'];
            $record = pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50,           // Central file header signature
                0x031E,               // Version made by (Unix, PKZIP 3.0)
                20,                   // Version needed to extract (2.0)
                0x0808,               // Flags (Data Descriptor + UTF-8)
                $entry['method'],     // Compression method
                $entry['time'],       // Mod time
                $entry['date'],       // Mod date
                $entry['crc'],        // CRC-32
                $entry['compSize'],   // Compressed size
                $entry['origSize'],   // Uncompressed size
                strlen($name),        // File name length
                0,                    // Extra field length
                0,                    // File comment length
                0,                    // Disk number start
                0,                    // Internal file attributes
                0100644 << 16,        // External file attributes
                $entry['offset']      // Relative offset of local header
            ) . $name;

            $cdSize += strlen($record);
            $this->write($record);
        }

        $count = count($this->entries);
        $eocd  = pack(
            'VvvvvVVv',
            0x06054b50, // End of central dir signature
            0,          // Number of this disk
            0,          // Disk where central dir starts
            $count,     // Total entries on this disk
            $count,     // Total entries
            $cdSize,    // Size of central directory
            $cdOffset,  // Offset of start of central directory
            0           // Comment length
        );

        $this->write($eocd);
    }

    private function writeLocalHeader(string $name, int $method, int $dosTime, int $dosDate): void
    {
        $offset = $this->bytesWritten;
        $this->entries[] = ['offset' => $offset];

        $header = pack(
            'VvvvvvVVVvv',
            0x04034b50,     // Local file header signature
            20,             // Version needed to extract (2.0)
            0x0808,         // Flags (bit 3: data descriptor, bit 11: UTF-8 filename)
            $method,        // Compression method
            $dosTime,       // Mod time
            $dosDate,       // Mod date
            0,              // CRC-32 (diisi pada data descriptor)
            0,              // Compressed size (diisi pada data descriptor)
            0,              // Uncompressed size (diisi pada data descriptor)
            strlen($name),  // File name length
            0               // Extra field length
        ) . $name;

        $this->write($header);
    }

    private function finalizeEntry(
        int $offset,
        string $name,
        int $method,
        int $dosTime,
        int $dosDate,
        int $crc,
        int $compSize,
        int $origSize
    ): void {
        $descriptor = pack(
            'VVVV',
            0x08074b50, // Data descriptor signature
            $crc,
            $compSize,
            $origSize
        );
        $this->write($descriptor);

        $idx = array_key_last($this->entries);
        $this->entries[$idx] = [
            'name'     => $name,
            'method'   => $method,
            'time'     => $dosTime,
            'date'     => $dosDate,
            'crc'      => $crc,
            'compSize' => $compSize,
            'origSize' => $origSize,
            'offset'   => $offset,
        ];
    }

    private function write(string $bytes): void
    {
        if ($bytes === '') {
            return;
        }
        $this->bytesWritten += strlen($bytes);
        ($this->writer)($bytes);
    }

    private function normalizeEntryName(string $path): string
    {
        $clean = str_replace('\\', '/', $path);
        return ltrim($clean, '/');
    }

    /**
     * @return array{time: int, date: int}
     */
    private function dosDateTime(int $timestamp): array
    {
        $dt = getdate($timestamp);
        if (($dt['year'] ?? 1980) < 1980) {
            return ['time' => 0, 'date' => (1 << 5) | 1];
        }

        $dosTime = (($dt['hours'] & 0x1F) << 11)
            | (($dt['minutes'] & 0x3F) << 5)
            | ((int) floor($dt['seconds'] / 2) & 0x1F);

        $dosDate = ((($dt['year'] - 1980) & 0x7F) << 9)
            | (($dt['mon'] & 0x0F) << 5)
            | ($dt['mday'] & 0x1F);

        return ['time' => $dosTime, 'date' => $dosDate];
    }
}
