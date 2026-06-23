<?php
$ADMIN_PASSWORD = '5bs';
$TEXT_DIR  = __DIR__ . '/text/';
$FILE_DIR  = __DIR__ . '/files/';
$TOKEN_LEN = 8;
$MAX_BYTES = 100 * 1024 * 1024; // File size limit: 100MB
$BLOCKED   = ['htaccess', 'phtml', 'php', 'php3', 'php4', 'php5', 'phar'];

$HT_TEXT = "php_flag engine off\n";
$HT_FILE = "php_flag engine off\n<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n";

function base_url() {
  $s = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
  return $s . $_SERVER['HTTP_HOST'] . $_SERVER['SCRIPT_NAME'];
}
function ensure($d, $ht) {
  if (!is_dir($d)) mkdir($d, 0755, true);
  if (!file_exists($d . '.htaccess')) file_put_contents($d . '.htaccess', $ht);
}
function human($b) {
  $u = ['B','KB','MB','GB']; $i = 0;
  while ($b >= 1024 && $i < 3) { $b /= 1024; $i++; }
  return round($b, $i ? 1 : 0) . ' ' . $u[$i];
}
function clean_name($s) {
  return ltrim(str_replace(['/','\\'], '_', preg_replace('/[\x00-\x1F]/', '', basename((string)$s))), '.');
}
function unique_path($dir, $name) {
  $t = $dir . $name;
  if (!file_exists($t)) return [$name, $t];
  $b = pathinfo($name, PATHINFO_FILENAME);
  $e = pathinfo($name, PATHINFO_EXTENSION);
  $e = $e !== '' ? '.' . $e : '';
  $i = 1;
  do { $name = $b . ' (' . $i++ . ')' . $e; $t = $dir . $name; } while (file_exists($t));
  return [$name, $t];
}
function out($s, $code = 200) {
  http_response_code($code);
  header('Content-Type: text/plain; charset=utf-8');
  echo $s; exit;
}

