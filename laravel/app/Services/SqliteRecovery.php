<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;

/**
 * Disposable SQLite recovery rehearsal only. Never a production MySQL backup.
 * The private directory is not a public disk and archives use a separate key.
 */
final class SqliteRecovery
{
    private const MAGIC = "ACAD-SQLITE-1\n";
    private const CHUNK = 65536;

    public function backup(string $name): void
    {
        $this->guard();
        $dir = $this->directory();
        $target = $this->path($dir, $name, '.acbackup');
        $this->assertAbsent($target);
        $connection = DB::connection();
        $source = $connection->getDatabaseName();
        if ($source === ':memory:' || ! is_file($source) || ! is_readable($source)) {
            throw new RuntimeException('A disposable file-backed SQLite database is required.');
        }
        $snapshot = $this->temporary($dir);
        $encrypted = null;
        try {
            $encrypted = $this->temporary($dir);
            // SQLite generates a consistent snapshot even in WAL mode, rather than
            // copying a potentially inconsistent live database file.
            $connection->getPdo()->exec('VACUUM INTO '.$connection->getPdo()->quote($snapshot));
            $this->checkDatabase($snapshot);
            $this->encrypt($snapshot, $encrypted);
            $this->publish($encrypted, $target);
        } finally {
            @unlink($snapshot);
            if ($encrypted !== null) {
                @unlink($encrypted);
            }
        }
    }

    public function restore(string $archive, string $name): void
    {
        $this->guard();
        $dir = $this->directory();
        $source = $this->path($dir, $archive, '.acbackup');
        $target = $this->path($dir, $name, '.sqlite');
        if (! is_file($source) || is_link($source)) {
            throw new RuntimeException('Archive not found.');
        }
        $this->assertAbsent($target);
        $temp = $this->temporary($dir);
        try {
            $this->decrypt($source, $temp);
            $this->checkDatabase($temp);
            $this->publish($temp, $target);
        } finally {
            @unlink($temp);
        }
    }

    public function verify(string $archive): void
    {
        $this->guard();
        $dir = $this->directory();
        $source = $this->path($dir, $archive, '.acbackup');
        if (! is_file($source) || is_link($source)) {
            throw new RuntimeException('Archive not found.');
        }
        $temp = $this->temporary($dir);
        try {
            $this->decrypt($source, $temp);
            $this->checkDatabase($temp);
        } finally {
            @unlink($temp);
        }
    }

    private function guard(): void
    {
        if (! in_array(config('app.env'), ['local', 'testing', 'staging'], true)
            || ! in_array(app()->environment(), ['local', 'testing', 'staging'], true)
            || DB::connection()->getDriverName() !== 'sqlite') {
            throw new RuntimeException('Disposable SQLite environments only.');
        }
        $this->key();
    }

    private function key(): string
    {
        $encoded = config('academics_recovery.key');
        $key = is_string($encoded) && str_starts_with($encoded, 'base64:')
            ? base64_decode(substr($encoded, 7), true) : false;
        $appKey = config('app.key');
        $appKey = is_string($appKey) && str_starts_with($appKey, 'base64:')
            ? base64_decode(substr($appKey, 7), true) : $appKey;
        if (! extension_loaded('sodium') || $key === false
            || strlen($key) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES
            || (is_string($appKey) && hash_equals($appKey, $key))) {
            throw new RuntimeException('A dedicated 32-byte base64 recovery key is required.');
        }
        return $key;
    }

    private function directory(): string
    {
        $storage = realpath(storage_path());
        $public = realpath(public_path());
        if ($storage === false || ($public !== false && ($storage === $public || str_starts_with($storage, $public.DIRECTORY_SEPARATOR)))) {
            throw new RuntimeException('Private storage is unavailable.');
        }
        // Refuse redirected paths, including symlinked parents that could point
        // into public storage. The only permitted restore destination is here.
        $dir = $storage;
        foreach (['app', 'private', 'academics-recovery'] as $segment) {
            $dir .= DIRECTORY_SEPARATOR.$segment;
            if (is_link($dir) || (! is_dir($dir) && ! @mkdir($dir, 0700))) {
                throw new RuntimeException('Private recovery directory unavailable.');
            }
        }
        if (! @chmod($dir, 0700)) {
            throw new RuntimeException('Could not protect recovery directory.');
        }
        return $dir;
    }

