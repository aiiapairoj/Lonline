<?php
require_once __DIR__ . '/config/config.php';
require_login();

// Forward to dashboard
require __DIR__ . '/pages/dashboard.php';
