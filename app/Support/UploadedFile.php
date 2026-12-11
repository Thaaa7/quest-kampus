<?php

namespace App\Support;

class UploadedFile
{
    public function __construct(private array $file) {}

    public function isValid(): bool
    {
        return $this->file['error'] === UPLOAD_ERR_OK && is_uploaded_file($this->file['tmp_name']);
    }

    /** Ukuran dalam kilobyte. */
    public function sizeKb(): float
    {
        return $this->file['size'] / 1024;
    }

    /** Tipe MIME dari isi file, bukan dari nama file. */
    public function mime(): string
    {
        return (string) (new \finfo(FILEINFO_MIME_TYPE))->file($this->file['tmp_name']);
    }

    public function contents(): string
    {
        return (string) file_get_contents($this->file['tmp_name']);
    }

    /** Nama acak 40 karakter + ekstensi menurut isi file. */
    public function hashName(): string
    {
        $ext = match ($this->mime()) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'bin',
        };

        return bin2hex(random_bytes(20)).'.'.$ext;
    }
}
