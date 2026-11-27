<?php
// Author: Ignacy Aleksander Setlak

function getBasePath()
{
    $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $projectRoot = realpath(__DIR__ . '/..');

    if ($documentRoot && $projectRoot && stripos($projectRoot, $documentRoot) === 0) {
        $relativePath = substr($projectRoot, strlen($documentRoot));
        $relativePath = '/' . trim(str_replace('\\', '/', $relativePath), '/');

        return $relativePath === '/' ? '' : $relativePath;
    }

    // Fallback for uncommon server setups.
    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');

    return $scriptDir === '.' ? '' : $scriptDir;
}

function getBaseUrl()
{
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'];

    return $protocol . $host . getBasePath();
}