<?php
/**
 * Heratio evidence bundle verifier - stand-alone, no dependencies, no network.
 *
 *   php verify.php bundle.json [--keys published-keys.json] [--json]
 *
 * Needs PHP 8.1+ with the sodium and json extensions (both are built in to
 * standard PHP builds). Uses no Heratio code: this one file is the verifier.
 * Exit code 0 = verified, 1 = verification failed, 2 = usage or file error.
 *
 * --keys takes the JSON the institution publishes at
 * /.well-known/ai-inference-pubkey (or a plain list of {kid, public_key_hex}).
 * Without it the verifier checks the bundle against the keys it carries and
 * says so: that only shows the file is consistent with itself.
 *
 * Copyright (c) 2026 Plain Sailing Information Systems
 * License: AGPL-3.0-or-later (see README.md)
 */

declare(strict_types=1);

namespace HeratioEvidenceVerifier;

final class Verifier
{
    public const FORMAT = 'heratio-evidence-bundle';
    public const CONTEXT = 'heratio-evidence-bundle/v1';
    public const STATUSES = ['accepted', 'edited', 'rejected', 'accepted_no_review', 'not_reviewed', 'awaiting_review'];

    /** @var list<string> */
    private array $errors = [];
    /** @var list<string> */
    private array $warnings = [];
    /** @var array<string, array{pub:string, status:string}> */
    private array $keys = [];
    private int $checked = 0;

    /**
     * @param object $bundle decoded with json_decode($text) (objects, not arrays)
     * @param object|array|null $published decoded published keys, or null
     * @return array{ok:bool, errors:list<string>, warnings:list<string>, checked:int}
     */
    public static function verify(object $bundle, object|array|null $published = null): array
    {
        $v = new self();
        $v->run($bundle, $published);

        return ['ok' => $v->errors === [], 'errors' => $v->errors, 'warnings' => $v->warnings, 'checked' => $v->checked];
    }

    private function run(object $b, object|array|null $published): void
    {
        if (($b->format ?? null) !== self::FORMAT || ($b->version ?? null) !== 1 || ! isset($b->manifest) || ! is_object($b->manifest)) {
            $this->errors[] = 'bundle: not a version 1 Heratio evidence bundle';

            return;
        }
        $m = $b->manifest;
        $this->loadKeys($b->keys ?? [], $published);
        $this->checkManifest($b, $m);
        $receipts = $this->checkItemsAndReceipts($b, $m);
        $this->checkChain($b, $m, $receipts);
        $this->checkReferences($b, $receipts);
    }

    private function loadKeys(mixed $bundleKeys, object|array|null $published): void
    {
        $pinned = null;
        if ($published !== null) {
            $pinned = [];
            $list = is_object($published) && isset($published->keys) ? $published->keys : $published;
            foreach ((array) $list as $k) {
                $hex = $k->public_key_hex ?? ($k->public_key->hex ?? null);
                if (isset($k->kid) && is_string($hex)) {
                    $pinned[(string) $k->kid] = strtolower($hex);
                }
            }
        }
        foreach ((array) $bundleKeys as $k) {
            $kid = (string) ($k->kid ?? '');
            $pub = @hex2bin((string) ($k->public_key_hex ?? ''));
            if ($pub === false || strlen($pub) !== 32) {
                $this->errors[] = "key {$kid}: public key is not 32 bytes of hex";
                continue;
            }
            if (substr(hash('sha256', $pub), 0, 16) !== $kid) {
                $this->errors[] = "key {$kid}: key id does not match the public key";
                continue;
            }
            if ($pinned !== null && ! isset($pinned[$kid])) {
                $this->errors[] = "key {$kid}: unknown key - not in the published key list";
                continue;
            }
            if ($pinned !== null && $pinned[$kid] !== bin2hex($pub)) {
                $this->errors[] = "key {$kid}: differs from the published key";
                continue;
            }
            $this->keys[$kid] = ['pub' => $pub, 'status' => (string) ($k->status ?? '')];
        }
        if ($pinned === null) {
            $this->warnings[] = 'keys: taken from the bundle itself; compare them with the institution\'s published keys (--keys) to know who signed';
        }
    }

