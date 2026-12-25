<?php

// Session of the website: it knows who is logged in and protects the forms from CSRF
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="'.$_SESSION['csrf_token'].'">';
}

function is_csrf_token_valid(): bool
{
    $token = $_POST['csrf_token'] ?? null;

    return is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}
