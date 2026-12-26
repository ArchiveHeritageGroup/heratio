<?php

/**
 * Offline verifier for a decision records review bundle.
 *
 * Run from the unpacked bundle folder:   php verify.php
 * Needs PHP 8.1 or later with the sodium extension. No network, no database.
 *
 * Checks:
 *   1. every file listed in manifest.json has the SHA-256 it lists;
 *   2. every receipt's entry hash recomputes from its canonical form
 *      (RFC 8785 JSON Canonicalization Scheme, lib/JcsEncoder.php) and its
 *      Ed25519 signature verifies under the key in public-key.json;
 *   3. each decision-record.json hashes (canonical form, SHA-256) to the
 *      content_sha256 its signed decision receipt carries.
 * Exit code 0 and "RESULT: VERIFIED" when everything holds; 1 otherwise.
 */

declare(strict_types=1);

require __DIR__.'/lib/JcsEncoder.php';

use AhgInferenceReceipts\JcsEncoder;

$dir = __DIR__;
$failures = 0;
$say = function (bool $ok, string $what) use (&$failures): void {
    echo ($ok ? '  ok    ' : '  FAIL  ').$what.PHP_EOL;
    if (! $ok) {
        $failures++;
    }
};
$json = function (string $path): array {
    $data = json_decode((string) file_get_contents($path), true);
    if (! is_array($data)) {
        throw new RuntimeException('Not valid JSON: '.$path);
    }

    return $data;
};

if (! function_exists('sodium_crypto_sign_verify_detached')) {
    fwrite(STDERR, "This verifier needs the PHP sodium extension.\n");
    exit(2);
}

echo "Manifest\n";
$manifest = $json($dir.'/manifest.json');
foreach ($manifest['files'] as $file => $sha) {
    $path = $dir.'/'.$file;
    $say(is_file($path) && hash_equals($sha, hash_file('sha256', $path)), $file);
}

$key = $json($dir.'/public-key.json');
$publicKey = base64_decode((string) $key['public_key_base64'], true);
$say($publicKey !== false && strlen($publicKey) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
    && substr(hash('sha256', (string) $publicKey), 0, 16) === $key['kid'], 'public key matches its key id '.$key['kid']);

foreach (glob($dir.'/decisions/*', GLOB_ONLYDIR) ?: [] as $folder) {
    $name = basename($folder);
    echo PHP_EOL.'Request '.$name.PHP_EOL;
    $decisionReceipt = null;
    foreach ($json($folder.'/receipts.json') as $r) {
        $view = ['v' => $r['v'], 'seq' => $r['seq'], 'ts' => $r['ts'], 'prev_hash' => $r['prev_hash'],
            'payload' => $r['payload'], 'kid' => $r['kid'], 'alg' => $r['alg']];
        $hashOk = hash_equals($r['entry_hash'], hash('sha256', JcsEncoder::encode($view)));
        $sig = base64_decode((string) $r['signature'], true);
        $sigOk = $hashOk && $sig !== false && $r['kid'] === $key['kid']
            && sodium_crypto_sign_verify_detached($sig, (string) hex2bin($r['entry_hash']), (string) $publicKey);
        $say($hashOk && $sigOk, sprintf('%s receipt, chain position %d, signed %s', $r['payload']['event'] ?? '?', $r['seq'], $r['ts']));
        if (($r['payload']['event'] ?? '') === 'decision') {
            $decisionReceipt = $r;
        }
    }
    if (is_file($folder.'/decision-record.json')) {
        $record = $json($folder.'/decision-record.json');
        $say($decisionReceipt !== null
            && hash_equals((string) $decisionReceipt['payload']['content_sha256'], hash('sha256', JcsEncoder::encode($record)))
            && ($record['uuid'] ?? null) === $decisionReceipt['payload']['record_uuid'],
            'decision-record.json matches the signed content hash');
    }
}

echo PHP_EOL.($failures === 0 ? 'RESULT: VERIFIED' : 'RESULT: NOT VERIFIED ('.$failures.' check(s) failed)').PHP_EOL;
exit($failures === 0 ? 0 : 1);
