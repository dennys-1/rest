<?php
require_once __DIR__ . '/../inc/helpers.php';
session_start();
session_destroy();
redirect('login.php');
