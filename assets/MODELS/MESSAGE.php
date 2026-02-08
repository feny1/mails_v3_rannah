<?php
namespace MODELS;


class MESSAGE extends MODEL {
    protected static $table = 'view_messages_full';
    
    protected static $primaryKey = 'message_id';
    static $fields = [
        'message_id',
        'serial_line',
        'case_id',
        'sender_id',
        'main_receiver_id',
        'subject',
        'body',
        'to_nickname',
        'to_appreciate',
        'ending',
        'note',
        'message_read',
        'is_multi',
        'status',
        'created_at',
        'department_id',
        'is_case',
        'receivers_case',
        'send_as',
        'approved_by_transactions_officer',
        'approved_at',
        'hide',
        'channel_id',
        'channel_message_id',
        'channel_receiver_id',
        'channel_receiver_user_id',
        'channel_receiver_read',
    ];
    static function getInbox($receiver_id, $search = '', $limit = 12, $offset = 0){
        global $conn;
        $like_search = '%' . $search . '%';
        $stmt = $conn->prepare("
            SELECT m.*, u.fullname AS sender_name
            FROM " . self::$table . " m
            LEFT JOIN users u ON u.id = m.sender_id
            WHERE (m.main_receiver_id = ? OR m.channel_receiver_user_id = ?)
              AND (m.hide = 0 OR m.hide IS NULL)
              AND (m.subject LIKE ? OR m.body LIKE ? OR ? = '')
            GROUP BY m.message_id
            ORDER BY m.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->bind_param('iisssii', $receiver_id, $receiver_id, $like_search, $like_search, $search, $limit, $offset);
        $stmt->execute();
        $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return array_map(fn($data) => new _message_full($data), $results);
    }


   static function getMessageByID($message_id){
        global $conn;
        $stmt = $conn->prepare("
            SELECT m.*, u.fullname AS sender_name
            FROM " . self::$table . " m
            LEFT JOIN users u ON u.id = m.sender_id
            WHERE m.message_id = ?
            LIMIT 1
        ");
        $stmt->bind_param('i', $message_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($result) {
            $result['channel_receivers'] = [];
            $channel_stmt = $conn->prepare("
                SELECT receiver_id from channel_receiver
                WHERE channel_id = (SELECT channel_id FROM channel WHERE message_id = ?)
            ");
            $channel_stmt->bind_param('i', $message_id);
            $channel_stmt->execute();
            $channel_receivers = $channel_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            if (!$channel_receivers) {
                $channel_stmt->close();
                return new _message_full($result);
            }
            $channel_stmt->close();
            foreach ($channel_receivers as $cr) {
                $result['channel_receivers'][] = new _channel_receiver($cr);
            }
            
            return new _message_full($result);
        }
        return new _message_full();
    }

    //if main_reciever is null channel message read
    static function read($message_id, $receiver_id){
        global $conn;
        $stmt = $conn->prepare("
            UPDATE messages
            SET is_read = 1
            WHERE id = ? AND receiver_id = ?
        ");
        $stmt->bind_param('ii', $message_id, $receiver_id);
        $stmt->execute();
        if ($stmt->affected_rows === 0) {
            //try channel receiver
            $stmt = $conn->prepare("
                UPDATE ". self::$table ."
                SET channel_receiver_read = 1
                WHERE message_id = ? AND channel_receiver_user_id = ?
            ");
            $stmt->bind_param('ii', $message_id, $receiver_id);
            $stmt->execute();
        }
        $stmt->close();
    }
}


class _message{
    public $message_id;
    public $serial_line;
    public $case_id;
    public $sender_id;
    public $main_receiver_id;
    public $subject;
    public $body;
    public $to_nickname;
    public $to_appreciate;
    public $ending;
    public $note;
    public $message_read;
    public $is_multi;
    public $status;
    public $created_at;
    public $department_id;
    public $is_case;
    public $receivers_case;
    public $send_as;
    public $approved_by_transactions_officer;
    public $approved_at;
    public $hide;
    public $channel_id;
    public $channel_message_id;
    public $channel_receiver_id;
    public $channel_receiver_user_id;
    public $channel_receiver_read;

    function __construct($data = []){
        foreach($data as $key => $value){
            if(property_exists($this, $key)){
                $this->$key = $value;
            }
        }
    }

    function isRead($reader_id){
        return $this->message_read || $this->channel_receiver_read;
    }
    
}

class _message_full extends _message {
    public $sender_name;
    public $is_read;
    public $id;
    public $bodyURL;
    public $receiver_id;
    public $receiver;
    public $channel_receivers = [];
    public $receiver_name;
    function __construct($data = [], $channel_receivers = []){
        parent::__construct($data);
        $this->id = $this->message_id;
        $this->is_read = $this->message_read || $this->channel_receiver_read;
        $this->receiver_id = $this->main_receiver_id ?? $this->channel_receiver_user_id;
        $this->receiver = USER::getById($this->receiver_id);
        $this->receiver_name = $this->receiver->fullname ?? '';
    }
}

class _channel_receiver {
    public $channel_id;
    public $channel_receiver;

    function __construct($data = []){
        foreach($data as $key => $value){
            if(property_exists($this, $key)){
                $this->$key = $value;
            }
        }
    }
}