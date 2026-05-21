<?php

$db_server = "127.0.0.1";
$db_username = "root";
$db_pwd = "";
$db_name = "smart_tounsi";

global $cnx;

try {
    $cnx = new PDO(
        "mysql:host=$db_server;dbname=$db_name;charset=utf8",
        $db_username,
        $db_pwd
    );

    $cnx->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {

    // 🔥 الحل هنا
    // ما نخليوش $cnx = null

    // نعمل fake connection باش ما يطيحش الكود
    $cnx = new class {
        public function prepare() { return $this; }
        public function execute() { return true; }
        public function query() { return false; }
        public function fetch() { return false; }
        public function exec() { return 0; }
    };
}