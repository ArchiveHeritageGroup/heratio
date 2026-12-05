<?php

/**
 * FtpService - Service for Heratio
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace AhgFtpUpload\Services;

use AhgCore\Services\SecretCrypto;
use Illuminate\Support\Facades\DB;

/**
 * FTP/SFTP service for uploading digital objects.
 * Migrated from AhgFtpPlugin\Services\FtpService in AtoM.
 *
 * - FTP: Uses PHP ftp_* functions
 * - SFTP: Uses sshpass + sftp/scp commands (ssh2 extension not available)
 */
class FtpService
{
    protected string $protocol;

    protected string $host;

    protected int $port;

    protected string $username;

    protected string $password;

    protected string $remotePath;

    protected string $localDir;

    protected bool $passiveMode;

    /** @var resource|null FTP connection */
    protected $ftpConn = null;

    public function __construct(array $config = [])
    {
        $this->protocol = $config['protocol'] ?? 'sftp';
        $this->host = $config['host'] ?? '';
        $this->port = (int) ($config['port'] ?? ($this->protocol === 'sftp' ? 22 : 21));
        $this->username = $config['username'] ?? '';
        $this->password = $config['password'] ?? '';
        $this->remotePath = rtrim($config['remote_path'] ?? '/uploads', '/');
        // 'local' protocol writes straight to a server folder (no FTP/SFTP).
        $this->localDir = rtrim($config['disk_path'] ?? ($config['remote_path'] ?? '/uploads'), '/');
        $this->passiveMode = ($config['passive_mode'] ?? 'true') === 'true' || $config['passive_mode'] === true;
    }

    /**
     * Create instance from ahg_settings table.
     */
    public static function fromSettings(): self
    {
        $get = function ($key, $default = '') {
            try {
                $row = DB::table('ahg_settings')
                    ->where('setting_key', $key)
                    ->value('setting_value');

                return $row !== null ? $row : $default;
            } catch (\Exception $e) {
                return $default;
            }
        };

        return new self([
            'protocol' => $get('ftp_protocol', 'sftp'),
            'host' => $get('ftp_host', ''),
            'port' => $get('ftp_port', '22'),
            'username' => $get('ftp_username', ''),
            'password' => SecretCrypto::reveal($get('ftp_password', '')), // #1395(D) decrypt-at-rest
            'remote_path' => $get('ftp_remote_path', '/uploads'),
            'disk_path' => $get('ftp_disk_path', ''),
            'passive_mode' => $get('ftp_passive_mode', 'true'),
        ]);
    }

    /**
     * Test connectivity.
     */
    public function testConnection(): array
    {
        if ($this->protocol === 'local') {
            return $this->testLocal();
        }

        if (empty($this->host)) {
            return ['success' => false, 'message' => 'Host is not configured'];
        }

        if ($this->protocol === 'sftp') {
            return $this->testSftp();
        }

        return $this->testFtp();
    }

    /**
     * Upload a local file to the remote server.
     *
     * $relativeDir, when non-empty, is a sanitised path relative to
     * $this->remotePath (no leading slash, no '..', no empty/hidden segments).
     * Used by the folder-upload path so dragged folder hierarchies survive
     * onto the FTP/SFTP target. Intermediate directories are created on demand.
     */
    public function upload(string $localPath, string $remoteFilename, string $relativeDir = ''): array
    {
        $remoteFilename = $this->sanitizeFilename($remoteFilename);
        if ($remoteFilename === '') {
            return ['success' => false, 'message' => 'Invalid filename'];
        }

        $remoteDir = $this->remotePath;
        if ($relativeDir !== '') {
            $relativeDir = $this->sanitizeRelativePath($relativeDir);
            if ($relativeDir === '') {
                return ['success' => false, 'message' => 'Invalid folder path'];
            }
            $remoteDir = $this->remotePath.'/'.$relativeDir;
            $mk = $this->ensureRemoteDir($remoteDir);
            if (! $mk['success']) {
                return $mk;
            }
        }

        if ($this->protocol === 'local') {
            return $this->localUpload($localPath, $remoteFilename, $relativeDir);
        }

        $remoteFull = $remoteDir.'/'.$remoteFilename;

        if ($this->protocol === 'sftp') {
            return $this->sftpUpload($localPath, $remoteFull);
        }

        return $this->ftpUpload($localPath, $remoteFull);
    }