    private function path(string $dir, string $name, string $extension): string
    {
        if (! preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_-]{0,79}\z/D', $name)) {
            throw new RuntimeException('Use a simple unique recovery name, not a path.');
        }
        return $dir.DIRECTORY_SEPARATOR.$name.$extension;
    }

    private function assertAbsent(string $path): void
    {
        if (file_exists($path) || is_link($path)) {
            throw new RuntimeException('Recovery target already exists.');
        }
    }

    private function temporary(string $dir): string
    {
        $path = tempnam($dir, '.recovery-');
        if ($path === false || dirname($path) !== $dir || ! @chmod($path, 0600)) {
            if (is_string($path)) {
                @unlink($path);
            }
            throw new RuntimeException('Private temporary file unavailable.');
        }
        return $path;
    }

    private function publish(string $temp, string $target): void
    {
        // An exclusive hard link publishes only a fully checked file, never
        // overwrites an existing path, even if another process wins the race.
        if (! @link($temp, $target)) {
            throw new RuntimeException('Could not publish new recovery file; no target overwritten.');
        }
    }

    private function checkDatabase(string $path): void
    {
        $db = new PDO('sqlite:'.$path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $db->exec('PRAGMA query_only = ON');
        if ($db->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
            throw new RuntimeException('SQLite integrity check failed.');
        }
        foreach (['migrations', 'schools', 'users'] as $table) {
            $statement = $db->prepare("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = ?");
            $statement->execute([$table]);
            if ((int) $statement->fetchColumn() !== 1) {
                throw new RuntimeException('Not an Academics Laravel database.');
            }
        }
        $db = null;
    }

    private function encrypt(string $source, string $target): void
    {
        [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($this->key());
        $this->withFiles($source, $target, function ($in, $out) use ($state, $header) {
            $this->write($out, self::MAGIC.$header);
            while (! feof($in)) {
                $plain = fread($in, self::CHUNK);
                if ($plain === false || ($plain === '' && ! feof($in))) {
                    throw new RuntimeException('Snapshot read failed.');
                }
                if ($plain !== '') {
                    $cipher = sodium_crypto_secretstream_xchacha20poly1305_push($state, $plain);
                    $this->write($out, pack('N', strlen($cipher)).$cipher);
                }
            }
            $final = sodium_crypto_secretstream_xchacha20poly1305_push($state, '', '', SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL);
            $this->write($out, pack('N', strlen($final)).$final);
        });
    }

    private function decrypt(string $source, string $target): void
    {
        $this->withFiles($source, $target, function ($in, $out) {
            if ($this->read($in, strlen(self::MAGIC)) !== self::MAGIC) {
                throw new RuntimeException('Invalid archive format.');
            }
            $header = $this->read($in, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
            $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($header, $this->key());
            $overhead = SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES;
            while (true) {
                $size = unpack('N', $this->read($in, 4))[1];
                if ($size < $overhead || $size > self::CHUNK + $overhead) {
                    throw new RuntimeException('Invalid encrypted record size.');
                }
                $decoded = sodium_crypto_secretstream_xchacha20poly1305_pull($state, $this->read($in, $size));
                if ($decoded === false) {
                    throw new RuntimeException('Archive authentication failed.');
                }
                [$plain, $tag] = $decoded;
                if ($tag === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL) {
                    if ($plain !== '' || fread($in, 1) !== '' || ! feof($in)) {
                        throw new RuntimeException('Invalid archive ending.');
                    }
                    return;
                }
                if ($tag !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE || $plain === '') {
                    throw new RuntimeException('Invalid archive record.');
                }
                $this->write($out, $plain);
            }
        });
    }

    private function withFiles(string $source, string $target, callable $action): void
    {
        $in = @fopen($source, 'rb');
        $out = @fopen($target, 'wb');
        try {
            if (! is_resource($in) || ! is_resource($out)) {
                throw new RuntimeException('Recovery stream unavailable.');
            }
            $action($in, $out);
            if (! fflush($out) || (function_exists('fsync') && ! fsync($out))) {
                throw new RuntimeException('Recovery stream write failed.');
            }
        } finally {
            if (is_resource($in)) {
                fclose($in);
            }
            if (is_resource($out)) {
                fclose($out);
            }
        }
    }

    private function read($stream, int $length): string
    {
        $result = '';
        while (strlen($result) < $length) {
            $part = fread($stream, $length - strlen($result));
            if ($part === false || $part === '') {
                throw new RuntimeException('Archive is incomplete.');
            }
            $result .= $part;
        }
        return $result;
    }

    private function write($stream, string $data): void
    {
        $offset = 0;
        while ($offset < strlen($data)) {
            $written = fwrite($stream, substr($data, $offset));
            if ($written === false || $written === 0) {
                throw new RuntimeException('Recovery write failed.');
            }
            $offset += $written;
        }
    }
}
