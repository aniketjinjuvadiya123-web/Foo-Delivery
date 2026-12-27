<?php
// Response helper shim. Define json_response safely if missing.
if (!function_exists('json_response')) {
    function json_response($data, $status = 200)
    {
        if (!headers_sent()) header('Content-Type: application/json; charset=utf-8');
        http_response_code($status);
        echo json_encode($data);
        exit;
    }
}
