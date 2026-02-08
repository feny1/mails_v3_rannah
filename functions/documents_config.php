<?php
// documents_config.php - Centralized document type configuration

/**
 * Document Types Configuration
 * Defines all supported document types with their database mappings and display settings
 */
function getDocumentTypesConfig() {
    return [
        'problem_analyses' => [
            'title' => t('problem_analysis') ?: 'تحليل المشاكل',
            'table' => 'problem_analyses',
            'attachment_table' => 'problem_analysis_attachments',
            'attachment_id_column' => 'analysis_id',
            'view_url' => '../index.php?page=view&type=1&id=',
            'create_url' => '../index.php?page=problem_analysis',
            'columns' => ['t.id', 't.title', 't.problem_brief', 't.user_id', 't.created_at'],
            'labels' => [
                'الرقم', 'العنوان', 'ملخص المشكلة', 'المنشئ', 'تاريخ الإنشاء'
            ],
            'searchable_columns' => ['t.title', 't.problem_brief'],
            'icon' => '🔍',
            'color_class' => 'problem_analyses',
            'permissions' => ['CEO', 'CTO', 'HR', 'QM'], // Roles that can create/view
        ],
        
        'violations' => [
            'title' => t('violations') ?: 'المخالفات',
            'table' => 'violations',
            'attachment_table' => 'violation_attachments',
            'attachment_id_column' => 'violation_id',
            'view_url' => '../index.php?page=view&type=3&id=',
            'create_url' => '../index.php?page=docs/assign_violation',
            'columns' => ['t.id', 't.form_no', 't.content', 't.violator', 't.user_id', 't.created_at'],
            'labels' => [
                'الرقم', 'رقم النموذج', 'المحتوى', 'المخالف', 'المنشئ', 'تاريخ الإنشاء'
            ],
            'searchable_columns' => ['t.content', 't.violator', 't.form_no'],
            'icon' => '⚠️',
            'color_class' => 'violations',
            'permissions' => ['CEO', 'CTO', 'HR'],
        ],
        
        'violation_referral' => [
            'title' => t('violation_referral') ?: 'إحالة المخالفات',
            'table' => 'violation_referral',
            'attachment_table' => 'violation_referral_attachments',
            'attachment_id_column' => 'violation_id',
            'view_url' => '../index.php?page=view&type=3&id=',
            'create_url' => '../index.php?page=violation_referral',
            'columns' => ['t.id', 't.title', 't.brief', 't.location', 't.user_id', 't.created_at'],
            'labels' => [
                'الرقم', 'العنوان', 'الملخص', 'الموقع', 'المنشئ', 'تاريخ الإنشاء'
            ],
            'searchable_columns' => ['t.title', 't.brief', 't.location'],
            'icon' => '📋',
            'color_class' => 'violation_referral',
            'permissions' => ['CEO', 'CTO', 'HR', 'QM'],
        ]
    ];
}

/**
 * Get document count with filters
 */
function getDocumentCount($conn, $table, $user_filter = '', $date_from = '', $date_to = '', $search_term = '') {
    $sql = "SELECT COUNT(*) as count FROM {$table} t WHERE 1=1";
    $params = [];
    $types = '';
    
    if ($user_filter) {
        $sql .= " AND user_id = ?";
        $params[] = $user_filter;
        $types .= 'i';
    }
    
    if ($date_from) {
        $sql .= " AND DATE(created_at) >= ?";
        $params[] = $date_from;
        $types .= 's';
    }
    
    if ($date_to) {
        $sql .= " AND DATE(created_at) <= ?";
        $params[] = $date_to;
        $types .= 's';
    }
    
    if ($search_term) {
        // Get config to determine searchable columns
        $document_types = getDocumentTypesConfig();
        $config = null;
        foreach ($document_types as $key => $conf) {
            if ($conf['table'] === $table) {
                $config = $conf;
                break;
            }
        }
        
        if ($config && !empty($config['searchable_columns'])) {
            $search_conditions = [];
            foreach ($config['searchable_columns'] as $column) {
                $search_conditions[] = "{$column} LIKE ?";
            }
            
            if ($search_conditions) {
                $sql .= " AND (" . implode(' OR ', $search_conditions) . ")";
                $search_param = '%' . $search_term . '%';
                foreach ($search_conditions as $condition) {
                    $params[] = $search_param;
                    $types .= 's';
                }
            }
        }
    }
    
    $stmt = $conn->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    return (int)$result['count'];
}

