<?php
namespace MODELS;

use \mysqli;
use \BadMethodCallException;

class MODEL {
    protected static $table = '';
    protected static $sqli;

    public static function setConnection() {
        self::$sqli = new mysqli('localhost', 'mails', 'OcKmJn9/bT*BU[hS', 'manage');

        if (self::$sqli->connect_error) {
            die('Connection failed: ' . self::$sqli->connect_error);
        }
    }

    public static function getAll() {
        $result = self::$sqli->query("SELECT * FROM " . static::$table);
        return $result->fetch_all(MYSQLI_ASSOC);
    }


    public static function create($data) {
        $columns = implode(", ", array_keys($data));
        $placeholders = implode(", ", array_fill(0, count($data), '?'));
        $types = str_repeat('s', count($data));

        $stmt = self::$sqli->prepare("INSERT INTO " . static::$table . " ($columns) VALUES ($placeholders)");
        $stmt->bind_param($types, ...array_values($data));
        $stmt->execute();

        return self::$sqli->insert_id;
    }

    public static function update($id, $column, $value) {
        $stmt = self::$sqli->prepare("UPDATE " . static::$table . " SET $column = ? WHERE id = ?");
        $stmt->bind_param('si', $value, $id);
        return $stmt->execute();
    }

    public static function delete($id) {
        $stmt = self::$sqli->prepare("DELETE FROM " . static::$table . " WHERE id = ?");
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }

    public static function __callStatic($name, $arguments) {
        if (preg_match('/^findBy(.+)$/', $name, $matches)) {
            $column = strtolower(preg_replace('/([a-z])([A-Z])/', '$1_$2', $matches[1]));
            $value = $arguments[0];

            $stmt = self::$sqli->prepare("SELECT * FROM " . static::$table . " WHERE $column = ?");
            $stmt->bind_param('s', $value);
            $stmt->execute();
            return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        }

        throw new BadMethodCallException("Method $name does not exist.");
    }
}