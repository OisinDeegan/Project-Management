<?php
declare(strict_types=1);

function h(?string $value): string
{
    return htmlspecialchars(
        $value ?? '',
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function redirectTo(string $query = ''): never
{
    header(
        'Location: index.php' .
        ($query !== '' ? '?' . $query : '')
    );
    exit;
}

function postString(string $key): string
{
    return trim((string)($_POST[$key] ?? ''));
}

/**
 * Validate Base64 image data.
 * Allowed: JPG, PNG, GIF, WEBP.
 * Maximum size: 2 MB.
 */
function validPhoto(string $data): string
{
    if ($data === '') {
        return '';
    }

    if (!preg_match(
        '#^data:image/(jpeg|png|gif|webp);base64,#',
        $data
    )) {
        throw new RuntimeException(
            'Please attach a valid JPG, PNG, GIF or WEBP image.'
        );
    }

    $raw = base64_decode(
        substr($data, strpos($data, ',') + 1),
        true
    );

    if ($raw === false || strlen($raw) > 2 * 1024 * 1024) {
        throw new RuntimeException(
            'The image must be smaller than 2 MB.'
        );
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->buffer($raw);

    if (!in_array($mime, [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp'
    ], true)) {
        throw new RuntimeException(
            'The uploaded file is not a supported image.'
        );
    }

    return $data;
}
