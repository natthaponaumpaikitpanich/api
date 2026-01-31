<?php
session_start();
session_destroy();

header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Credentials: true");
echo json_encode(["success" => true]);
?>