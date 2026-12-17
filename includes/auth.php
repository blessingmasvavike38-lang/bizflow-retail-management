<?php

    // Start a secure PHP session
    if (session_status() === PHP_SESSION_NONE) {

        session_set_cookie_params([
            "lifetime" => 0,
            "path" => "/",
            "secure" => !empty($_SERVER["HTTPS"]) &&
                        $_SERVER["HTTPS"] !== "off",
            "httponly" => true,
            "samesite" => "Lax"
        ]);

        session_start();
    }

    // Generate a CSRF token
    function generateCsrfToken() {

        if (empty($_SESSION["csrf_token"])) {
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        }

        return $_SESSION["csrf_token"];
    }


    // Verify a submitted CSRF token
    function verifyCsrfToken($token) {

        return isset($_SESSION["csrf_token"]) &&
            is_string($token) &&
            hash_equals($_SESSION["csrf_token"], $token);
    }

?>
