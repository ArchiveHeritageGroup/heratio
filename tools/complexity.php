<?php

/**
 * complexity.php - measure file size and complexity, and stop hotspots growing.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

// Private audit H-26. A handful of controllers and services have grown past
// the point where a change can be reviewed with confidence. Rewriting them
// wholesale is its own risk; the rule instead is that they may not grow, and
// they shrink by moving one behaviour at a time into a tested service.
//
// For every PHP file under app/ and packages/ (Blade views, tests and vendor
// code left out) this counts:
//   - lines: physical lines;
//   - ccn:   a cyclomatic estimate from the tokenizer - one per function or
//            closure, plus one per if / elseif / for / foreach / while /
//            case / catch / match / ternary / && / || / and / or / ??.
// It is an estimate (match arms count once, a nullable type is not a
// ternary), which is enough to rank files and to see growth.
//
// A file is a HOTSPOT when lines > MAX_LINES or ccn > MAX_CCN. Hotspots are
// recorded in tools/complexity-baseline.txt. --check fails when
//   - a recorded hotspot grows past its baseline by more than the slack
//     (2%, at least 10 lines / 2 points - room for a fix, not a feature), or
//   - a file not in the baseline is a hotspot (new, or newly grown past the
//     threshold).
//
// Usage:
//   php tools/complexity.php               # top 40 files by ccn
//   php tools/complexity.php --top=100     # more
//   php tools/complexity.php --check       # CI gate
//   php tools/complexity.php --tighten     # lower entries for files that shrank, drop gone ones
//   php tools/complexity.php --baseline    # rewrite from the current tree (needs review: it can raise entries)
//
// Repo-only: no database, no Laravel, no Composer packages. The baseline is
// built from git-tracked files only (as they are on disk); --check also looks
// at untracked files, so a new hotspot shows before it is committed.

const MAX_LINES = 1000;
const MAX_CCN = 150;
const SLACK = 0.02;
const MIN_SLACK_LINES = 10;
const MIN_SLACK_CCN = 2;

$root = dirname(__DIR__);
$baselineFile = $root.'/tools/complexity-baseline.txt';

$mode = 'report';
$top = 40;
foreach (array_slice($argv, 1) as $a) {
    if (in_array($a, ['--check', '--baseline', '--tighten'], true)) {
        $mode = substr($a, 2);
    } elseif (preg_match('/^--top=(\d+)$/', $a, $m)) {
        $top = (int) $m[1];
    } else {
        fwrite(STDERR, "Unknown option {$a}\n");
        exit(2);
    }
}

/** PHP files to measure, repo-relative. */
function files(string $root, bool $untracked): array
{
    $cmd = 'git -C '.escapeshellarg($root).' ls-files --cached'.($untracked ? ' --others --exclude-standard' : '').' -- app packages 2>/dev/null';
    $list = array_filter(explode("\n", (string) shell_exec($cmd)));
    $out = [];
    foreach (array_unique($list) as $path) {
        if (! str_ends_with($path, '.php') || str_ends_with($path, '.blade.php')) {
            continue;
        }
        if (preg_match('#(^|/)(tests|vendor|node_modules|worktree)/#', $path)) {
            continue;
        }
        if (is_file($root.'/'.$path) && ! is_link($root.'/'.$path)) {
            $out[] = $path;
        }
    }
    sort($out);

    return $out;
}

