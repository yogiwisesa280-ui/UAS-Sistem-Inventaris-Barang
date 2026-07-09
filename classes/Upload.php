<?php
/**
 * Class Upload
 * Menghandle upload foto barang dengan validasi ketat (mitigasi upload file berbahaya)
 */
class Upload
{
    private array $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
    private array $allowedExt  = ['jpg', 'jpeg', 'png', 'webp'];
    private int $maxSize = 2 * 1024 * 1024; // 2MB

    /**
     * @return array{success:bool, filename?:string, message?:string}
     */
    public function handle(array $file): array
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            return ['success' => false, 'message' => 'Parameter upload tidak valid.'];
        }

        if ($file['error'] === UPLOAD_ERR_NO_FILE) {
            return ['success' => false, 'message' => 'no_file']; // penanda: tidak ada file diupload
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'Terjadi kesalahan saat upload.'];
        }

        if ($file['size'] > $this->maxSize) {
            return ['success' => false, 'message' => 'Ukuran file maksimal 2MB.'];
        }

        // Validasi tipe file sebenarnya (bukan hanya dari nama file) -> cegah spoofing
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!in_array($mime, $this->allowedMime, true)) {
            return ['success' => false, 'message' => 'Tipe file tidak diizinkan. Gunakan JPG, PNG, atau WEBP.'];
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $this->allowedExt, true)) {
            return ['success' => false, 'message' => 'Ekstensi file tidak diizinkan.'];
        }

        // Pastikan benar-benar gambar
        if (@getimagesize($file['tmp_name']) === false) {
            return ['success' => false, 'message' => 'File bukan gambar yang valid.'];
        }

        if (!is_dir(UPLOAD_PATH)) {
            mkdir(UPLOAD_PATH, 0755, true);
        }

        // Nama file acak -> cegah overwrite & path traversal
        $newName = bin2hex(random_bytes(16)) . '.' . $ext;
        $destination = UPLOAD_PATH . $newName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            return ['success' => false, 'message' => 'Gagal menyimpan file.'];
        }

        return ['success' => true, 'filename' => $newName];
    }

    public function delete(?string $filename): void
    {
        if ($filename && is_file(UPLOAD_PATH . $filename)) {
            @unlink(UPLOAD_PATH . $filename);
        }
    }
}