    private function checkManifest(object $b, object $m): void
    {
        $sig = $b->manifest_signature ?? null;
        if (! is_object($sig) || ! isset($sig->kid, $sig->signature)) {
            $this->errors[] = 'manifest: not signed';
        } elseif (! isset($this->keys[$sig->kid])) {
            $this->errors[] = "manifest: signed by unknown key {$sig->kid}";
        } elseif (! $this->ed25519((string) $sig->signature, self::CONTEXT."\n".self::digest($m), $sig->kid)) {
            $this->errors[] = 'manifest: signature invalid - the manifest was changed or was not signed by key '.$sig->kid;
        } else {
            $this->checked++;
            $this->warnCompromised($sig->kid, 'manifest');
        }
        if (self::digest($b->readme ?? null) !== ($m->readme_sha256 ?? '')) {
            $this->errors[] = 'readme: changed since the bundle was signed';
        }
        if (self::digest($b->keys ?? []) !== ($m->keys_sha256 ?? '')) {
            $this->errors[] = 'keys: key list changed since the bundle was signed';
        }
    }

    /** @return array<int, object> receipts by seq */
    private function checkItemsAndReceipts(object $b, object $m): array
    {
        $items = is_object($b->items ?? null) ? get_object_vars($b->items) : [];
        $listed = [];
        foreach ((array) ($m->items ?? []) as $entry) {
            $id = (string) $entry->id;
            $listed[$id] = true;
            if (! array_key_exists($id, $items)) {
                $this->errors[] = "{$id}: missing from the bundle";
            } elseif (self::digest($items[$id]) !== $entry->sha256) {
                $this->errors[] = "{$id}: changed since the bundle was signed (hash mismatch)";
            } else {
                $this->checked++;
                $item = $items[$id];
                if (($item->type ?? '') === 'policy' && self::digest($item->policy ?? null) !== ($item->policy_sha256 ?? '')) {
                    $this->errors[] = "{$id}: policy text does not match its recorded hash";
                }
            }
        }
        foreach (array_keys($items) as $id) {
            if (! isset($listed[$id])) {
                $this->errors[] = "{$id}: not listed in the signed manifest";
            }
        }

        $bySeq = [];
        foreach ((array) ($b->receipts ?? []) as $r) {
            $bySeq[(int) ($r->seq ?? -1)] = $r;
        }
        $listedSeq = [];
        foreach ((array) ($m->receipts ?? []) as $entry) {
            $seq = (int) $entry->seq;
            $listedSeq[$seq] = true;
            if (! empty($entry->pruned)) {
                $this->warnings[] = "receipt seq {$seq}: contents removed under retention; only its chain link is checked";
                continue;
            }
            $r = $bySeq[$seq] ?? null;
            if ($r === null) {
                $this->errors[] = "receipt seq {$seq}: missing from the bundle";
                continue;
            }
            $this->checkReceipt($r, (string) $entry->entry_hash);
        }
        foreach (array_keys($bySeq) as $seq) {
            if (! isset($listedSeq[$seq])) {
                $this->errors[] = "receipt seq {$seq}: not listed in the signed manifest";
            }
        }

        return $bySeq;
    }

