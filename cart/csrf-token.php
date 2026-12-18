<?php

require_once __DIR__ . "/../includes/auth.php";

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store, private");

echo json_encode([
    "csrf_token" => generateCSRFToken()
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
