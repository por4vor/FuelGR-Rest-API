<?php

namespace App\Config;

class Settings {
    
    public static function getDatabase() {
        return [
            'host' => getenv('DB_HOST') ?: 'localhost',
            'dbname' => 'fuelgr',
            'user' => 'root',
            'pass' => getenv('DB_PASS') ?: '',
            'charset' => 'utf8mb4',
        ];
    }

    public static function getApp() {
        return [
            'basePath' => '/',
        ];
    }
}
