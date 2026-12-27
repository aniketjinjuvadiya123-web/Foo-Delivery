<?php
// Compatibility shim: provides getPDO() and json_response() functions
// to admin_login.php and create_admin.php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers/response.php';
