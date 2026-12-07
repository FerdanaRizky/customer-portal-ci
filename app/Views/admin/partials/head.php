<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= esc($pageTitle ?? 'Admin Customer Portal') ?></title>
<link rel="icon" type="image/svg+xml" href="<?= base_url('favicon.svg') ?>">
<script>
(function(){
    try {
        const saved = localStorage.getItem('admin-theme');
        document.documentElement.dataset.theme =
            saved === 'light' ? 'light' : 'dark';
    } catch(e) {
        document.documentElement.dataset.theme = 'dark';
    }
})();
</script>
<link rel="stylesheet" href="<?= base_url('assets/admin/admin.css') . '?v=20261208-health-telegram-diagnostics-v1' ?>">
<?php if (($pageKey ?? '') === 'network-map'): ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<?php endif; ?>
</head>
<body data-admin-page="<?= esc($pageKey ?? '') ?>">
<main class="wrap">
