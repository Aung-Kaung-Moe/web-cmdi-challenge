<?php
declare(strict_types=1);
session_start();

header('Content-Type: application/json; charset=utf-8');

function respond(string $status, string $output): void {
  echo json_encode(['status' => $status, 'output' => $output], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}

if (!isset($_SESSION['cwd'])) {
  $_SESSION['cwd'] = ['home','ctf','app','public','deep'];
}

$FLAG = "CSG_FLAG{baby_cmdi_fake_shell_win}\n";

function cwd_str(array $cwd): string {
  return '/' . implode('/', $cwd);
}

function blocked_msg(): string {
  return "💔 She doesn't like bad man like hacker\n";
}

function apply_filters(string $raw): array {
  // 1) No literal spaces
  if (str_contains($raw, ' ')) {
    return [false, blocked_msg()];
  }

  // 2) Block `$(` but allow `$${IFS}`
  if (str_contains($raw, '$(')) {
    return [false, blocked_msg()];
  }

  // 3) Block encoding/entity/hex patterns
  $bad = ['%', '\\x', '0x', '\\u', '&#', '&#x'];
  foreach ($bad as $b) {
    if (stripos($raw, $b) !== false) {
      return [false, blocked_msg()];
    }
  }

  // 4) Block quotes/backticks (stops "'c'.'a'.'t'" etc.)
  if (preg_match('/[\'"`]/', $raw)) {
    return [false, blocked_msg()];
  }

  // Expand $${IFS} into a single space
  $expanded = str_replace('$${IFS}', ' ', $raw);

  // 5) Block traversal patterns and ".." combined with "/"
  if (str_contains($expanded, '..././') || str_contains($expanded, '....//')) {
    return [false, blocked_msg()];
  }
  if (str_contains($expanded, '..') && str_contains($expanded, '/')) {
    return [false, blocked_msg()];
  }
  if (str_contains($expanded, '../')) {
    return [false, blocked_msg()];
  }

  // 6) Block forbidden commands as whole words anywhere
  $forbidden = ['cat','tac','tail','head','nano','less'];
  foreach ($forbidden as $w) {
    if (preg_match('/\b' . preg_quote($w, '/') . '\b/i', $expanded)) {
      return [false, blocked_msg()];
    }
  }

  return [true, $expanded];
}

function split_commands(string $s): array {
  $parts = array_map('trim', explode(';', $s));
  return array_values(array_filter($parts, fn($x) => $x !== ''));
}

function tokenize(string $cmd): array {
  $cmd = trim($cmd);
  if ($cmd === '') return [];
  return preg_split('/\s+/', $cmd) ?: [];
}

/** Virtual filesystem **/
function vfs_list(array $cwd): array {
  if (count($cwd) === 0) return ['flag.txt', 'home'];
  if ($cwd === ['home','ctf','app','public','deep']) return ['.', '..', 'cache', 'tmp'];
  return ['.', '..'];
}

function vfs_read_flag(string $name, string $FLAG): ?string {
  return $name === 'flag.txt' ? $FLAG : null;
}

function exec_one(array &$cwd, array $argv, string $FLAG): string {
  if (!$argv) return "";
  $cmd = $argv[0];

  // Built-ins
  if ($cmd === 'cd') {
    if (count($argv) !== 2) return "cd: usage: cd <dir>\n";
    $arg = $argv[1];

    // disallow slashes in cd args
    if (str_contains($arg, '/')) return blocked_msg();

    if ($arg === '..') {
      if (count($cwd) > 0) array_pop($cwd);
      return "";
    }

    if (count($cwd) === 0 && $arg === 'home') {
      $cwd = ['home','ctf','app','public','deep'];
      return "";
    }

    return "cd: no such file or directory: {$arg}\n";
  }

  if ($cmd === 'ls') {
    return implode('  ', vfs_list($cwd)) . "\n";
  }

  if ($cmd === 'nl') {
    if (count($argv) !== 2) return "nl: usage: nl <file>\n";
    $file = $argv[1];

    if (count($cwd) !== 0) return "nl: {$file}: No such file\n";

    $content = vfs_read_flag($file, $FLAG);
    if ($content === null) return "nl: {$file}: No such file\n";

    $lines = preg_split("/\r\n|\n|\r/", rtrim($content, "\n"));
    $out = "";
    $i = 1;
    foreach ($lines as $line) {
      $out .= str_pad((string)$i, 6, ' ', STR_PAD_LEFT) . "  " . $line . "\n";
      $i++;
    }
    return $out;
  }

  // simulated common commands
  if ($cmd === 'id')     return "uid=1000(ctf) gid=1000(ctf) groups=1000(ctf)\n";
  if ($cmd === 'whoami') return "ctf\n";
  if ($cmd === 'pwd')    return cwd_str($cwd) . "\n";
  if ($cmd === 'uname')  return "Linux baby-cmdi 6.1.0 #1 SMP x86_64 GNU/Linux\n";

  // Everything else (not forbidden) is "allowed" but simulated safely.
  $rest = (count($argv) > 1) ? (" " . implode(' ', array_slice($argv, 1))) : "";
  return "[ok] executed: {$cmd}{$rest}\n";
}

$raw = (string)($_POST['cmd'] ?? '');

[$ok, $expandedOrMsg] = apply_filters($raw);


if (!$ok) {
  respond('blocked', $expandedOrMsg);
}

$expanded = $expandedOrMsg;
$cmds = split_commands($expanded);

$out = "";
foreach ($cmds as $one) {
  $argv = tokenize($one);
  $out .= exec_one($_SESSION['cwd'], $argv, $FLAG);
}

respond('ok', $prompt . $cwdLine . ($out === "" ? "" : $out));