/* Shared <head>: tokens, base styles, buttons, and cards used by both pages. */
function head_html($title, $css = '') {
  $base = <<<CSS
  :root {
    --brand: #0ea5e9; --brand-h: #0284c7;
    --ink: #0f172a; --muted: #64748b; --danger: #ef4444;
    --card: rgba(255,255,255,0.65); --border: rgba(255,255,255,0.7);
    --shadow: 0 10px 40px -10px rgba(15,23,42,.1);
    --r: 20px; --rs: 12px; --tr: .2s cubic-bezier(.4,0,.2,1);
  }
  * { box-sizing: border-box; }
  body { margin: 0; padding: 40px 20px 60px; font-family: 'Plus Jakarta Sans', sans-serif; color: var(--ink);
    background: radial-gradient(circle at 15% 55%, rgba(186,230,253,.6), transparent 50%),
                radial-gradient(circle at 85% 25%, rgba(204,251,241,.6), transparent 50%),
                linear-gradient(135deg, #f0f9ff 0%, #e0f7fa 100%);
    background-attachment: fixed; min-height: 100vh; -webkit-font-smoothing: antialiased; }
  body.lock { overflow: hidden; }
  .btn { appearance: none; border: none; cursor: pointer; font-family: inherit; font-weight: 600; font-size: 14px;
    padding: 11px 18px; border-radius: var(--rs); display: inline-flex; align-items: center; justify-content: center; gap: 7px; transition: var(--tr); white-space: nowrap; }
  .btn:active { transform: scale(.98); }
  .btn-primary { background: var(--brand); color: #fff; box-shadow: 0 4px 12px rgba(14,165,233,.3); }
  .btn-primary:hover { background: var(--brand-h); transform: translateY(-1px); }
  .btn-ghost { background: rgba(255,255,255,.6); color: var(--ink); border: 1px solid rgba(203,213,225,.5); }
  .btn-ghost:hover { background: #fff; border-color: var(--brand); color: var(--brand); box-shadow: 0 4px 12px rgba(14,165,233,.1); }
  .btn-danger { background: rgba(239,68,68,.1); color: var(--danger); border: 1px solid rgba(239,68,68,.3); }
  .btn-danger:hover { background: var(--danger); color: #fff; border-color: var(--danger); box-shadow: 0 4px 12px rgba(239,68,68,.2); }

  .card { background: var(--card); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px);
    border: 1px solid var(--border); border-radius: var(--r); box-shadow: var(--shadow); padding: 24px; }

  /* SweetAlert2 customization to match the glassmorphism theme */
  div:where(.swal2-container) div:where(.swal2-popup) {
    background: rgba(255, 255, 255, 0.75) !important; backdrop-filter: blur(20px) !important; -webkit-backdrop-filter: blur(20px) !important;
    border: 1px solid var(--border) !important; border-radius: 24px !important; box-shadow: var(--shadow) !important;
    font-family: 'Plus Jakarta Sans', sans-serif !important; color: var(--ink) !important;
  }
  div:where(.swal2-container) .swal2-actions { gap: 12px; }
  div:where(.swal2-container) input.swal2-input {
    background: rgba(255, 255, 255, 0.5) !important; border: 1px solid rgba(203, 213, 225, 0.8) !important;
    border-radius: var(--rs) !important; color: var(--ink) !important; padding: 12px 16px !important; font-size: 15px !important; transition: var(--tr);
  }
  div:where(.swal2-container) input.swal2-input:focus {
    background: #fff !important; border-color: var(--brand) !important; box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.15) !important;
  }
CSS;
  return '<meta charset="UTF-8">'
    . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
    . '<title>' . $title . '</title>'
    . '<link rel="preconnect" href="https://fonts.googleapis.com">'
    . '<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">'
    . '<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>'
    . "<style>\n" . $base . "\n" . $css . "</style>";
}

switch ($_GET['action'] ?? '') {

  case 'upload':
    ensure($TEXT_DIR, $HT_TEXT);
    $text = trim($_POST['text'] ?? '');
    if ($text === '') out('Text is empty.', 400);
    $raw = preg_replace('/\.txt$/i', '', clean_name($_POST['name'] ?? ''));
    $fname = ($raw !== '' ? $raw : substr(bin2hex(random_bytes(16)), 0, $TOKEN_LEN)) . '.txt';
    [$fname, $path] = unique_path($TEXT_DIR, $fname);
    file_put_contents($path, $text);
    out(base_url() . '?view=' . rawurlencode($fname));

  case 'upload_file':
    ensure($FILE_DIR, $HT_FILE);
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) out('Upload failed.', 400);
    if ($_FILES['file']['size'] > $MAX_BYTES) out('File exceeds ' . human($MAX_BYTES) . '.', 413);
    $name = clean_name($_FILES['file']['name']);
    if ($name === '') $name = 'file';
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    global $BLOCKED;
    if (in_array($ext, $BLOCKED, true)) out("Type .$ext is not allowed.", 403);
    [$name, $path] = unique_path($FILE_DIR, $name);
    if (!move_uploaded_file($_FILES['file']['tmp_name'], $path)) out('Failed to save.', 500);
    out(base_url() . '?action=get&f=' . rawurlencode($name));

  case 'get':
    $f = basename($_GET['f'] ?? '');
    $path = $FILE_DIR . $f;
    if ($f === '' || $f === '.htaccess' || !is_file($path)) out('File not found.', 404);
    $safe = str_replace(["\r","\n",'"','\\'], '_', $f);
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $safe . '"');
    header('Content-Length: ' . filesize($path));
    readfile($path); exit;

  case 'list':
    ensure($TEXT_DIR, $HT_TEXT);
    ensure($FILE_DIR, $HT_FILE);
    header('Content-Type: application/json; charset=utf-8');
    $r = [];
    foreach (glob($TEXT_DIR . '*.txt') ?: [] as $f) {
      $n = basename($f);
      $r[] = ['name' => $n, 'size' => human(filesize($f)), 'url' => base_url() . '?view=' . rawurlencode($n), 'type' => 'text'];
    }
    foreach (glob($FILE_DIR . '*') ?: [] as $f) {
      if (!is_file($f)) continue;
      $n = basename($f);
      $r[] = ['name' => $n, 'size' => human(filesize($f)), 'url' => base_url() . '?action=get&f=' . rawurlencode($n), 'type' => 'file'];
    }
    echo json_encode($r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit;

  case 'delete':
    if (($_POST['password'] ?? '') !== $ADMIN_PASSWORD) out('Wrong password!', 403);
    if (isset($_POST['name'])) {
      $name = basename($_POST['name']);
      $dir  = ($_POST['type'] ?? '') === 'file' ? $FILE_DIR : $TEXT_DIR;
      $path = $dir . $name;
      if ($name === '' || $name === '.htaccess' || !is_file($path)) out('Item not found.', 404);
      $ok = @unlink($path);
      out($ok ? 'Item deleted.' : 'Failed to delete.', $ok ? 200 : 500);
    }
    $c = 0;
    foreach ([$TEXT_DIR, $FILE_DIR] as $d) {
      if (!is_dir($d)) continue;
      foreach (glob($d . '*') ?: [] as $f) if (is_file($f) && @unlink($f)) $c++;
    }
    out("$c item(s) successfully deleted.");
}

// ?view=filename.txt — show the text content
if (isset($_GET['view'])) {
  $f = basename($_GET['view']);
  $path = $TEXT_DIR . $f;
  if ($f === '' || !is_file($path) || pathinfo($f, PATHINFO_EXTENSION) !== 'txt') {
    http_response_code(404);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Not Found</title></head><body><p>Paste not found.</p><a href="' . htmlspecialchars(strtok(base_url(), '?')) . '">← Back</a></body></html>';
    exit;
  }
  $content = htmlspecialchars(file_get_contents($path));
  $name    = htmlspecialchars($f);
  $home    = htmlspecialchars(strtok(base_url(), '?'));
  $view_css = <<<CSS
  .wrap { max-width: 740px; margin: 0 auto; }
  .top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 12px; }
  .brand { font-size: 22px; font-weight: 800; color: var(--ink); text-decoration: none; }
  .brand span { color: var(--brand); }
  .filename { font-size: 13px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .05em; margin: 0 0 14px; }
  pre { margin: 0; white-space: pre-wrap; word-break: break-word; font-family: 'Courier New', monospace; font-size: 14px; line-height: 1.7; color: var(--ink); max-height: 70vh; overflow-y: auto; }
CSS;
?><!DOCTYPE html>
<html lang="en">
<head>
<?= head_html($name . ' — Simple Paste', $view_css) ?>
</head>
<body>
<div class="wrap">
  <div class="top">
    <a class="brand" href="<?= $home ?>">Simple<span>Paste</span></a>
    <div style="display:flex;gap:8px;">
      <button class="btn btn-primary" onclick="copyText()">Copy Text</button>
      <a class="btn btn-ghost" href="<?= $home ?>">← Back</a>
    </div>
  </div>
  <div class="card">
    <p class="filename"><?= $name ?></p>
    <pre id="content"><?= $content ?></pre>
  </div>
</div>
<script>
function copyText() {
  const t = document.getElementById('content').innerText;
  navigator.clipboard?.writeText(t).catch(() => {
    const el = document.createElement('textarea'); el.value = t;
    document.body.appendChild(el); el.select(); document.execCommand('copy'); el.remove();
  });
  Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Text copied!', showConfirmButton: false, timer: 2000 });
}
</script>
</body>
</html><?php
  exit;
}
$main_css = <<<CSS
  .wrap { max-width: 780px; margin: 0 auto; display: flex; flex-direction: column; gap: 24px; }
  .hero { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; flex-wrap: wrap; }
  h1 { margin: 0; font-size: 30px; font-weight: 800; letter-spacing: -.03em; }
  h1 span { color: var(--brand); }
  .sub { margin: 4px 0 0; color: var(--muted); font-size: 14px; }
  .label { font-size: 12px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .06em; margin: 0 0 14px; }

  textarea, .name-input { width: 100%; font-family: inherit; color: var(--ink);
    background: rgba(255,255,255,.5); border: 1px solid rgba(203,213,225,.6);
    border-radius: var(--rs); outline: none; transition: var(--tr); }
  textarea { min-height: 180px; resize: vertical; padding: 14px; font-size: 14px; line-height: 1.7; margin-top: 12px; }
  .name-input { padding: 11px 14px; font-size: 14px; }
  textarea::placeholder, .name-input::placeholder { color: #94a3b8; }
  textarea:focus, .name-input:focus { background: #fff; border-color: var(--brand); box-shadow: 0 0 0 3px rgba(14,165,233,.15); }

  .row-actions { display: flex; gap: 10px; margin-top: 14px; flex-wrap: wrap; }
  .btn:disabled { opacity: .65; cursor: not-allowed; }
  .btn:disabled:hover { transform: none; }
  .btn-primary:disabled:hover { background: var(--brand); }

  .spinner { width: 15px; height: 15px; border: 2px solid rgba(255,255,255,.4); border-top-color: #fff;
    border-radius: 50%; animation: spin .6s linear infinite; }
  @keyframes spin { to { transform: rotate(360deg); } }

  .up-wrap { display: none; margin-top: 14px; }
  .up-wrap.show { display: block; animation: fin .2s ease; }
  .up-track { height: 8px; border-radius: 999px; background: rgba(203,213,225,.45); overflow: hidden; }
  .up-fill { height: 100%; width: 0; border-radius: 999px; transition: width .15s ease;
    background: linear-gradient(90deg, var(--brand), var(--brand-h)); background-size: 200% 100%;
    animation: flow 1.1s linear infinite; }
  @keyframes flow { from { background-position: 200% 0; } to { background-position: 0 0; } }
  .up-info { display: flex; justify-content: space-between; margin-top: 8px; font-size: 12px; font-weight: 600; color: var(--muted); }

  .result { display: none; margin-top: 14px; padding: 12px 14px; border-radius: var(--rs);
    background: rgba(224,242,254,.6); border: 1px solid rgba(186,230,253,.8); align-items: center; gap: 10px; }
  .result.show { display: flex; }
  .result .link { flex: 1; min-width: 0; font-size: 13px; font-family: monospace; color: var(--brand-h); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

  .ibtn { background: rgba(255,255,255,.6); color: var(--muted); border: 1px solid rgba(203,213,225,.5);
    padding: 7px 12px; border-radius: 9px; font-size: 12px; font-weight: 600; cursor: pointer; text-decoration: none;
    display: inline-flex; align-items: center; justify-content: center; transition: var(--tr); white-space: nowrap; font-family: inherit; }
  .ibtn:hover { color: var(--brand); background: #fff; border-color: var(--brand); }
  .ibtn.d:hover { color: var(--danger); border-color: var(--danger); background: #fef2f2; }

  .drop { margin-top: 8px; border: 2px dashed rgba(148,163,184,.4); border-radius: var(--rs);
    background: rgba(255,255,255,.3); padding: 28px 16px; text-align: center; cursor: pointer; transition: var(--tr); }
  .drop:hover, .drop.over { border-color: var(--brand); background: rgba(255,255,255,.7); }
  .drop .di { font-size: 26px; margin-bottom: 8px; }
  .drop .dm { font-weight: 600; font-size: 15px; }
  .drop .dh { color: var(--muted); font-size: 13px; margin-top: 4px; }
  .drop .picked { color: var(--brand); font-weight: 700; }

  footer { text-align: center; color: var(--muted); font-size: 13px; font-weight: 500; }

  /* Overlay and paste-list modal — glassmorphism style */
  .overlay { position: fixed; inset: 0; z-index: 50; display: none; align-items: center; justify-content: center;
    padding: 20px; background: rgba(15,23,42,.4); backdrop-filter: blur(6px); -webkit-backdrop-filter: blur(6px); }
  .overlay.show { display: flex; animation: fin .2s ease; }
  @keyframes fin { from { opacity: 0; } to { opacity: 1; } }

  .modal { background: rgba(255, 255, 255, 0.55); backdrop-filter: blur(24px); -webkit-backdrop-filter: blur(24px);
    border: 1px solid rgba(255, 255, 255, 0.8); border-radius: 24px; width: 100%; max-width: 620px;
    max-height: 86vh; display: flex; flex-direction: column; overflow: hidden;
    box-shadow: 0 24px 50px -12px rgba(15,23,42,.2);
    animation: pop .28s cubic-bezier(.34,1.56,.64,1); }
  @keyframes pop { from { opacity: 0; transform: scale(.95) translateY(16px); } to { opacity: 1; transform: none; } }

  .mhead { flex: none; display: flex; align-items: center; justify-content: space-between; padding: 22px 26px; border-bottom: 1px solid rgba(255, 255, 255, 0.6); background: rgba(255, 255, 255, 0.3); }
  .mhead h3 { margin: 0; font-size: 18px; font-weight: 800; color: var(--ink); }
  .mhead .cnt { color: var(--brand); font-weight: 700; font-size: 13px; background: rgba(255,255,255,.7); padding: 4px 12px; border-radius: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); }
  .xbtn { appearance: none; border: none; background: rgba(255,255,255,.6); color: var(--muted); width: 36px; height: 36px; border-radius: 12px; font-size: 16px; cursor: pointer; transition: var(--tr); display: grid; place-items: center; border: 1px solid rgba(255, 255, 255, 0.8); box-shadow: 0 2px 6px rgba(0,0,0,0.03); }
  .xbtn:hover { background: var(--danger); color: #fff; border-color: var(--danger); transform: rotate(90deg); }

  .mbody { flex: 1; overflow-y: auto; padding: 20px 26px; display: flex; flex-direction: column; gap: 12px; }
  .mbody::-webkit-scrollbar { width: 8px; }
  .mbody::-webkit-scrollbar-track { background: transparent; }
  .mbody::-webkit-scrollbar-thumb { background: rgba(148,163,184,.3); border-radius: 10px; }
  .mbody::-webkit-scrollbar-thumb:hover { background: rgba(148,163,184,.5); }

  .mrow { display: flex; align-items: center; gap: 16px; padding: 16px; background: rgba(255, 255, 255, 0.6); border: 1px solid rgba(255, 255, 255, 0.8); border-radius: 16px; transition: var(--tr); box-shadow: 0 4px 15px -5px rgba(0,0,0,0.03); }
  .mrow:hover { background: rgba(255, 255, 255, 0.9); transform: translateY(-2px); box-shadow: 0 8px 25px -8px rgba(14,165,233,0.15); border-color: rgba(255, 255, 255, 1); }

  .badge { flex: none; width: 44px; height: 44px; border-radius: 12px; display: grid; place-items: center; font-size: 18px; background: #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.03); border: 1px solid rgba(241,245,249,1); }
  .badge.t { color: var(--brand); }
  .badge.f { color: #10b981; }
  .meta { flex: 1; min-width: 0; }
  .mname { font-weight: 700; font-size: 14px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-bottom: 4px; }
  .mname a { color: var(--ink); text-decoration: none; transition: color .2s ease; }
  .mname a:hover { color: var(--brand); }
  .msize { color: var(--muted); font-size: 12px; font-weight: 500; }
  .mops { display: flex; gap: 8px; flex: none; }

  .empty { text-align: center; color: var(--muted); padding: 50px 0; font-size: 15px; font-weight: 500; }
  .mfoot { flex: none; padding: 18px 26px; border-top: 1px solid rgba(255, 255, 255, 0.6); background: rgba(255,255,255,.3); text-align: right; }

  @media (max-width: 560px) {
    h1 { font-size: 24px; }
    .card { padding: 18px; }
    .hero-btn { width: 100%; justify-content: center; }
    .mrow { flex-wrap: wrap; }
    .mops { width: 100%; display: grid; grid-template-columns: repeat(3, 1fr); margin-top: 4px; }
    .mhead, .mbody, .mfoot { padding-left: 20px; padding-right: 20px; }
  }
CSS;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?= head_html('Simple Paste', $main_css) ?>
</head>
<body>
<div class="wrap">
  <header class="hero">
    <div>
      <h1>Simple<span>Paste</span></h1>
      <p class="sub">Save text or upload files, then share the link.</p>
    </div>
    <button class="btn btn-ghost hero-btn" onclick="openList()">View Paste List</button>
  </header>

  <section class="card">
    <p class="label">Text</p>
    <input type="text" id="pasteName" class="name-input" placeholder="Paste name (optional — leave blank for a random name)" />
    <textarea id="text" placeholder="Write or paste your text here…"></textarea>
    <div class="row-actions">
      <button class="btn btn-primary" onclick="uploadText()">Save &amp; Copy Link</button>
      <button class="btn btn-ghost" onclick="clearText()">Clear</button>
    </div>
    <div class="result" id="textResult">
      <span class="link" id="textLink"></span>
      <button class="ibtn" onclick="copyVal('textLink')">Copy</button>
      <a class="ibtn" id="textOpen" href="#" target="_blank">Open</a>
    </div>
  </section>

  <section class="card">
    <p class="label">File <span style="text-transform:none;font-weight:500;">(max. 100 MB)</span></p>
    <div class="drop" id="drop" onclick="fileInput.click()">
      <div class="di">&#x2601;</div>
      <div class="dm" id="dropMain">Drag a file here or click to select</div>
      <div class="dh" id="dropHint">Supports all file formats</div>
    </div>
    <input type="file" id="fileInput" hidden />
    <div class="row-actions">
      <button class="btn btn-primary" id="fileUploadBtn" onclick="uploadFile()">Upload File</button>
      <button class="btn btn-ghost" onclick="clearFile()">Clear</button>
    </div>
    <div class="up-wrap" id="fileProgress">
      <div class="up-track"><div class="up-fill" id="fileFill"></div></div>
      <div class="up-info"><span id="filePct">0%</span><span id="fileBytes"></span></div>
    </div>
    <div class="result" id="fileResult">
      <span class="link" id="fileLink"></span>
      <button class="ibtn" onclick="copyVal('fileLink')">Copy</button>
      <a class="ibtn" id="fileOpen" href="#" target="_blank">Download</a>
    </div>
  </section>

  <footer>© <?= date('Y') ?> Simple Paste · Itsanewdawnnn</footer>
</div>

<!-- Overlay & paste list modal -->
<div class="overlay" id="overlay" onclick="if(event.target===this)closeList()">
  <div class="modal" role="dialog">
    <div class="mhead">
      <div style="display:flex;align-items:center;gap:12px;">
        <h3>Paste List</h3>
        <span class="cnt" id="listCount">0</span>
      </div>
      <button class="xbtn" onclick="closeList()" title="Close">&#x2715;</button>
    </div>
    <div class="mbody" id="listBody"></div>
    <div class="mfoot">
      <button class="btn btn-danger" onclick="deleteAll()">Delete All</button>
    </div>
  </div>
</div>

<script>
  const $ = id => document.getElementById(id);
  let sessionPass = null, currentList = [];

  function showToast(msg, type = 'success') {
    Swal.fire({
      toast: true,
      position: 'top-end',
      icon: type,
      title: msg,
      showConfirmButton: false,
      timer: 2500,
      timerProgressBar: true,
      showCloseButton: true
    });
  }

  async function copy(str) {
    try { await navigator.clipboard.writeText(str); }
    catch { const t = document.createElement('textarea'); t.value = str; document.body.appendChild(t); t.select(); document.execCommand('copy'); t.remove(); }
  }
  function copyVal(id) { copy($(id).textContent); showToast('Link copied', 'success'); }

  function esc(s) { return s.replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c])); }

  // Single entry point for all network requests
  async function send(url, opts) {
    try { const res = await fetch(url, opts); return { res, text: await res.text() }; }
    catch { showToast('Network error', 'error'); return null; }
  }

  function showResult(p, url, label) {
    $(p + 'Link').textContent = url;
    const a = $(p + 'Open'); a.href = url; a.textContent = label;
    $(p + 'Result').classList.add('show');
  }

  async function doUpload(url, opts, panel, label, okMsg) {
    const r = await send(url, opts); if (!r) return;
    if (!r.res.ok) { showToast('Failed: ' + r.text, 'error'); return; }
    showResult(panel, r.text, label); copy(r.text); showToast(okMsg, 'success');
    if ($('overlay').classList.contains('show')) loadList();
  }

  function clearText() { $('text').value = ''; $('pasteName').value = ''; $('textResult').classList.remove('show'); }
  function uploadText() {
    const text = $('text').value.trim();
    if (!text) return showToast('Text is still empty', 'warning');
    doUpload('?action=upload',
      { method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'text=' + encodeURIComponent(text) + '&name=' + encodeURIComponent($('pasteName').value.trim()) },
      'text', 'Open', 'Saved & link copied');
  }

  const fileInput = $('fileInput'), drop = $('drop');
  fileInput.addEventListener('change', showPicked);
  ['dragenter','dragover'].forEach(e => drop.addEventListener(e, ev => { ev.preventDefault(); drop.classList.add('over'); }));
  ['dragleave','drop'].forEach(e => drop.addEventListener(e, ev => { ev.preventDefault(); drop.classList.remove('over'); }));
  drop.addEventListener('drop', ev => { if (ev.dataTransfer.files.length) { fileInput.files = ev.dataTransfer.files; showPicked(); } });

  function showPicked() {
    if (!fileInput.files.length) return clearFile();
    $('dropMain').innerHTML = 'Selected: <span class="picked">' + esc(fileInput.files[0].name) + '</span>';
    $('dropHint').textContent = (fileInput.files[0].size / 1048576).toFixed(2) + ' MB';
  }
  function clearFile() {
    fileInput.value = '';
    $('dropMain').textContent = 'Drag a file here or click to select';
    $('dropHint').textContent = 'Supports all file formats';
    $('fileResult').classList.remove('show');
  }
  function uploadFile() {
    if (!fileInput.files.length) return showToast('Please select a file first', 'warning');
    const file = fileInput.files[0];
    const fd = new FormData(); fd.append('file', file);
    setFileUploading(true);
    setProgress(0, file.size);
    sendUpload('?action=upload_file', fd, setProgress).then(r => {
      setFileUploading(false);
      hideProgress();
      if (!r) return showToast('Network error', 'error');
      if (!r.ok) return showToast('Failed: ' + r.text, 'error');
      showResult('file', r.text, 'Download'); copy(r.text); showToast('Uploaded & link copied', 'success');
      if ($('overlay').classList.contains('show')) loadList();
    });
  }

  function sendUpload(url, fd, onProgress) {
    return new Promise(resolve => {
      const xhr = new XMLHttpRequest();
      xhr.open('POST', url);
      xhr.upload.onprogress = e => { if (e.lengthComputable) onProgress(e.loaded, e.total); };
      xhr.onload  = () => resolve({ ok: xhr.status >= 200 && xhr.status < 300, text: xhr.responseText });
      xhr.onerror = () => resolve(null);
      xhr.send(fd);
    });
  }

  function setFileUploading(on) {
    const b = $('fileUploadBtn');
    b.disabled = on;
    b.innerHTML = on ? '<span class="spinner"></span> Uploading…' : 'Upload File';
  }
  function setProgress(loaded, total) {
    const pct = total ? Math.round(loaded / total * 100) : 0;
    $('fileProgress').classList.add('show');
    $('fileFill').style.width = pct + '%';
    $('filePct').textContent  = pct + '%';
    $('fileBytes').textContent = pct >= 100 ? 'Processing on server…' : humanJS(loaded) + ' / ' + humanJS(total);
  }
  function hideProgress() {
    setTimeout(() => { $('fileProgress').classList.remove('show'); $('fileFill').style.width = '0'; }, 500);
  }
  function humanJS(b) {
    const u = ['B','KB','MB','GB']; let i = 0;
    while (b >= 1024 && i < 3) { b /= 1024; i++; }
    return (i ? b.toFixed(1) : b) + ' ' + u[i];
  }

  async function openList() { await loadList(); $('overlay').classList.add('show'); document.body.classList.add('lock'); }
  function closeList() { $('overlay').classList.remove('show'); document.body.classList.remove('lock'); }
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && $('overlay').classList.contains('show') && !Swal.isVisible()) {
        closeList();
    }
  });

  async function loadList() {
    const r = await send('?action=list'); if (!r) return;
    try { currentList = JSON.parse(r.text); } catch { currentList = []; }
    $('listCount').textContent = currentList.length + ' Items';
    if (!currentList.length) { $('listBody').innerHTML = '<div class="empty">No data saved yet.</div>'; return; }
    $('listBody').innerHTML = currentList.map((it, i) => {
      const f = it.type === 'file';
      return `<div class="mrow">
        <div class="badge ${f ? 'f' : 't'}">${f ? '&#x1F4CE;' : '&#x1F4C4;'}</div>
        <div class="meta">
          <div class="mname"><a href="${it.url}" target="_blank">${esc(it.name)}</a></div>
          <div class="msize">${it.size} &middot; ${f ? 'File' : 'Text'}</div>
        </div>
        <div class="mops">
          <button class="ibtn" data-act="copy" data-i="${i}">Copy</button>
          <a class="ibtn" href="${it.url}" target="_blank">Open</a>
          <button class="ibtn d" data-act="del" data-i="${i}">Delete</button>
        </div>
      </div>`;
    }).join('');
  }

  $('listBody').addEventListener('click', e => {
    const b = e.target.closest('[data-act]'); if (!b) return;
    const it = currentList[+b.dataset.i]; if (!it) return;
    if (b.dataset.act === 'copy') { copy(it.url); showToast('Copied', 'success'); }
    else deleteItem(it);
  });

  async function getPass() {
    if (sessionPass !== null) return sessionPass;
    const { value: pass } = await Swal.fire({
      title: 'Admin Access',
      text: 'Enter the admin password to continue.',
      input: 'password',
      inputPlaceholder: 'Password...',
      icon: 'lock',
      showCancelButton: true,
      confirmButtonText: 'Verify',
      cancelButtonText: 'Cancel',
      customClass: { confirmButton: 'btn btn-primary', cancelButton: 'btn btn-ghost' },
      buttonsStyling: false
    });
    return pass || null;
  }

  async function sendDelete(extra) {
    const p = await getPass(); if (p === null) return null;
    const r = await send('?action=delete',
      { method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'password=' + encodeURIComponent(p) + extra });
    if (!r) return null;
    if (r.res.status === 403) { sessionPass = null; showToast('Wrong password', 'error'); return null; }
    sessionPass = p;
    if (!r.res.ok) { showToast('Failed: ' + r.text, 'error'); return null; }
    return r.text;
  }

  // Delete a single item — prompts directly for the admin password, no extra confirmation dialog
  async function deleteItem(it) {
    const r = await sendDelete('&type=' + encodeURIComponent(it.type) + '&name=' + encodeURIComponent(it.name));
    if (r !== null) { showToast(r, 'success'); loadList(); }
  }

  // Delete all — uses a confirmation dialog as extra safety since this is a bulk action
  async function deleteAll() {
    if (!currentList.length) return showToast('No data to delete', 'info');

    const conf = await Swal.fire({
      title: 'Delete ALL Pastes?',
      text: 'This action will delete all files and texts. It cannot be undone!',
      icon: 'error',
      showCancelButton: true,
      confirmButtonText: 'Yes, Delete All!',
      cancelButtonText: 'Cancel',
      customClass: { confirmButton: 'btn btn-danger', cancelButton: 'btn btn-ghost' },
      buttonsStyling: false
    });
    if (!conf.isConfirmed) return;

    const r = await sendDelete('');
    if (r !== null) { showToast(r, 'success'); loadList(); }
  }
</script>
</body>
</html>