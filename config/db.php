<?php

function db() {

    static $conn = null;

    if ($conn === null) {

        $conn = new mysqli(
            "localhost",
            "root",
            "",
            "wholesaleiqv2"
        );

        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }

        $conn->set_charset("utf8mb4");
    }

    return $conn;
}