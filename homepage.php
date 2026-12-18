<?php
// Keep the existing HTML intact; negotiate a static Markdown alternate.
header('Vary: Accept', false);
header('Link: <https://zulfihuda.com/llms.txt>; rel="describedby"; type="text/plain", <https://zulfihuda.com/index.md>; rel="alternate"; type="text/markdown"');
$accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
$qualities = ['text/markdown' => 0.0, 'text/html' => 0.0];
foreach (explode(',', $accept) as $range) {
    $parts = array_map('trim', explode(';', $range));
    $type = array_shift($parts);
    $q = 1.0;
    foreach ($parts as $part) { if (preg_match('/^q=([0-9.]+)$/', $part, $m)) { $q = (float)$m[1]; } }
    if (array_key_exists($type, $qualities)) { $qualities[$type] = max(0, min(1, $q)); }
}
$markdown = $qualities['text/markdown'] > 0 && $qualities['text/markdown'] >= $qualities['text/html'];
header('Content-Type: ' . ($markdown ? 'text/markdown' : 'text/html') . '; charset=utf-8');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') { readfile(__DIR__ . ($markdown ? '/index.md' : '/index.html')); }
