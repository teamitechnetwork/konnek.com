<?php
header('Content-Type: application/json');
$c = require __DIR__ . '/config.php';
function out($data, $code = 200) { http_response_code($code); echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE); exit; }
if (!hash_equals($c['api_key'], $_SERVER['HTTP_X_API_KEY'] ?? '')) out(['error' => 'Not allowed.'], 403);

$db = new PDO("mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4", $c['db_user'], $c['db_pass'],
  [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$p = preg_replace('/\W/', '', $c['prefix']);
function q($sql, $args = []) { global $db; $s = $db->prepare($sql); $s->execute($args); return $s; }

/* WordPress password formats: 6.8+ ($wp$...), plain bcrypt, and the older $P$ */
function check_pass($pw, $hash) {
  if (str_starts_with($hash, '$wp')) return password_verify(base64_encode(hash_hmac('sha384', trim($pw), 'wp-sha384', true)), substr($hash, 3));
  if (!str_starts_with($hash, '$P$')) return password_verify($pw, $hash);
  $a = './0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
  $rounds = 1 << strpos($a, $hash[3]);
  $salt = substr($hash, 4, 8);
  $h = md5($salt . $pw, true);
  do { $h = md5($h . $pw, true); } while (--$rounds);
  $o = ''; $i = 0;
  do {
    $v = ord($h[$i++]); $o .= $a[$v & 63];
    if ($i < 16) $v |= ord($h[$i]) << 8;
    $o .= $a[($v >> 6) & 63];
    if ($i++ >= 16) break;
    if ($i < 16) $v |= ord($h[$i]) << 16;
    $o .= $a[($v >> 12) & 63];
    if ($i++ >= 16) break;
    $o .= $a[($v >> 18) & 63];
  } while ($i < 16);
  return hash_equals($hash, substr($hash, 0, 12) . $o);
}
function is_member($id) { global $p; return q("SELECT 1 FROM {$p}usermeta WHERE user_id=? AND meta_key='gk_member' AND meta_value='1'", [$id])->fetch() !== false; }
function sign($id, $exp, $hash) { global $c; return hash_hmac('sha256', "$id.$exp.$hash", $c['secret']); }

$r = $_GET['r'] ?? '';
$in = json_decode(file_get_contents('php://input'), true) ?: [];

if ($r === 'login') {
  $name = strtolower(trim((string)($in['login'] ?? '')));
  $pw = (string)($in['password'] ?? '');
  $file = sys_get_temp_dir() . '/kn_' . hash('sha256', $c['secret'] . $name);
  $tries = is_file($file) && filemtime($file) > time() - 900 ? (int)file_get_contents($file) : 0;
  if ($tries >= 8) out(['error' => 'Too many tries. Wait 15 minutes.'], 429);
  $u = q("SELECT ID, user_pass FROM {$p}users WHERE user_login=? OR user_email=?", [$name, $name])->fetch();
  if (!$u || !(check_pass($pw, $u['user_pass']) || check_pass(addslashes($pw), $u['user_pass'])) || !is_member($u['ID'])) {
    file_put_contents($file, $tries + 1);
    out(['error' => 'Wrong login details, or the account is not approved.'], 401);
  }
  @unlink($file);
  $exp = time() + 7 * 86400;
  out(['token' => "{$u['ID']}.$exp." . sign($u['ID'], $exp, $u['user_pass'])]);
}

[$me, $exp, $sig] = array_pad(explode('.', $_SERVER['HTTP_X_SESSION'] ?? ''), 3, '');
$me = (int)$me;
$u = q("SELECT user_pass FROM {$p}users WHERE ID=?", [$me])->fetch();
if (!$u || (int)$exp < time() || !hash_equals(sign($me, (int)$exp, $u['user_pass']), $sig) || !is_member($me)) out(['error' => 'Please sign in again.'], 401);

if ($r === 'feed') {
  out(['posts' => q("SELECT x.id, x.content, x.created, u.display_name AS name FROM {$p}gk_posts x
    JOIN {$p}users u ON u.ID = x.user_id
    JOIN {$p}usermeta m ON m.user_id = u.ID AND m.meta_key='gk_member' AND m.meta_value='1'
    WHERE x.visibility='public' AND x.group_id=0 AND x.page_id=0 AND x.content<>''
      AND NOT EXISTS (SELECT 1 FROM {$p}gk_blocks b WHERE (b.user_id=? AND b.blocked_id=x.user_id) OR (b.blocked_id=? AND b.user_id=x.user_id))
    ORDER BY x.id DESC LIMIT 30", [$me, $me])->fetchAll()]);
}
if ($r === 'post' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $text = trim((string)($in['content'] ?? ''));
  if ($text === '' || strlen($text) > 5000) out(['error' => 'Write between 1 and 5000 characters.'], 422);
  q("INSERT INTO {$p}gk_posts (user_id, content, created) VALUES (?, ?, UTC_TIMESTAMP())", [$me, $text]);
  out(['ok' => true]);
}
out(['error' => 'Not found.'], 404);
