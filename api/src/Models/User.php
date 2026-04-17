<?php

namespace App\Models;

class User {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function authenticate($username, $password) {
        $sql = "SELECT username, password, email FROM users WHERE username = :username AND password = :password";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':username' => $username,
            ':password' => $password
        ]);
        return $stmt->fetch();
    }

    public function isOwner($username) {
        $sql = "SELECT COUNT(*) as cnt FROM gasstations WHERE username = :username";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':username' => $username]);
        $result = $stmt->fetch();
        return $result['cnt'] > 0;
    }

    public function getUser($username) {
        $sql = "SELECT username, email FROM users WHERE username = :username";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':username' => $username]);
        return $stmt->fetch();
    }
}
