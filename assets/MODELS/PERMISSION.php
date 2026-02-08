<?php
namespace MODELS;

use MODELS\MODEL;
use MODELS\USER;

class PERMISSION extends MODEL {
    protected static $table = 'permissions_to_send';

    static public function getWritersForSender($sender_id) : array {
        self::setConnection();
        
        $stmt = self::$sqli->prepare("SELECT sender_id FROM " . self::$table . " WHERE writer_id = ?");
        $stmt->bind_param('i', $sender_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $writers = [];
        while ($row = $result->fetch_assoc()) {
            $user = USER::getById($row['sender_id']);
            if ($user) {
                $writers[] = $user;
            }
        }
        return $writers;
    }
}

