<?php
$base = '';
$siteName = setting($pdo, 'site_name', 'TASK AD MAISON');
?><!doctype html>
<html lang="bn">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#09111f">
  <title><?= e($pageTitle ?? $siteName) ?> — <?= e($siteName) ?></title>
  <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/assets/css/app.css?v=10">
</head>
<body>