    private function checkReceipt(object $r, string $listedHash): void
    {
        $seq = (int) $r->seq;
        $view = (object) [
            'v' => $r->v ?? 1, 'seq' => $r->seq, 'ts' => $r->ts, 'prev_hash' => $r->prev_hash,
            'payload' => $r->payload, 'kid' => $r->kid, 'alg' => $r->alg ?? 'ed25519',
        ];
        $recomputed = self::digest($view);
        if (! hash_equals($recomputed, (string) $r->entry_hash)) {
            $this->errors[] = "receipt seq {$seq}: changed - its contents no longer hash to its entry hash";

            return;
        }
        if ($r->entry_hash !== $listedHash) {
            $this->errors[] = "receipt seq {$seq}: not the receipt the manifest lists";

            return;
        }
        if (! isset($this->keys[$r->kid])) {
            $this->errors[] = "receipt seq {$seq}: signed by unknown key {$r->kid}";

            return;
        }
        if (! $this->ed25519((string) $r->signature, (string) hex2bin($r->entry_hash), $r->kid)) {
            $this->errors[] = "receipt seq {$seq}: signature invalid";

            return;
        }
        $this->checked++;
        $this->warnCompromised($r->kid, "receipt seq {$seq}");
    }

    private function checkChain(object $b, object $m, array $receipts): void
    {
        $links = (array) ($b->chain_links ?? []);
        usort($links, fn ($x, $y) => $x->seq <=> $y->seq);
        $complete = ! empty($m->chain->complete);
        if (count($links) !== (int) ($m->chain->links ?? -1)) {
            $this->errors[] = 'chain: the number of links differs from the signed manifest (a link was removed or added)';
        }
        $prev = null;
        $bySeq = [];
        foreach ($links as $l) {
            $seq = (int) $l->seq;
            $bySeq[$seq] = $l;
            if (! isset($this->keys[$l->kid])) {
                $this->errors[] = "chain link seq {$seq}: signed by unknown key {$l->kid}";
            } elseif (! $this->ed25519((string) $l->signature, (string) @hex2bin((string) $l->entry_hash), $l->kid)) {
                $this->errors[] = "chain link seq {$seq}: signature invalid";
            }
            if ($prev !== null && $complete) {
                if ($seq !== (int) $prev->seq + 1) {
                    $this->errors[] = 'chain: link missing between seq '.$prev->seq." and seq {$seq}";
                } elseif ($l->prev_hash !== $prev->entry_hash) {
                    $this->errors[] = "chain link seq {$seq}: broken chain - prev_hash does not match seq ".$prev->seq;
                }
            }
            $prev = $l;
        }
        if (! $complete) {
            $this->warnings[] = 'chain: links between receipts were not included (span too long); each receipt is checked on its own';
        }
        foreach ((array) ($m->receipts ?? []) as $entry) {
            $l = $bySeq[(int) $entry->seq] ?? null;
            if ($l === null) {
                $this->errors[] = 'receipt seq '.$entry->seq.': missing link - not in the chain links';
            } elseif ($l->entry_hash !== $entry->entry_hash || (isset($receipts[$entry->seq]) && $receipts[$entry->seq]->prev_hash !== $l->prev_hash)) {
                $this->errors[] = 'receipt seq '.$entry->seq.': does not match its chain link';
            }
        }
    }

    private function checkReferences(object $b, array $receipts): void
    {
        $items = is_object($b->items ?? null) ? get_object_vars($b->items) : [];
        $byHash = [];
        foreach ($receipts as $r) {
            $byHash[(string) $r->entry_hash] = $r;
        }
        foreach ($items as $id => $item) {
            $type = $item->type ?? '';
            if ($type === 'contribution') {
                $status = $item->review->status ?? null;
                if (! in_array($status, self::STATUSES, true)) {
                    $this->errors[] = "{$id}: review status missing or unknown - it must be stated";
                }
                $policy = $item->review->policy ?? null;
                if ($policy !== null && ! array_key_exists($policy, $items)) {
                    $this->errors[] = "{$id}: missing link - policy {$policy} is not in the bundle";
                }
                if (isset($item->receipt->seq)) {
                    $r = $receipts[(int) $item->receipt->seq] ?? null;
                    if ($r === null || $r->entry_hash !== $item->receipt->entry_hash) {
                        $this->errors[] = "{$id}: missing link - receipt seq {$item->receipt->seq} is not in the bundle";
                    } elseif (($r->payload->output_fingerprint ?? null) !== ($item->output_sha256 ?? null)) {
                        $this->errors[] = "{$id}: its output does not match the fingerprint in receipt seq {$r->seq}";
                    }
                }
            } elseif ($type === 'decision' && ! empty($item->receipt_entry_hash)) {
                $r = $byHash[$item->receipt_entry_hash] ?? null;
                if ($r === null) {
                    $this->errors[] = "{$id}: missing link - its review receipt is not in the bundle";
                } elseif (! isset($item->receipt_body)) {
                    $this->warnings[] = "{$id}: the text its receipt fingerprinted was withheld; the decision is covered by the manifest only";
                } elseif (hash('sha256', (string) $item->receipt_body) !== ($r->payload->output_fingerprint ?? null)) {
                    $this->errors[] = "{$id}: does not match its signed review receipt seq {$r->seq}";
                } elseif ((json_decode((string) $item->receipt_body)->decision ?? null) !== ($item->decision ?? null)) {
                    $this->errors[] = "{$id}: decision differs from the text its receipt fingerprinted";
                }
            }
        }
    }

