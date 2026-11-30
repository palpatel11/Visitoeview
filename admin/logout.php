<?php
require_once __DIR__ . '/../includes/bootstrap.php';
admin_logout();
header('Location: ' . url('admin/login.php'));
