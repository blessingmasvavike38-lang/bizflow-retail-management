<?php

    require_once __DIR__ . "/auth.php";

    // Check whether the user is logged in
    if (!isset($_SESSION["user_id"])) {

        header("Location: auth/login.php");
        exit();
    }

?>