    private function warnCompromised(string $kid, string $what): void
    {
        if (($this->keys[$kid]['status'] ?? '') === 'compromised') {
            $this->warnings[] = "{$what}: signed by key {$kid}, which is marked compromised - the signature does not prove who made it";
        }
    }

    private function ed25519(string $signatureBase64, string $message, string $kid): bool
    {
        $sig = base64_decode($signatureBase64, true);
        if ($sig === false || strlen($sig) !== 64) {
            return false;
        }
        try {
            return sodium_crypto_sign_verify_detached($sig, $message, $this->keys[$kid]['pub']);
        } catch (\Throwable) {
            return false;
        }
    }

    public static function digest(mixed $value): string
    {
        return hash('sha256', Jcs::encode($value));
    }
}

/** RFC 8785 JSON canonicalisation over json_decode() output (objects kept as stdClass). */
final class Jcs
{
    public static function encode(mixed $v): string
    {
        if ($v === null) {
            return 'null';
        }
        if (is_bool($v)) {
            return $v ? 'true' : 'false';
        }
        if (is_int($v)) {
            return (string) $v;
        }
        if (is_float($v)) {
            return self::number($v);
        }
        if (is_string($v)) {
            return self::string($v);
        }
        if (is_array($v)) {
            if ($v !== [] && ! array_is_list($v)) {
                return self::encode((object) $v);
            }

            return '['.implode(',', array_map([self::class, 'encode'], $v)).']';
        }
        if ($v instanceof \stdClass) {
            $props = get_object_vars($v);
            $keys = array_map('strval', array_keys($props));
            usort($keys, fn ($a, $b) => strcmp(self::utf16($a), self::utf16($b)));
            $out = [];
            foreach ($keys as $k) {
                $out[] = self::string($k).':'.self::encode($props[$k]);
            }

            return '{'.implode(',', $out).'}';
        }
        throw new \InvalidArgumentException('JCS: unsupported value');
    }

    private static function string(string $s): string
    {
        $out = '"';
        $len = strlen($s);
        for ($i = 0; $i < $len; $i++) {
            $c = $s[$i];
            $o = ord($c);
            $out .= match (true) {
                $c === '"' => '\\"',
                $c === '\\' => '\\\\',
                $o === 0x08 => '\\b',
                $o === 0x09 => '\\t',
                $o === 0x0A => '\\n',
                $o === 0x0C => '\\f',
                $o === 0x0D => '\\r',
                $o < 0x20 => sprintf('\\u%04x', $o),
                default => $c,
            };
        }

        return $out.'"';
    }

