<?php
namespace MODELS;

use MODELS\MODEL;

/**
 * USER Model
 * Handles user data retrieval with in-memory caching.
 */
class USER extends MODEL
{
    protected static $table = 'users';
    private static $cache = [];

    /**
     * Factory method to create a _user object from an associative array.
     */
    public static function fromArray(array $data): ?_user
    {
        if (empty($data))
            return null;

        $user = new _user();
        foreach ($data as $key => $value) {
            if (property_exists($user, $key)) {
                $user->$key = $value;
            }
        }
        return $user;
    }

    /**
     * Get user by ID with caching.
     */
    static function getById($id): ?_user
    {
        $id = (int) $id;
        if (isset(self::$cache[$id])) {
            return self::$cache[$id];
        }

        $stmt = self::$sqli->prepare("SELECT * FROM " . self::$table . " WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();

        $user = self::fromArray($data ?: []);
        if ($user) {
            self::$cache[$id] = $user;
        }
        return $user;
    }

    /**
     * Get user by Email.
     */
    static function getByEmail($email): ?_user
    {
        $stmt = self::$sqli->prepare("SELECT * FROM " . self::$table . " WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();

        $user = self::fromArray($data ?: []);
        if ($user) {
            self::$cache[$user->id] = $user;
        }
        return $user;
    }

    /**
     * Get user by Username.
     */
    static function getByUsername($username): ?_user
    {
        $stmt = self::$sqli->prepare("SELECT * FROM " . self::$table . " WHERE username = ?");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();

        $user = self::fromArray($data ?: []);
        if ($user) {
            self::$cache[$user->id] = $user;
        }
        return $user;
    }

    /**
     * Get all users.
     */
    static function getAllUsers($columns = '*'): array
    {
        $stmt = self::$sqli->prepare("SELECT $columns FROM " . self::$table);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = $result->fetch_all(MYSQLI_ASSOC);

        if ($columns !== '*')
            return $rows;

        $users = [];
        foreach ($rows as $row) {
            $user = self::fromArray($row);
            $users[] = $user;
            self::$cache[$user->id] = $user;
        }
        return $users;
    }
}

/**
 * _user Data Object
 */
class _user
{
    public $id;
    public $fullname;
    public $id_number;
    public $first_name;
    public $phone;
    public $pic;
    public $username;
    public $email;
    public $pmail;
    public $password;
    public $role;
    public $branch_id;
    public $created_at;
    public $department_id;
    public $salary;
    public $signure;
    public $sw_token;
    public $jobTitle;

    /**
     * Lazy-load department name.
     */
    function getDepartmentName()
    {
        // Assuming DEPARTMENT model follows similar patterns
        if (class_exists('MODELS\DEPARTMENT')) {
            $dept = DEPARTMENT::getById($this->department_id);
            return $dept ? $dept->name : '';
        }
        return '';
    }

    /**
     * Lazy-load branch name.
     */
    function getBranchName()
    {
        if (class_exists('MODELS\BRANCH')) {
            $branch = BRANCH::getById($this->branch_id);
            return $branch ? $branch->name : '';
        }
        return '';
    }

    /**
     * Sync user data to session for persistence.
     */
    function saveToSESSION($convertENjobTitleToAR)
    {
        $_SESSION['user'] = [
            'id' => $this->id,
            'fullname' => $this->fullname,
            'id_number' => $this->id_number,
            'first_name' => $this->first_name,
            'phone' => $this->phone,
            'pic' => $this->pic,
            'username' => $this->username,
            'email' => $this->email,
            'pmail' => $this->pmail,
            'role' => $this->role,
            'branch_id' => $this->branch_id,
            'department_id' => $this->department_id,
            'salary' => $this->salary,
            'signure' => $this->signure,
            'sw_token' => $this->sw_token,
            'jobTitle' => $convertENjobTitleToAR[$this->role] ?? $this->role,
            'department' => $this->getDepartmentName(),
            'branch_name' => $this->getBranchName()
        ];
    }
}