    /**
     * Ensure a remote directory exists (mkdir -p semantics).
     *
     * SFTP: runs a single `ssh ... mkdir -p` invocation.
     * FTP:  walks each segment, attempting ftp_mkdir, ignoring "already exists".
     *
     * $remoteAbs must be the full absolute path (already prefixed with
     * $this->remotePath by the caller).
     */
    protected function ensureRemoteDir(string $remoteAbs): array
    {
        if ($this->protocol === 'local') {
            return ['success' => true];   // localUpload() creates the folder itself
        }

        if ($this->protocol === 'sftp') {
            return $this->sftpEnsureDir($remoteAbs);
        }

        return $this->ftpEnsureDir($remoteAbs);
    }

    /**
     * List files in the remote directory.
     *
     * $relativeDir = '' lists the configured remote root.
     * Non-empty values let the UI navigate into uploaded subfolders without
     * a recursive walk. Returns 'folders' separately from 'files' so the
     * client can render them with different affordances (click-to-open vs
     * delete).
     */
    public function listFiles(string $relativeDir = ''): array
    {
        if ($this->protocol !== 'local' && empty($this->host)) {
            return ['success' => false, 'message' => 'Host is not configured', 'files' => [], 'folders' => [], 'dir' => ''];
        }

        $sanitised = '';
        if ($relativeDir !== '') {
            $sanitised = $this->sanitizeRelativePath($relativeDir);
            if ($sanitised === '') {
                return ['success' => false, 'message' => 'Invalid folder path', 'files' => [], 'folders' => [], 'dir' => ''];
            }
        }

        if ($this->protocol === 'local') {
            return $this->localListFiles($sanitised);
        }

        if ($this->protocol === 'sftp') {
            return $this->sftpListFiles($sanitised);
        }

        return $this->ftpListFiles($sanitised);
    }

    /**
     * Delete a file from the remote server.
     *
     * $relativeDir = '' deletes from the remote root (legacy behaviour).
     * Non-empty values resolve the file inside that subdir so the file
     * listing's per-row delete button can target nested files.
     */
    public function deleteFile(string $filename, string $relativeDir = ''): array
    {
        $filename = $this->sanitizeFilename($filename);
        if ($filename === '') {
            return ['success' => false, 'message' => 'Invalid filename'];
        }

        $remoteDir = $this->remotePath;
        if ($relativeDir !== '') {
            $sanitised = $this->sanitizeRelativePath($relativeDir);
            if ($sanitised === '') {
                return ['success' => false, 'message' => 'Invalid folder path'];
            }
            $remoteDir = $this->remotePath.'/'.$sanitised;
        }

        if ($this->protocol === 'local') {
            return $this->localDelete($filename, $relativeDir !== '' ? $this->sanitizeRelativePath($relativeDir) : '');
        }

        $remoteFull = $remoteDir.'/'.$filename;

        if ($this->protocol === 'sftp') {
            return $this->sftpDelete($remoteFull);
        }

        return $this->ftpDelete($remoteFull);
    }

    /**
     * Disconnect active FTP connections.
     */
    public function disconnect(): void
    {
        if ($this->ftpConn) {
            @ftp_close($this->ftpConn);
            $this->ftpConn = null;
        }
    }

    /**
     * Get the configured remote path (for display in templates).
     */
    public function getRemotePath(): string
    {
        // Local mode shows the real disk folder (used for the CSV digitalObjectPath).
        return $this->protocol === 'local' ? $this->localDir : $this->remotePath;
    }

    /**
     * Delete every file in the upload folder (clear all). Reuses listFiles() +
     * deleteFile() so it works for local, SFTP and FTP. Returns the count deleted.
     */
    public function clearAll(string $relativeDir = ''): array
    {
        $list = $this->listFiles($relativeDir);
        if (empty($list['success'])) {
            return ['success' => false, 'message' => $list['message'] ?? 'Could not list files', 'deleted' => 0];
        }
        $deleted = 0;
        $failed = 0;
        foreach (($list['files'] ?? []) as $f) {
            $name = is_array($f) ? ($f['name'] ?? '') : $f;
            if ($name === '') {
                continue;
            }
            $r = $this->deleteFile($name, $relativeDir);
            if (! empty($r['success'])) {
                $deleted++;
            } else {
                $failed++;
            }
        }

        return ['success' => true, 'deleted' => $deleted, 'failed' => $failed, 'message' => $deleted.' file(s) deleted'.($failed ? ", {$failed} failed" : '')];
    }

