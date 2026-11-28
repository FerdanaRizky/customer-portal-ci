<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login Admin - Customer Portal</title>
<link rel="stylesheet" href="<?= base_url('assets/admin/admin.css') ?>">
</head>
<body>
<main class="wrap">
<section class="card" id="login">
 <h2>Login Admin</h2>
 <form id="loginForm">
  <div class="field"><label for="username">Username</label><input id="username" type="text" required autocomplete="username"></div>
  <div class="field"><label for="password">Password</label><input id="password" type="password" required autocomplete="current-password"></div>
  <button type="submit" id="loginSubmit">Masuk</button>
 </form>
 <p class="message" id="loginMsg" aria-live="polite"></p>
</section>
</main>
<script src="<?= base_url('assets/admin/login.js') ?>"></script>
</body>
</html>
