<?php

namespace App\Services\Backup;

use RuntimeException;
use ZipArchive;

/**
 * Writes a ZIP archive without depending on the zip extension.
 *
 * The extension is used when it is there; otherwise this falls back to a
 * store-only writer (no compression), which is enough for a backup of images
 * and a SQL file and keeps the button working on any PHP build.
 */
class ZipWriter
{
    private ?ZipArchive $archive = null;

    /** @var resource|null */
    private $handle = null;

    /** @var array<int, array{name: string, crc: int, size: int, offset: int, time: int, date: int}> */
    private array $entries = [];

    public function __construct(private string $path)
    {
        if (class_exists(ZipArchive::class)) {
            $this->archive = new ZipArchive();

            if ($this->archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Could not create the backup archive.');
            }

            return;
        }

        $handle = fopen($path, 'wb');

        if ($handle === false) {
            throw new RuntimeException('Could not create the backup archive.');
        }

        $this->handle = $handle;
    }

    public function addString(string $name, string $contents): void
    {
        $name = $this->cleanName($name);

        if ($this->archive !== null) {
            $this->archive->addFromString($name, $contents);

            return;
        }

        $this->writeEntry($name, $contents);
    }

    public function addFile(string $name, string $file): void
    {
        $name = $this->cleanName($name);

        if ($this->archive !== null) {
            if (! $this->archive->addFile($file, $name)) {
                throw new RuntimeException("Could not add {$name} to the backup archive.");
            }

            return;
        }

        $contents = file_get_contents($file);

        if ($contents === false) {
            throw new RuntimeException("Could not read {$name} for the backup archive.");
        }

        $this->writeEntry($name, $contents);
    }

    public function finish(): void
    {
        if ($this->archive !== null) {
            $this->archive->close();
            $this->archive = null;

            return;
        }

        if ($this->handle === null) {
            return;
        }

        $directory = '';

        foreach ($this->entries as $entry) {
            $directory .= "PK\x01\x02"
                .pack('v', 20)          // version made by
                .pack('v', 20)          // version needed
                .pack('v', 0x0800)      // UTF-8 file names
                .pack('v', 0)           // stored, no compression
                .pack('v', $entry['time'])
                .pack('v', $entry['date'])
                .pack('V', $entry['crc'])
                .pack('V', $entry['size'])
                .pack('V', $entry['size'])
                .pack('v', strlen($entry['name']))
                .pack('v', 0)           // extra field length
                .pack('v', 0)           // comment length
                .pack('v', 0)           // disk number
                .pack('v', 0)           // internal attributes
                .pack('V', 32)          // external attributes (archive)
                .pack('V', $entry['offset'])
                .$entry['name'];
        }

        $offset = ftell($this->handle);
        fwrite($this->handle, $directory);
        fwrite($this->handle, "PK\x05\x06"
            .pack('v', 0)
            .pack('v', 0)
            .pack('v', count($this->entries))
            .pack('v', count($this->entries))
            .pack('V', strlen($directory))
            .pack('V', $offset)
            .pack('v', 0));
        fclose($this->handle);
        $this->handle = null;
    }

    private function writeEntry(string $name, string $contents): void
    {
        $now = getdate();
        $time = ($now['hours'] << 11) | ($now['minutes'] << 5) | intdiv($now['seconds'], 2);
        $date = (($now['year'] - 1980) << 9) | ($now['mon'] << 5) | $now['mday'];
        $size = strlen($contents);
        $crc = crc32($contents);
        $offset = ftell($this->handle);

        fwrite($this->handle, "PK\x03\x04"
            .pack('v', 20)          // version needed
            .pack('v', 0x0800)      // UTF-8 file names
            .pack('v', 0)           // stored, no compression
            .pack('v', $time)
            .pack('v', $date)
            .pack('V', $crc)
            .pack('V', $size)
            .pack('V', $size)
            .pack('v', strlen($name))
            .pack('v', 0)           // extra field length
            .$name);
        fwrite($this->handle, $contents);

        $this->entries[] = ['name' => $name, 'crc' => $crc, 'size' => $size, 'offset' => $offset, 'time' => $time, 'date' => $date];
    }

    private function cleanName(string $name): string
    {
        return ltrim(str_replace('\\', '/', $name), '/');
    }
}
