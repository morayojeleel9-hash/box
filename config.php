<?php

// Telegram Bot Configuration
// Create a bot at https://t.me/BotFather and get your token
// Get your chat ID by messaging @userinfobot on Telegram
$apiToken = "9226265716:AAHv7qdlVraUiuH7npWKHQNUstPFLX6OGvo"; // Replace with your REAL token
$chatId = "6623024700"; // Replace with your Telegram chat ID

// ---------- IP blocklist ----------
$dataDir = __DIR__ . '/data';
if (!is_dir($dataDir)) { mkdir($dataDir, 0775, true); }

$blockFile = $dataDir . '/blocked.json';
$stateFile = $dataDir . '/state.json';

function clientIp() {
    foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'] as $k) {
        if (!empty($_SERVER[$k])) {
            $ip = trim(explode(',', $_SERVER[$k])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
        }
    }
    return '0.0.0.0';
}

function readBlocked() {
    global $blockFile;
    if (!is_file($blockFile)) return [];
    $h = @fopen($blockFile, 'r');
    if (!$h) return [];
    flock($h, LOCK_SH);
    $raw = stream_get_contents($h);
    flock($h, LOCK_UN);
    fclose($h);
    $j = json_decode((string)$raw, true);
    return is_array($j) ? $j : [];
}

function writeBlocked($list) {
    global $blockFile;
    file_put_contents($blockFile, json_encode($list, JSON_PRETTY_PRINT), LOCK_EX);
}

/**
 * Atomic read-modify-write on blocked.json.
 * $fn receives the decoded list by reference and returns the caller's result.
 */
function blockedMutate(callable $fn) {
    global $blockFile;
    $h = @fopen($blockFile, 'c+');
    if (!$h) return null;
    flock($h, LOCK_EX);
    $raw = (string)stream_get_contents($h);
    $list = json_decode($raw, true);
    if (!is_array($list)) $list = [];
    $result = $fn($list);
    $new = json_encode($list, JSON_PRETTY_PRINT);
    if ($new !== false && $new !== $raw) {
        rewind($h);
        ftruncate($h, 0);
        fwrite($h, $new);
        fflush($h);
    }
    flock($h, LOCK_UN);
    fclose($h);
    return $result;
}

function isBlocked($ip) {
    return (bool)blockedMutate(function (array &$list) use ($ip) {
        $entry = $list[$ip] ?? null;
        if (!$entry) return false;
        if (!empty($entry['until']) && $entry['until'] < time()) {
            unset($list[$ip]);
            return false;
        }
        return true;
    });
}

function blockIp($ip, $reason = '', $ttl = 0) {
    blockedMutate(function (array &$list) use ($ip, $reason, $ttl) {
        $list[$ip] = ['ts' => time(), 'reason' => $reason, 'until' => $ttl ? time() + $ttl : 0];
        return true;
    });
}

function unblockIp($ip) {
    return blockedMutate(function (array &$list) use ($ip) {
        if (!isset($list[$ip])) return false;
        unset($list[$ip]);
        return true;
    });
}

function saveState($data) {
    global $stateFile;
    $h = @fopen($stateFile, 'c+');
    if (!$h) return false;
    flock($h, LOCK_EX);
    $json = json_encode($data);
    if ($json !== false) {
        rewind($h);
        ftruncate($h, 0);
        fwrite($h, $json);
        fflush($h);
    }
    flock($h, LOCK_UN);
    fclose($h);
    return $json !== false;
}

function loadState() {
    global $stateFile;
    if (!is_file($stateFile)) return [];
    $h = @fopen($stateFile, 'r');
    if (!$h) return [];
    flock($h, LOCK_SH);
    $raw = (string)stream_get_contents($h);
    flock($h, LOCK_UN);
    fclose($h);
    $j = json_decode($raw, true);
    return is_array($j) ? $j : [];
}
?>
