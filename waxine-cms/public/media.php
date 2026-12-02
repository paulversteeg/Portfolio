<?php
/**
 * Serves a protected case image (protected/work/<f>) to a reader who has
 * unlocked the wall (lib/access.php). Everyone else gets 403, so the real
 * image never leaves the server for a locked reader.
 */
require_once __DIR__ . '/inc/bootstrap.php';

$f = (string) ($_GET['f'] ?? '');
$file = dirname(__DIR__) . '/protected/work/' . $f;
if (!preg_match('/^[a-z0-9][a-z0-9._-]*\.(svg|jpg|jpeg|png|webp)$/i', $f) || !is_file($file)) { http_response_code(404); exit; }
if (!access_current()) { http_response_code(403); header('Cache-Control: no-store'); exit; }

$types = ['svg' => 'image/svg+xml', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
header('Content-Type: ' . $types[strtolower(pathinfo($f, PATHINFO_EXTENSION))]);
header('Cache-Control: private, max-age=3600');
header('X-Robots-Tag: noindex, noimageindex');
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . filesize($file));
readfile($file);
