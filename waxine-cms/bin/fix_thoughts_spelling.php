<?php
/**
 * Spelling and grammar fixes in the Thoughts (posts), listed in
 * bin/thoughts_spelling.tsv as: slug, old text, new text (tab-separated).
 * Runs from deploy.sh; safe to run again. Each old text is matched with any
 * whitespace between words, as plain characters or as HTML entities, and only
 * as whole words, so a fix never applies twice. Changes body_html and excerpt.
 * Texts not found are listed (already fixed, or changed in the admin).
 */
require_once dirname(__DIR__) . '/lib/db.php';
require_once dirname(__DIR__) . '/lib/helpers.php';

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$env = (config()['site']['env'] ?? 'live') === 'staging' ? 'staging' : 'live';
// THOUGHTS_FIX_ON: 'staging' while being reviewed, 'all' once approved for live.
$thoughtsFixOn = 'staging';
if ($thoughtsFixOn !== 'all' && $thoughtsFixOn !== $env) { echo "fix_thoughts_spelling: not on $env yet\n"; return; }

$fixes = [];
foreach (file(__DIR__ . '/thoughts_spelling.tsv', FILE_IGNORE_NEW_LINES) as $line) {
    if ($line === '' || $line[0] === '#') continue;
    $p = explode("\t", $line);
    if (count($p) === 3) $fixes[$p[0]][] = [$p[1], $p[2]];
}

// Longer texts first, so a phrase is fixed before a single word inside it.
foreach ($fixes as &$list) { usort($list, fn ($a, $b) => mb_strlen($b[0]) <=> mb_strlen($a[0])); }
unset($list);

$ent = ['&' => '&amp;', '’' => '&rsquo;', '‘' => '&lsquo;', '“' => '&ldquo;', '”' => '&rdquo;', '"' => '&quot;', '…' => '&hellip;', 'é' => '&eacute;'];

function fix_pattern(string $text): string {
    $q = preg_quote($text, '/');
    $q = preg_replace('/(\\\\ |\s)+/u', '\s+', $q);
    $pre  = preg_match('/^\p{L}/u', $text) ? '(?<!\p{L})' : '';
    $post = preg_match('/\p{L}$/u', $text) ? '(?!\p{L})' : '';
    return '/' . $pre . $q . $post . '/u';
}

$changed = 0; $missing = [];
foreach ($fixes as $slug => $list) {
    $row = q1('SELECT id, body_html, excerpt FROM posts WHERE slug = ?', [$slug]);
    if (!$row) { $missing[] = "$slug: post not found"; continue; }
    $body = $row['body_html']; $excerpt = $row['excerpt'];
    foreach ($list as [$old, $new]) {
        $hit = false;
        foreach ([[$old, $new], [strtr($old, $ent), strtr($new, $ent)]] as [$o, $n]) {
            $pat = fix_pattern($o);
            $rep = str_replace(['\\', '$'], ['\\\\', '\\$'], $n);
            $b2 = preg_replace($pat, $rep, $body, -1, $c1);
            $e2 = preg_replace($pat, $rep, $excerpt, -1, $c2);
            if ($c1 || $c2) { $body = $b2; $excerpt = $e2; $hit = true; break; }
        }
        if (!$hit) $missing[] = "$slug: $old";
    }
    if ($body !== $row['body_html'] || $excerpt !== $row['excerpt']) {
        exec_sql('UPDATE posts SET body_html = ?, excerpt = ? WHERE id = ?', [$body, $excerpt, $row['id']]);
        $changed++;
    }
}
echo "fix_thoughts_spelling: $changed posts changed\n";
if ($missing) echo "not found (already fixed or changed):\n  " . implode("\n  ", $missing) . "\n";
