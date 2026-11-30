<?php
require_once __DIR__ . '/../includes/bootstrap.php';
user_logout();
flash('success', 'You have been logged out.');
redirect('index.php');