    /** ECMA-262 Number::toString, as RFC 8785 requires. */
    private static function number(float $v): string
    {
        if (is_nan($v) || is_infinite($v)) {
            throw new \InvalidArgumentException('JCS: NaN or Infinity');
        }
        if ($v == 0.0) {
            return '0';
        }
        $prev = ini_get('serialize_precision');
        ini_set('serialize_precision', '-1');
        $str = (string) json_encode(abs($v));
        ini_set('serialize_precision', (string) $prev);
        $parts = preg_split('/[eE]/', $str, 2);
        [$int, $frac] = array_pad(explode('.', $parts[0], 2), 2, '');
        $digits = $int.$frac;
        $n = strlen($int) + (int) ($parts[1] ?? 0);
        $trimmed = ltrim($digits, '0');
        $n -= strlen($digits) - strlen($trimmed);
        $digits = rtrim($trimmed, '0');
        $k = strlen($digits);
        if ($k <= $n && $n <= 21) {
            $out = $digits.str_repeat('0', $n - $k);
        } elseif (0 < $n && $n <= 21) {
            $out = substr($digits, 0, $n).'.'.substr($digits, $n);
        } elseif (-6 < $n && $n <= 0) {
            $out = '0.'.str_repeat('0', -$n).$digits;
        } else {
            $e = $n - 1;
            $out = ($k === 1 ? $digits : $digits[0].'.'.substr($digits, 1)).'e'.($e < 0 ? '-' : '+').abs($e);
        }

        return ($v < 0 ? '-' : '').$out;
    }

    /** UTF-16BE bytes of a UTF-8 string, so strcmp orders by UTF-16 code units. No mbstring needed. */
    private static function utf16(string $s): string
    {
        $out = '';
        preg_match_all('/./su', $s, $m);
        foreach ($m[0] as $ch) {
            $b = array_values(unpack('C*', $ch));
            $cp = match (count($b)) {
                1 => $b[0],
                2 => (($b[0] & 0x1F) << 6) | ($b[1] & 0x3F),
                3 => (($b[0] & 0x0F) << 12) | (($b[1] & 0x3F) << 6) | ($b[2] & 0x3F),
                default => (($b[0] & 0x07) << 18) | (($b[1] & 0x3F) << 12) | (($b[2] & 0x3F) << 6) | ($b[3] & 0x3F),
            };
            if ($cp >= 0x10000) {
                $cp -= 0x10000;
                $out .= pack('nn', 0xD800 | ($cp >> 10), 0xDC00 | ($cp & 0x3FF));
            } else {
                $out .= pack('n', $cp);
            }
        }

        return $out;
    }
}

if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    $file = null;
    $keysFile = null;
    $asJson = false;
    for ($i = 1; $i < count($argv); $i++) {
        if ($argv[$i] === '--keys') {
            $keysFile = $argv[++$i] ?? null;
        } elseif ($argv[$i] === '--json') {
            $asJson = true;
        } elseif ($file === null) {
            $file = $argv[$i];
        }
    }
    if ($file === null || ! function_exists('sodium_crypto_sign_verify_detached')) {
        fwrite(STDERR, "Usage: php verify.php bundle.json [--keys published-keys.json] [--json]\n(needs PHP with the sodium extension)\n");
        exit(2);
    }
    $bundle = json_decode((string) @file_get_contents($file));
    $published = $keysFile !== null ? json_decode((string) @file_get_contents($keysFile)) : null;
    if (! is_object($bundle) || ($keysFile !== null && $published === null)) {
        fwrite(STDERR, "Cannot read the bundle or the key file as JSON.\n");
        exit(2);
    }
    $result = Verifier::verify($bundle, $published);
    if ($asJson) {
        echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";
    } else {
        foreach ($result['errors'] as $e) {
            echo "FAIL  {$e}\n";
        }
        foreach ($result['warnings'] as $w) {
            echo "NOTE  {$w}\n";
        }
        echo $result['ok']
            ? "VERIFIED - {$result['checked']} signatures and hashes checked, no errors.\n"
            : 'NOT VERIFIED - '.count($result['errors'])." error(s).\n";
    }
    exit($result['ok'] ? 0 : 1);
}
