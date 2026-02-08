<?php

namespace MODELS;

use MODELS\MODEL;


class DEPARTMENT extends MODEL {
    protected static $table = 'departments';


    function __construct() {
        self::setConnection();
    }

    public static function getAllDepartments() {
        self::setConnection();
        $stmt = self::$sqli->prepare("SELECT * FROM " . self::$table);
        $stmt->execute();
        $result = $stmt->get_result();
        $departments = [];
        while ($row = $result->fetch_assoc()) {
            $departments[] = $row;
        }
        return $departments;
    }

    public static function getDepartmentById($id) :? _department {
        self::setConnection();
        $stmt = self::$sqli->prepare("SELECT * FROM " . self::$table . " WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        if($data) {
            return new _department(
                $data['id'],
                $data['name'],
                $data['created_at']
            );
        }
        return null;
    }
}

class _department {
    public int $id;
    public string $name;
    public string $created_at;

    public function __construct(int $id, string $name, string $created_at) {
        $this->id = $id;
        $this->name = $name;
        $this->created_at = $created_at;
    }
}

