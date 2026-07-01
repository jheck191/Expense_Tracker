<?php
/**
 * Handles invoice file upload.
 * Returns the saved filename on success, or null if no file was uploaded.
 * Throws an Exception with a user-friendly message on failure.
 */

function handleInvoiceUpload($fileInputName, $uploadDir = 'uploads/') {
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // No file uploaded - that's fine, invoice is optional
    }

    $file = $_FILES[$fileInputName];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("File upload error. Please try again.");
    }

    // Validate file size (max 5MB)
    $maxSize = 5 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        throw new Exception("File is too large. Maximum size is 5MB.");
    }

    // Validate file type
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf'];
    $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($fileExt, $allowedExtensions)) {
        throw new Exception("Invalid file type. Only JPG, PNG, and PDF files are allowed.");
    }

    // Double-check using finfo for real MIME type (security)
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowedMimes = ['image/jpeg', 'image/png', 'application/pdf'];
    if (!in_array($mimeType, $allowedMimes)) {
        throw new Exception("Invalid file content. Only JPG, PNG, and PDF files are allowed.");
    }

    // Generate a unique, safe filename
    $newFileName = uniqid('invoice_', true) . '.' . $fileExt;
    $destination = rtrim($uploadDir, '/') . '/' . $newFileName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new Exception("Failed to save uploaded file.");
    }

    return $newFileName;
}
?>
