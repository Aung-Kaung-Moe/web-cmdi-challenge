<?php
declare(strict_types=1);
session_start();

if (!isset($_SESSION['cwd'])) {
  // Start deep: need 5x `cd ..` to reach `/`
  $_SESSION['cwd'] = ['home','ctf','app','public','deep'];
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Baby CMDI</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <main class="wrap">
    <h1>Baby CMDI</h1>

    <form id="cmdForm" class="cmd-form" autocomplete="off">
      <input id="cmdInput" type="text" name="cmd" placeholder="command..." spellcheck="false" required>
      <button type="submit">Execute</button>
    </form>

    <pre id="output" class="output">waiting…</pre>
    <div id="status" class="status">status: <b>idle</b></div>
  </main>

  <script src="app.js"></script>
</body>
</html>