/**
 * Get documents with filters and pagination
 */
function getDocuments($conn, $config, $user_filter = '', $date_from = '', $date_to = '', $search_term = '', $limit = 50, $offset = 0) {
    $table = $config['table'];
    $columns = implode(', ', $config['columns']);
    
    $sql = "SELECT {$columns}, u.fullname as creator_name, u.role as creator_role FROM {$table} t
            LEFT JOIN users u ON u.id = t.user_id WHERE 1=1";
    $params = [];
    $types = '';
    
    if ($user_filter) {
        $sql .= " AND t.user_id = ?";
        $params[] = $user_filter;
        $types .= 'i';
    }
    
    if ($date_from) {
        $sql .= " AND DATE(t.created_at) >= ?";
        $params[] = $date_from;
        $types .= 's';
    }
    
    if ($date_to) {
        $sql .= " AND DATE(t.created_at) <= ?";
        $params[] = $date_to;
        $types .= 's';
    }
    
    if ($search_term && !empty($config['searchable_columns'])) {
        $search_conditions = [];
        foreach ($config['searchable_columns'] as $column) {
            $search_conditions[] = "{$column} LIKE ?";
        }
        
        if ($search_conditions) {
            $sql .= " AND (" . implode(' OR ', $search_conditions) . ")";
            $search_param = '%' . $search_term . '%';
            foreach ($search_conditions as $condition) {
                $params[] = $search_param;
                $types .= 's';
            }
        }
    }

    $sql .= " ORDER BY t.created_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    $stmt = $conn->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $result;
}

/**
 * Get attachment count for a document
 */
function getAttachmentCount($conn, $attachment_table, $document_id, $id_column = null) {
    if (!$id_column) {
        // Auto-detect ID column name based on table
        $id_column = match($attachment_table) {
            'problem_analysis_attachments' => 'analysis_id',
            'violation_attachments' => 'violation_id',
            'violation_referral_attachments' => 'violation_id',
            default => 'document_id'
        };
    }
    
    $sql = "SELECT COUNT(*) as count FROM {$attachment_table} WHERE {$id_column} = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $document_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    return (int)$result['count'];
}

/**
 * Check if user can access document type
 */
function canAccessDocumentType($user_role, $document_type_config) {
    if (!isset($document_type_config['permissions'])) {
        return true; // No restrictions
    }
    
    return in_array($user_role, $document_type_config['permissions']);
}

/**
 * Get recent documents across all types
 */
function getRecentDocuments($conn, $limit = 10, $user_id = null) {
    $document_types = getDocumentTypesConfig();
    $recent_docs = [];
    
    foreach ($document_types as $key => $config) {
        $table = $config['table'];
        $sql = "SELECT id, {$config['columns'][1]} as title, created_at, '{$key}' as doc_type 
                FROM {$table} t WHERE 1=1";
        $params = [];
        $types = '';
        
        if ($user_id) {
            $sql .= " AND user_id = ?";
            $params[] = $user_id;
            $types .= 'i';
        }
        
        $sql .= " ORDER BY created_at DESC LIMIT ?";
        $params[] = $limit;
        $types .= 'i';
        
        $stmt = $conn->prepare($sql);
        if ($params) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        foreach ($results as $doc) {
            $doc['type_config'] = $config;
            $recent_docs[] = $doc;
        }
    }
    
    // Sort by creation date
    usort($recent_docs, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    
    return array_slice($recent_docs, 0, $limit);
}

/**
 * Format column value for display
 */
function formatColumnValue($column, $value, $config = null) {
    switch ($column) {
        case 'created_at':
            return date('Y-m-d H:i', strtotime($value));
        
        case 'user_id':
            // This should be handled by joining with users table
            return $value ?: 'غير محدد';
        
        default:
            if (in_array($column, ['problem_brief', 'content', 'brief']) && $value) {
                $truncated = mb_substr($value, 0, 100);
                return mb_strlen($value) > 100 ? $truncated . '...' : $truncated;
            }
            return $value ?: '';
    }
}