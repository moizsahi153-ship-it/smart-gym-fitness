<?php
require_once 'includes/functions.php';
$_SESSION = [];
session_destroy();
session_start();
flash('success', 'You have been logged out. See you at your next workout!');
redirect('login.php');
