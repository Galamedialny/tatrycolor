<?php
require __DIR__ . '/_boot.php';
$_SESSION = [];
session_destroy();
redirect('/admin/login.php');
