<?php

namespace MODELS;

use MODELS\MODEL;

class BRANCH extends MODEL {
    protected static $table = 'branch';
    
    static function getBranchById($id) :? _branch {
        self::setConnection();
        $stmt = self::$sqli->prepare("SELECT * FROM " . self::$table . " WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        if ($data) {
            return new _branch(
                $data['id'],
                $data['branch_no'],
                $data['name'],
                $data['location_url']
            );
        }
        return null;
    }

    static function getAllBranches() : array {
        self::setConnection();
        $stmt = self::$sqli->prepare("SELECT * FROM " . self::$table);
        $stmt->execute();
        $result = $stmt->get_result();
        $branches = [];
        while ($data = $result->fetch_assoc()) {
            $branches[] = new _branch(
                $data['id'],
                $data['branch_no'],
                $data['name'],
                $data['location_url']
            );
        }
        return $branches;
    }
}

/**
 * #	Name	Type	Collation	Attributes	Null	Default	Comments	Extra
*	1	id	int(11)			No	0		
*	2	branch_no	int(11)			No	None		
*	3	name	varchar(50)	utf8mb3_general_ci		No	None		
*	4	location_url	varchar(100)	utf8mb3_general_ci		Yes	NULL	
 */

class _branch {
    public int $id;
    public int $branch_no;
    public string $name;
    public ?string $location_url;

    public function __construct(int $id, int $branch_no, string $name, ?string $location_url) {
        $this->id = $id;
        $this->branch_no = $branch_no;
        $this->name = $name;
        $this->location_url = $location_url;
    }
} 