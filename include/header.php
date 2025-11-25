<?php // includes/header.php
require_once __DIR__ . '/../functions.php';
?><!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Department Project Repository</title>
<link rel="stylesheet" href="/deptrepo/assets/css/style.css">
</head>
<body>
<nav class="topnav">
<a href="/project-repository/index.php">Home</a>
<?php if(!is_logged_in()): ?>
<a href="/deptrepo/auth/login.php">Login</a>
<a href="/deptrepo/auth/register.php">Register</a>
<?php else: ?>
<span>Hi, <?= esc(current_user()['fullname']) ?></span>
<a href="/deptrepo/auth/logout.php">Logout</a>
<?php endif; ?>
</nav>