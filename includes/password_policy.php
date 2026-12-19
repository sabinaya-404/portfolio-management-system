<?php

if (!function_exists("password_policy_error")) {

    /**
     * Return the first policy violation for a password, or null when valid.
     * Shared by registration, password reset, and profile password change.
     */
    function password_policy_error(string $password): ?string
    {
        if (strlen($password) < 8) {
            return "Password must be at least 8 characters long.";
        }
        if (strlen($password) > 72) {
            return "Password cannot exceed 72 characters.";
        }
        if (!preg_match('/[A-Z]/', $password)) {
            return "Password must contain at least one uppercase letter.";
        }
        if (!preg_match('/[a-z]/', $password)) {
            return "Password must contain at least one lowercase letter.";
        }
        if (!preg_match('/\d/', $password)) {
            return "Password must contain at least one digit.";
        }
        if (!preg_match('/[^A-Za-z0-9]/', $password)) {
            return "Password must contain at least one special character.";
        }
        return null;
    }
}
