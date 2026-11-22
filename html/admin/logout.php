<?php
require_once __DIR__ . '/../config.php';
session_start();
$_SESSION = [];
session_destroy();
redirect('/admin/login.php');
