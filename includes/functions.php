<?php

// Generate or retrieve a CSRF token
function generateCSRFToken()
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        throw new LogicException("A session must be started before generating a CSRF token.");
    }

    if (
        !isset($_SESSION["csrf_token"]) ||
        !is_string($_SESSION["csrf_token"]) ||
        !preg_match('/\A[a-f0-9]{64}\z/', $_SESSION["csrf_token"])
    ) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf_token"];
}


// Validate submitted CSRF token
function verifyCSRFToken()
{
    if (
        !isset($_POST["csrf_token"]) ||
        !is_string($_POST["csrf_token"]) ||
        !isset($_SESSION["csrf_token"]) ||
        !is_string($_SESSION["csrf_token"]) ||
        !hash_equals(
            $_SESSION["csrf_token"],
            $_POST["csrf_token"]
        )
    ) {
        http_response_code(403);
        exit("Invalid security token. Please refresh and try again.");
    }
}

function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        "UTF-8"
    );
}

function saveFoodImageUpload(?array $upload): ?string
{
    if (
        $upload === null ||
        ($upload["error"] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE
    ) {
        return null;
    }

    if (
        !isset($upload["error"], $upload["tmp_name"], $upload["size"]) ||
        !is_int($upload["error"]) ||
        !is_int($upload["size"]) ||
        $upload["error"] !== UPLOAD_ERR_OK ||
        !is_string($upload["tmp_name"]) ||
        !is_uploaded_file($upload["tmp_name"])
    ) {
        throw new RuntimeException("The image upload failed. Please try again.");
    }

    $actualSize = filesize($upload["tmp_name"]);
    if (
        $actualSize === false ||
        $actualSize < 1 ||
        $actualSize > 2 * 1024 * 1024
    ) {
        throw new RuntimeException("Choose an image that is 2 MB or smaller.");
    }

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $fileInfo->file($upload["tmp_name"]);
    $allowedTypes = [
        "image/jpeg" => ["jpg", IMAGETYPE_JPEG],
        "image/png" => ["png", IMAGETYPE_PNG],
        "image/webp" => ["webp", IMAGETYPE_WEBP]
    ];

    $imageInfo = getimagesize($upload["tmp_name"]);
    if (
        !is_string($mimeType) ||
        !isset($allowedTypes[$mimeType]) ||
        $imageInfo === false ||
        $imageInfo[2] !== $allowedTypes[$mimeType][1] ||
        $imageInfo[0] > 8000 ||
        $imageInfo[1] > 8000 ||
        $imageInfo[0] * $imageInfo[1] > 20000000
    ) {
        throw new RuntimeException("Only valid JPG, PNG, or WEBP images are allowed.");
    }

    $uploadDirectory = dirname(__DIR__) . "/assets/uploads/foods";
    if (
        !is_dir($uploadDirectory) &&
        !mkdir($uploadDirectory, 0755, true) &&
        !is_dir($uploadDirectory)
    ) {
        throw new RuntimeException("Unable to prepare the image upload directory.");
    }

    $fileName = bin2hex(random_bytes(16)) . "." . $allowedTypes[$mimeType][0];
    if (
        !move_uploaded_file(
            $upload["tmp_name"],
            $uploadDirectory . "/" . $fileName
        )
    ) {
        throw new RuntimeException("Unable to save the uploaded image.");
    }

    return "uploads/foods/" . $fileName;
}

function deleteFoodImage(?string $imagePath): void
{
    if (
        $imagePath === null ||
        !preg_match(
            '/\Auploads\/foods\/[a-f0-9]{32}\.(jpg|png|webp)\z/',
            $imagePath
        )
    ) {
        return;
    }

    $filePath = dirname(__DIR__) . "/assets/" . $imagePath;
    if (is_file($filePath) && !unlink($filePath)) {
        error_log("Unable to delete replaced food image.");
    }
}