/** @return array{lines:int, ccn:int} */
function measure(string $file): array
{
    $src = (string) file_get_contents($file);
    $lines = $src === '' ? 0 : substr_count($src, "\n") + (str_ends_with($src, "\n") ? 0 : 1);

    $decisions = [T_IF, T_ELSEIF, T_FOR, T_FOREACH, T_WHILE, T_CASE, T_CATCH, T_BOOLEAN_AND,
        T_BOOLEAN_OR, T_LOGICAL_AND, T_LOGICAL_OR, T_COALESCE, T_FUNCTION, T_FN, T_MATCH];
    $typeContext = ['(', ',', ':', '|', T_PUBLIC, T_PRIVATE, T_PROTECTED, T_STATIC, T_VAR, T_READONLY];

    $ccn = 0;
    $prev = null;
    foreach (token_get_all($src) as $t) {
        $id = is_array($t) ? $t[0] : $t;
        if (in_array($id, [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
            continue;
        }
        if (in_array($id, $decisions, true)) {
            $ccn++;
        } elseif ($id === '?' && ! in_array($prev, $typeContext, true)) {
            $ccn++; // ternary; a nullable type follows one of $typeContext
        }
        $prev = $id;
    }

    return ['lines' => $lines, 'ccn' => $ccn];
}

function isHotspot(array $m): bool
{
    return $m['lines'] > MAX_LINES || $m['ccn'] > MAX_CCN;
}

function allowed(int $base, int $min): int
{
    return $base + max($min, (int) ceil($base * SLACK));
}

/** @return array<string, array{lines:int, ccn:int}> */
function readBaseline(string $file): array
{
    $out = [];
    foreach (is_file($file) ? file($file, FILE_IGNORE_NEW_LINES) : [] as $line) {
        if ($line === '' || $line[0] === '#') {
            continue;
        }
        [$path, $lines, $ccn] = array_pad(explode("\t", $line), 3, '0');
        $out[$path] = ['lines' => (int) $lines, 'ccn' => (int) $ccn];
    }

    return $out;
}

function writeBaseline(string $file, array $rows): void
{
    ksort($rows);
    $text = "# tools/complexity.php baseline (audit H-26): hotspot files and the size they may not grow past.\n"
        ."# path<TAB>lines<TAB>ccn. Lower entries with --tighten; never raise one without review.\n";
    foreach ($rows as $path => $m) {
        $text .= "{$path}\t{$m['lines']}\t{$m['ccn']}\n";
    }
    file_put_contents($file, $text);
}

$measured = [];
foreach (files($root, $mode === 'check' || $mode === 'report') as $path) {
    $measured[$path] = measure($root.'/'.$path);
}

if ($mode === 'baseline') {
    writeBaseline($baselineFile, array_filter($measured, 'isHotspot'));
    echo count(array_filter($measured, 'isHotspot'))." hotspots recorded in tools/complexity-baseline.txt\n";
    exit(0);
}

$baseline = readBaseline($baselineFile);

if ($mode === 'tighten') {
    $rows = [];
    foreach ($baseline as $path => $b) {
        if (! isset($measured[$path]) || ! isHotspot($measured[$path])) {
            continue; // gone, or no longer a hotspot
        }
        $rows[$path] = ['lines' => min($b['lines'], $measured[$path]['lines']), 'ccn' => min($b['ccn'], $measured[$path]['ccn'])];
    }
    writeBaseline($baselineFile, $rows);
    echo count($baseline) - count($rows)." entries dropped, ".count($rows)." kept (none raised)\n";
    exit(0);
}

if ($mode === 'check') {
    $fail = [];
    foreach ($measured as $path => $m) {
        if (isset($baseline[$path])) {
            $b = $baseline[$path];
            if ($m['lines'] > allowed($b['lines'], MIN_SLACK_LINES) || $m['ccn'] > allowed($b['ccn'], MIN_SLACK_CCN)) {
                $fail[] = sprintf('GREW  %s  lines %d (baseline %d), ccn %d (baseline %d)', $path, $m['lines'], $b['lines'], $m['ccn'], $b['ccn']);
            }
        } elseif (isHotspot($m)) {
            $fail[] = sprintf('NEW   %s  lines %d (max %d), ccn %d (max %d)', $path, $m['lines'], MAX_LINES, $m['ccn'], MAX_CCN);
        }
    }
    if ($fail) {
        echo "Complexity check failed (audit H-26):\n  ".implode("\n  ", $fail)."\n\n"
            ."Move a cohesive piece of behaviour into a service with tests instead of growing the file.\n";
        exit(1);
    }
    echo 'Complexity check passed: '.count($measured).' files, '.count($baseline)." baselined hotspots, none grew.\n";
    exit(0);
}

uasort($measured, fn ($a, $b) => $b['ccn'] <=> $a['ccn'] ?: $b['lines'] <=> $a['lines']);
printf("%-6s %-6s %s\n", 'ccn', 'lines', 'file');
foreach (array_slice($measured, 0, $top, true) as $path => $m) {
    printf("%-6d %-6d %s%s\n", $m['ccn'], $m['lines'], $path, isset($baseline[$path]) ? '' : (isHotspot($m) ? '  (not baselined)' : ''));
}