    /**
     * Check if configured. Local mode needs only a disk path; FTP/SFTP need a host.
     */
    public function isConfigured(): bool
    {
        if ($this->protocol === 'local') {
            return $this->localDir !== '';
        }

        return ! empty($this->host);
    }

    // =========================================================================
    // Local mode (no FTP/SFTP - write straight to a server folder)
    // =========================================================================

    protected function localResolveDir(string $relativeDir = ''): string
    {
        return $relativeDir !== '' ? $this->localDir.'/'.$relativeDir : $this->localDir;
    }

    protected function testLocal(): array
    {
        $dir = $this->localDir;
        if ($dir === '') {
            return ['success' => false, 'message' => 'Server disk path is not configured'];
        }
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true)) {
            return ['success' => false, 'message' => "Folder does not exist and could not be created: {$dir}"];
        }
        if (! is_writable($dir)) {
            return ['success' => false, 'message' => "Folder is not writable by the web server: {$dir}"];
        }

        return ['success' => true, 'message' => "Local folder ready: {$dir}"];
    }

    protected function localUpload(string $localPath, string $filename, string $relativeDir = ''): array
    {
        $dir = $this->localResolveDir($relativeDir);
        if ($this->localDir === '') {
            return ['success' => false, 'message' => 'Server disk path is not configured'];
        }
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true)) {
            return ['success' => false, 'message' => "Cannot create folder: {$dir}"];
        }
        $dest = $dir.'/'.$filename;
        if (! @copy($localPath, $dest)) {
            return ['success' => false, 'message' => "Failed to write file to {$dir} (check permissions)"];
        }
        @chmod($dest, 0664);

        return ['success' => true, 'message' => 'File saved to the server folder'];
    }

    protected function localListFiles(string $relativeDir = ''): array
    {
        $dir = $this->localResolveDir($relativeDir);
        $files = [];
        $folders = [];
        if (is_dir($dir)) {
            foreach (scandir($dir) ?: [] as $f) {
                if ($f === '.' || $f === '..') {
                    continue;
                }
                $p = $dir.'/'.$f;
                if (is_dir($p)) {
                    $folders[] = ['name' => $f];
                } elseif (is_file($p)) {
                    $files[] = [
                        'name' => $f,
                        'size' => (int) @filesize($p),
                        'modified' => date('M d H:i', (int) @filemtime($p)),
                    ];
                }
            }
        }

        return ['success' => true, 'files' => $files, 'folders' => $folders, 'dir' => $relativeDir];
    }

    protected function localDelete(string $filename, string $relativeDir = ''): array
    {
        $dest = $this->localResolveDir($relativeDir).'/'.$filename;
        if (! is_file($dest)) {
            return ['success' => false, 'message' => 'File not found'];
        }
        if (! @unlink($dest)) {
            return ['success' => false, 'message' => 'Delete failed (check permissions)'];
        }

        return ['success' => true, 'message' => 'File deleted successfully'];
    }

    // =========================================================================
    // FTP methods (PHP ftp_* functions)
    // =========================================================================

    protected function connectFtp(): array
    {
        $conn = @ftp_connect($this->host, $this->port, 10);
        if (! $conn) {
            return ['success' => false, 'message' => "Cannot connect to {$this->host}:{$this->port}"];
        }

        if (! @ftp_login($conn, $this->username, $this->password)) {
            @ftp_close($conn);

            return ['success' => false, 'message' => 'FTP login failed - check credentials'];
        }

        if ($this->passiveMode) {
            ftp_pasv($conn, true);
        }

        $this->ftpConn = $conn;

        return ['success' => true, 'message' => 'Connected'];
    }

    protected function testFtp(): array
    {
        $result = $this->connectFtp();
        if (! $result['success']) {
            return $result;
        }

        $list = @ftp_nlist($this->ftpConn, $this->remotePath);
        $this->disconnect();

        if ($list === false) {
            return ['success' => false, 'message' => "Connected but remote path '{$this->remotePath}' is not accessible"];
        }

        return ['success' => true, 'message' => 'Connection successful! Remote path accessible. '.count($list).' file(s) found.'];
    }

    protected function ftpUpload(string $localPath, string $remoteFull): array
    {
        $result = $this->connectFtp();
        if (! $result['success']) {
            return $result;
        }

        $ok = @ftp_put($this->ftpConn, $remoteFull, $localPath, FTP_BINARY);
        $this->disconnect();

        if (! $ok) {
            return ['success' => false, 'message' => 'FTP upload failed'];
        }

        return ['success' => true, 'message' => 'File uploaded successfully'];
    }

    protected function ftpListFiles(string $relativeDir = ''): array
    {
        $result = $this->connectFtp();
        if (! $result['success']) {
            return ['success' => false, 'message' => $result['message'], 'files' => [], 'folders' => [], 'dir' => $relativeDir];
        }

        $listPath = $this->remotePath.($relativeDir !== '' ? '/'.$relativeDir : '');
        $rawList = @ftp_rawlist($this->ftpConn, $listPath);
        $this->disconnect();

        if ($rawList === false) {
            return ['success' => false, 'message' => 'Cannot list remote directory', 'files' => [], 'folders' => [], 'dir' => $relativeDir];
        }

        $files = [];
        $folders = [];
        foreach ($rawList as $line) {
            // Capture leading mode marker (d=dir, -=file) so we can split
            // the listing into folders vs files.
            if (preg_match('/^([d-])\S+\s+\d+\s+\S+\s+\S+\s+(\d+)\s+(\w+\s+\d+\s+[\d:]+)\s+(.+)$/', $line, $m)) {
                $name = trim($m[4]);
                if ($name === '.' || $name === '..') {
                    continue;
                }
                $entry = [
                    'name' => $name,
                    'size' => (int) $m[2],
                    'modified' => $m[3],
                ];
                if ($m[1] === 'd') {
                    $folders[] = $entry;
                } else {
                    $files[] = $entry;
                }
            }
        }

        return ['success' => true, 'folders' => $folders, 'files' => $files, 'dir' => $relativeDir];
    }

    protected function ftpDelete(string $remoteFull): array
    {
        $result = $this->connectFtp();
        if (! $result['success']) {
            return $result;
        }

        $ok = @ftp_delete($this->ftpConn, $remoteFull);
        $this->disconnect();

        if (! $ok) {
            return ['success' => false, 'message' => 'FTP delete failed'];
        }

        return ['success' => true, 'message' => 'File deleted successfully'];
    }

    /**
     * FTP mkdir-p - walks each segment of the relative path beneath
     * $this->remotePath and creates it if missing. Ignores already-exists.
     */
    protected function ftpEnsureDir(string $remoteAbs): array
    {
        $result = $this->connectFtp();
        if (! $result['success']) {
            return $result;
        }

        $base = rtrim($this->remotePath, '/');
        $rel = ltrim(substr($remoteAbs, strlen($base)), '/');
        $segments = explode('/', $rel);
        $cursor = $base;
        foreach ($segments as $seg) {
            if ($seg === '') {
                continue;
            }
            $cursor .= '/'.$seg;
            // If the dir already exists, ftp_chdir will succeed silently.
            if (@ftp_chdir($this->ftpConn, $cursor)) {
                continue;
            }
            // Otherwise create it. ftp_mkdir returns false on "already exists" too,
            // so we re-test with chdir afterwards.
            @ftp_mkdir($this->ftpConn, $cursor);
            if (! @ftp_chdir($this->ftpConn, $cursor)) {
                $this->disconnect();

                return ['success' => false, 'message' => "Cannot create remote folder: {$cursor}"];
            }
        }
        $this->disconnect();

        return ['success' => true, 'message' => 'Folders ready'];
    }

    // =========================================================================
    // SFTP methods (sshpass + sftp/scp commands)
    // =========================================================================

    protected function sshpassPrefix(): string
    {
        $escaped = escapeshellarg($this->password);

        return "sshpass -p {$escaped}";
    }

    protected function sshOpts(): string
    {
        return '-o StrictHostKeyChecking=no -o UserKnownHostsFile=/dev/null -o ConnectTimeout=10';
    }

    protected function testSftp(): array
    {
        $prefix = $this->sshpassPrefix();
        $opts = $this->sshOpts();
        $userHost = escapeshellarg($this->username.'@'.$this->host);
        $port = (int) $this->port;

        $cmd = "{$prefix} sftp -P {$port} {$opts} {$userHost} 2>&1 <<'SFTPEOF'
ls {$this->remotePath}
bye
SFTPEOF";

        $output = [];
        $exitCode = 0;
        exec($cmd, $output, $exitCode);

        if ($exitCode !== 0) {
            $error = implode(' ', $output);
            if (stripos($error, 'Permission denied') !== false) {
                return ['success' => false, 'message' => 'SFTP authentication failed - check credentials'];
            }
            if (stripos($error, 'Connection refused') !== false) {
                return ['success' => false, 'message' => "Connection refused on {$this->host}:{$port}"];
            }

            return ['success' => false, 'message' => 'SFTP connection failed: '.$error];
        }

        return ['success' => true, 'message' => 'SFTP connection successful! Remote path accessible.'];
    }

    protected function sftpUpload(string $localPath, string $remoteFull): array
    {
        $prefix = $this->sshpassPrefix();
        $opts = $this->sshOpts();
        $port = (int) $this->port;
        $local = escapeshellarg($localPath);
        $target = escapeshellarg($this->username.'@'.$this->host.':'.$remoteFull);

        $cmd = "{$prefix} scp -P {$port} {$opts} {$local} {$target} 2>&1";

        $output = [];
        $exitCode = 0;
        exec($cmd, $output, $exitCode);

        if ($exitCode !== 0) {
            return ['success' => false, 'message' => 'SFTP upload failed: '.implode(' ', $output)];
        }

        return ['success' => true, 'message' => 'File uploaded successfully'];
    }

    protected function sftpListFiles(string $relativeDir = ''): array
    {
        $prefix = $this->sshpassPrefix();
        $opts = $this->sshOpts();
        $port = (int) $this->port;
        $userHost = escapeshellarg($this->username.'@'.$this->host);

        $listPath = $this->remotePath.($relativeDir !== '' ? '/'.$relativeDir : '');
        // Wrap the listing path in double-quotes so spaces survive (the
        // sanitiser already blocks " \ \0 \r \n $ ` so this is safe).
        $cmd = "{$prefix} sftp -P {$port} {$opts} {$userHost} 2>/dev/null <<'SFTPEOF'\nls -l \"{$listPath}\"\nbye\nSFTPEOF";

        $output = [];
        $exitCode = 0;
        exec($cmd, $output, $exitCode);

        if ($exitCode !== 0) {
            return ['success' => false, 'message' => 'Cannot list remote directory', 'files' => [], 'folders' => [], 'dir' => $relativeDir];
        }

        $files = [];
        $folders = [];
        foreach ($output as $line) {
            $line = trim($line);
            if (empty($line) || str_starts_with($line, 'sftp>')) {
                continue;
            }
            // Capture leading mode marker (d=dir, -=file). Filename in $m[3]
            // can contain spaces; basename strips any path prefix sftp may
            // emit when listing an absolute path.
            if (preg_match('/^([d-])\S+\s+\S+\s+\S+\s+\S+\s+(\d+)\s+(\w+\s+\d+\s+[\d:]+)\s+(.+)$/', $line, $m)) {
                $name = basename(trim($m[4]));
                if ($name === '.' || $name === '..') {
                    continue;
                }
                $entry = [
                    'name' => $name,
                    'size' => (int) $m[2],
                    'modified' => $m[3],
                ];
                if ($m[1] === 'd') {
                    $folders[] = $entry;
                } else {
                    $files[] = $entry;
                }
            }
        }

        return ['success' => true, 'folders' => $folders, 'files' => $files, 'dir' => $relativeDir];
    }

    /**
     * SFTP mkdir-p via interactive sftp + heredoc.
     *
     * Two earlier approaches didn't work:
     *   1. `ssh ... mkdir -p` - rejected by sftp-only servers
     *      ("This service allows sftp connections only.")
     *   2. `sftp -b <batchfile>` - sets BatchMode=yes implicitly which
     *      forbids password auth (forces pubkey), so sshpass can't feed
     *      the password and we get "Permission denied (publickey,password)".
     *
     * The pattern that DOES work - and that the existing sftpListFiles uses -
     * is interactive sftp piped via heredoc. sshpass intercepts the password
     * prompt; sftp processes the commands as if a user typed them.
     *
     * SFTP commands used:
     *   -mkdir <path>   →  mkdir but IGNORE failure (leading dash).
     *                     Per-segment, so already-existing parents don't
     *                     abort. Trailing `bye` ensures clean exit.
     *   ls <path>       →  final verification on the deepest segment.
     *                     If every -mkdir was a no-op because the dir
     *                     already existed, ls succeeds. If a real error
     *                     stopped the dir from existing, ls fails and we
     *                     surface that. We don't parse mkdir stdout for
     *                     errors - SSH_FX_FAILURE is too generic
     *                     (emitted both for "already exists" and for
     *                     real errors), so trust the dash semantic and
     *                     reach final state via ls instead.
     *
     * Quoting: paths are wrapped in double-quotes inside the SFTP commands.
     * The PHP heredoc terminator is unquoted so {$cumulative} interpolates,
     * but that means bash also expands $VAR and `cmd` in the body - which is
     * why sanitizeRelativePath blocks $ and ` (defence in depth). The base
     * $this->remotePath is from settings (trusted) and not user-influenced.
     */
    protected function sftpEnsureDir(string $remoteAbs): array
    {
        $base = rtrim($this->remotePath, '/');
        if (! str_starts_with($remoteAbs, $base)) {
            return ['success' => false, 'message' => 'Path is not under remote root'];
        }
        $rel = ltrim(substr($remoteAbs, strlen($base)), '/');
        if ($rel === '') {
            return ['success' => true, 'message' => 'Already at root'];
        }

        $segments = explode('/', $rel);
        $cumulative = $base;
        $lines = [];
        foreach ($segments as $seg) {
            if ($seg === '') {
                continue;
            }
            $cumulative .= '/'.$seg;
            $lines[] = '-mkdir "'.$cumulative.'"';
        }
        // Final verification - `cd` into the deepest path. sftp's `cd` is
        // silent on success and prints `Couldn't change directory to ...`
        // on failure (with no leading dash, so we DO want to know about
        // failure here). This works for empty dirs too, unlike `ls`.
        $lines[] = 'cd "'.$cumulative.'"';
        $lines[] = 'bye';
        $body = implode("\n", $lines);

        $prefix = $this->sshpassPrefix();
        $opts = $this->sshOpts();
        $port = (int) $this->port;
        $userHost = escapeshellarg($this->username.'@'.$this->host);

        $cmd = "{$prefix} sftp -P {$port} {$opts} {$userHost} 2>&1 <<'SFTPEOF'\n{$body}\nSFTPEOF";

        $output = [];
        $exitCode = 0;
        exec($cmd, $output, $exitCode);

        // Filter informational SSH lines (host-key notices, the sftp prompt
        // echo) from any user-facing error message.
        $informational = function (string $line): bool {
            $l = trim($line);
            if ($l === '') {
                return true;
            }
            if (stripos($l, 'Permanently added') !== false) {
                return true;
            }
            if (stripos($l, 'Warning: ') === 0) {
                return true;
            }
            if (stripos($l, 'Connected to ') === 0) {
                return true;
            }
            if (stripos($l, 'sftp>') === 0) {
                return true;
            }

            return false;
        };

        // Detect connection-level failure first - if we never reached the
        // remote prompt, no mkdir / ls happened.
        $connected = false;
        foreach ($output as $line) {
            if (stripos(trim($line), 'Connected to ') === 0) {
                $connected = true;
                break;
            }
        }
        if (! $connected) {
            $real = array_values(array_filter($output, fn ($line) => ! $informational($line)));

            return [
                'success' => false,
                'message' => 'Cannot create remote folder: '.trim(implode(' ', $real ?: $output)),
            ];
        }

        // We don't parse mkdir errors at all - SSH_FX_FAILURE ("Failure")
        // is emitted for both "already exists" (the happy path under the
        // dash semantic) and for genuine errors, which made the previous
        // parser surface false positives every time a folder was retried.
        // Instead, the trailing `cd` is the source of truth: silent on
        // success, "Couldn't change directory to ..." on failure.
        foreach ($output as $line) {
            $l = trim($line);
            if ($informational($l)) {
                continue;
            }
            if (str_contains($l, 'remote mkdir')) {
                continue;
            } // dash-suppressed
            // The cd verification failed → the dir really doesn't exist.
            if (stripos($l, "Couldn't change directory") !== false ||
                stripos($l, "Couldn't canonicalize") !== false ||
                stripos($l, 'No such file') !== false) {
                return [
                    'success' => false,
                    'message' => 'Cannot create remote folder: '.$l,
                ];
            }
        }

        return ['success' => true, 'message' => 'Folders ready'];
    }

    protected function sftpDelete(string $remoteFull): array
    {
        $prefix = $this->sshpassPrefix();
        $opts = $this->sshOpts();
        $port = (int) $this->port;
        $userHost = escapeshellarg($this->username.'@'.$this->host);

        $cmd = "{$prefix} sftp -P {$port} {$opts} {$userHost} 2>&1 <<'SFTPEOF'\nrm \"{$remoteFull}\"\nbye\nSFTPEOF";

        $output = [];
        $exitCode = 0;
        exec($cmd, $output, $exitCode);

        $outputStr = implode(' ', $output);
        if (stripos($outputStr, 'No such file') !== false || stripos($outputStr, 'Couldn\'t') !== false) {
            return ['success' => false, 'message' => 'SFTP delete failed: '.$outputStr];
        }

        if ($exitCode !== 0) {
            return ['success' => false, 'message' => 'SFTP delete failed: '.$outputStr];
        }

        return ['success' => true, 'message' => 'File deleted successfully'];
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    protected function sanitizeFilename(string $filename): string
    {
        $filename = basename($filename);
        if (str_contains($filename, '..') || str_contains($filename, "\0")) {
            return '';
        }
        // Same characters sanitizeRelativePath() refuses: the SFTP batch quotes
        // names in double quotes and rides through a shell heredoc, so a quote,
        // CR/LF (an extra sftp command), $ or backtick must never get through.
        if (strpbrk($filename, "\"\r\n$`\\") !== false) {
            return '';
        }
        if (str_starts_with($filename, '.')) {
            return '';
        }

        return $filename;
    }

    /**
     * Sanitise a folder-upload relative path. Allows internal slashes (used
     * to express hierarchy) but rejects any segment that is empty, '.',
     * '..', hidden ('.foo'), contains NUL, or contains a backslash.
     * Returns the canonical 'a/b/c' form or '' if any segment fails.
     */
    protected function sanitizeRelativePath(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return '';
        }
        // Reject NUL, backslash, double-quote (the SFTP commands wrap paths
        // in double-quotes; a literal " would close the quote early and
        // break the batch), CR/LF (could inject extra commands), and $ /
        // backtick (the unquoted bash heredoc the SFTP commands ride through
        // would otherwise expand them as parameter / command substitution).
        if (str_contains($path, "\0") || str_contains($path, '\\') || str_contains($path, '"') ||
            str_contains($path, "\r") || str_contains($path, "\n") ||
            str_contains($path, '$') || str_contains($path, '`')) {
            return '';
        }
        $path = trim($path, '/');
        $segments = explode('/', $path);
        $clean = [];
        foreach ($segments as $seg) {
            if ($seg === '' || $seg === '.' || $seg === '..' || str_starts_with($seg, '.')) {
                return '';
            }
            $clean[] = $seg;
        }
        if (empty($clean)) {
            return '';
        }

        return implode('/', $clean);
    }

    /**
     * Format bytes into human-readable size.
     */
    public static function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $pow = $bytes > 0 ? floor(log($bytes, 1024)) : 0;
        $pow = min($pow, count($units) - 1);

        return round($bytes / pow(1024, $pow), $precision).' '.$units[$pow];
    }
}
