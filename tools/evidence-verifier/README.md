# Heratio evidence bundle verifier

A small, open-source verifier for Heratio evidence bundles (heratio#1850). It checks a bundle against the institution's published signing keys with no Heratio code and no network access. Two forms, same checks:

- `verify.php` - command line, one file, PHP 8.1 or later with the `sodium` and `json` extensions (both built in to standard PHP builds).
- `index.html` - a static page that verifies in the browser with Web Crypto (Ed25519 and SHA-256). Nothing is uploaded and nothing is loaded from elsewhere; save the page and it runs offline. Needs a current browser (Chrome 137, Firefox 129, Safari 17 or later).

Heratio also serves the page at `/evidence/verifier`, and explains the whole scheme to visitors at `/evidence/about`.

## Use

```
php verify.php heratio-evidence-<record>.json --keys published-keys.json
php verify.php bundle.json --json          # machine-readable result
```

`published-keys.json` is what the institution publishes at `https://<site>/.well-known/ai-inference-pubkey`. Fetch it separately and keep a copy: without it the verifier can only say the bundle is consistent with itself, and says so.

Exit codes: `0` verified, `1` verification failed, `2` usage or file error. Every failure names the item: `receipt seq 774: changed ...`, `override:<uuid>: changed ...`, `policy:6: changed ...`, `chain: link missing between seq 10 and seq 12`, `key <kid>: unknown key ...`.

## What is checked

1. **Keys.** Each key id is the first 16 hex characters of SHA-256 over its public key. With `--keys`, every key in the bundle must be in the published list with the same bytes, or it is an unknown key.
2. **Manifest signature.** Ed25519 over the ASCII text `heratio-evidence-bundle/v1`, a newline, and the lowercase hex SHA-256 of the RFC 8785 canonical JSON of `manifest`. The text prefix keeps it apart from receipt signatures, which are over 32 raw bytes.
3. **Items.** The SHA-256 of the canonical JSON of every item (record, AI contribution, override, review decision, policy version) must match the signed manifest; no item may be missing or added. A policy's text must match its own recorded hash.
4. **Receipts.** The receipt format is unchanged from `ahg-inference-receipts`: `entry_hash` = SHA-256 of the canonical JSON of `{v, seq, ts, prev_hash, payload, kid, alg}`, and `signature` = Ed25519 over the 32 bytes of `entry_hash`. Every receipt the manifest lists must be present and verify.
5. **Chain links.** `chain_links` carries seq, prev_hash, entry_hash, key id and signature for every receipt from the first to the last in the bundle. Each signature must verify, seq must run without a gap, and each `prev_hash` must equal the entry hash before it. Each receipt must match its link.
6. **References.** Each contribution must state a review status (accepted, edited, rejected, accepted_no_review, not_reviewed or awaiting_review); its receipt and policy must be in the bundle, and its output fingerprint must equal the one in its receipt. A review decision's `receipt_body` must hash to the fingerprint in its own signed receipt.

Warnings (`NOTE`) do not fail the check but must be read: keys not compared with the published list, a key marked compromised, receipt contents removed under retention, or a span too long to include every chain link.

## What it does not prove

It shows that receipts were signed by the named key and are unchanged, and that the rest of the bundle is unchanged since the institution signed it. Overrides and decisions are only as trustworthy as the institution's signature on the bundle, apart from decisions that carry their own receipt. It is evidence, not certification of legal compliance.

## Licence

AGPL-3.0-or-later, as the rest of Heratio. Copyright (c) 2026 Plain Sailing Information Systems.
