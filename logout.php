<?php
/**
 * تسجيل الخروج
 */
require_once __DIR__ . '/includes/bootstrap.php';

$_SESSION = array();
session_destroy();

session_start();
set_flash('info', 'خرجت من حسابك. نوّرت في أي وقت.');

redirect('index.php');
