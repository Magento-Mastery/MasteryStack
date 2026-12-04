<?php
declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');

$phpVersion = htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>MasteryStack</title>
<style>
:root {
  color-scheme: dark;
  --ink: #0b100e;
  --surface: #121b17;
  --line: #26352e;
  --mint: #e8f0ec;
  --muted: #9fb5a9;
  --emerald: #2ee6a6;
}
* { box-sizing: border-box; }
body {
  margin: 0;
  min-height: 100vh;
  display: grid;
  place-items: center;
  padding: 2rem;
  background: radial-gradient(circle at 50% 0%, #16251f 0%, var(--ink) 55%);
  color: var(--mint);
  font-family: Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
}
main {
  width: min(680px, 100%);
  padding: 2.5rem;
  border: 1px solid var(--line);
  border-radius: 1rem;
  background: var(--surface);
  box-shadow: 0 24px 80px rgb(0 0 0 / 45%);
}
.eyebrow {
  margin: 0 0 1rem;
  color: var(--emerald);
  font-family: ui-monospace, "SFMono-Regular", "Cascadia Code", monospace;
  font-size: .75rem;
  letter-spacing: .14em;
  text-transform: uppercase;
}
h1 { margin: 0 0 .75rem; font-size: clamp(1.9rem, 5vw, 2.8rem); line-height: 1.1; }
p { margin: 0 0 1rem; color: var(--muted); line-height: 1.65; }
code {
  padding: .15rem .4rem;
  border: 1px solid var(--line);
  border-radius: .35rem;
  color: var(--mint);
  font-family: ui-monospace, "SFMono-Regular", "Cascadia Code", monospace;
  font-size: .85em;
}
footer {
  margin-top: 2rem;
  padding-top: 1rem;
  border-top: 1px solid var(--line);
  color: var(--muted);
  font-size: .85rem;
}
</style>
</head>
<body>
<main>
  <p class="eyebrow">MasteryStack</p>
  <h1>One stack. All your projects.</h1>
  <p>The nginx default server is running and serving this dashboard.</p>
  <p>Per-site virtual hosts keep priority for their own domains. Add one with <code>./masterystack site add &lt;domain&gt; &lt;type&gt; [php] [folder]</code>.</p>
  <footer>Served by PHP <?php echo $phpVersion; ?></footer>
</main>
</body>
</html>
