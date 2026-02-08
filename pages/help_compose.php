<?php
require_once __DIR__ . '/../functions/configuration/auth.php';
$u = current_user();

// Get current language
$current_language = current_lang();
?>
<!DOCTYPE html>
<html lang="<?php echo html_lang(); ?>" dir="<?php echo html_dir(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('help_compose_title'); ?> - <?php echo t('mail_system'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <?php include __DIR__ . '/../assets/style.php'; ?>
    <style>
        .help-card {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            margin-bottom: 20px;
            transition: box-shadow 0.3s ease;
        }
        .help-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .help-section {
            padding: 20px;
        }
        .example-box {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 15px;
            margin: 10px 0;
            font-family: 'Courier New', monospace;
        }
        .do-example {
            border-left: 4px solid #28a745;
            background-color: #d4edda;
        }
        .dont-example {
            border-left: 4px solid #dc3545;
            background-color: #f8d7da;
        }
        .tip-box {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 4px;
            padding: 15px;
            margin: 15px 0;
        }
        .icon-large {
            font-size: 1.5em;
            margin-<?php echo html_dir() === 'rtl' ? 'left' : 'right'; ?>: 10px;
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="fas fa-envelope me-2"></i><?php echo t('mail_system'); ?>
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="../index.php?page=dashboard">
                    <i class="fas fa-tachometer-alt me-1"></i><?php echo t('dashboard'); ?>
                </a>
                <a class="nav-link" href="../index.php?page=inbox">
                    <i class="fas fa-inbox me-1"></i><?php echo t('inbox'); ?>
                </a>
                <a class="nav-link" href="../index.php?page=compose">
                    <i class="fas fa-edit me-1"></i><?php echo t('compose'); ?>
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Page Header -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex align-items-center">
                    <i class="fas fa-question-circle icon-large text-info"></i>
                    <h1 class="mb-0"><?php echo t('help_compose_title'); ?></h1>
                </div>
                <p class="text-muted mt-2"><?php echo t('help_compose_subtitle'); ?></p>
            </div>
        </div>

        <!-- Quick Tips Alert -->
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <h5><i class="fas fa-lightbulb me-2"></i><?php echo t('quick_tips'); ?></h5>
            <ul class="mb-0">
                <li><?php echo t('greeting_auto_added'); ?></li>
                <li><?php echo t('paragraph_spacing_tip'); ?></li>
                <li><?php echo t('be_clear_concise'); ?></li>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

        <div class="row">
            <div class="col-lg-8">
                <!-- Greeting Section -->
                <div class="help-card">
                    <div class="help-section">
                        <h3><i class="fas fa-hand-paper text-warning me-2"></i><?php echo t('greeting_section'); ?></h3>
                        <p><?php echo t('greeting_explanation'); ?></p>
                        
                        <div class="dont-example">
                            <strong><i class="fas fa-times text-danger me-2"></i><?php echo t('dont_do'); ?>:</strong><br>
                            <?php echo t('greeting_dont_example'); ?>
                        </div>
                        
                        <div class="do-example">
                            <strong><i class="fas fa-check text-success me-2"></i><?php echo t('do_instead'); ?>:</strong><br>
                            <?php echo t('greeting_do_example'); ?>
                        </div>
                        
                        <div class="tip-box">
                            <i class="fas fa-info-circle text-warning me-2"></i>
                            <strong><?php echo t('important_note'); ?>:</strong> <?php echo t('greeting_auto_note'); ?>
                        </div>
                    </div>
                </div>

                <!-- Paragraph Formatting Section -->
                <div class="help-card">
                    <div class="help-section">
                        <h3><i class="fas fa-paragraph text-primary me-2"></i><?php echo t('paragraph_formatting'); ?></h3>
                        <p><?php echo t('paragraph_explanation'); ?></p>
                        
                        <div class="dont-example">
                            <strong><i class="fas fa-times text-danger me-2"></i><?php echo t('incorrect_format'); ?>:</strong><br>
                            <?php echo t('paragraph_dont_example'); ?>
                        </div>
                        
                        <div class="do-example">
                            <strong><i class="fas fa-check text-success me-2"></i><?php echo t('correct_format'); ?>:</strong><br>
                            <?php echo t('paragraph_do_example'); ?>
                        </div>
                        
                        <div class="tip-box">
                            <i class="fas fa-keyboard text-info me-2"></i>
                            <strong><?php echo t('formatting_tip'); ?>:</strong> <?php echo t('five_spaces_tip'); ?>
                        </div>
                    </div>
                </div>

                <!-- Message Structure Section -->
                <div class="help-card">
                    <div class="help-section">
                        <h3><i class="fas fa-structure text-success me-2"></i><?php echo t('message_structure'); ?></h3>
                        <p><?php echo t('structure_explanation'); ?></p>
                        
                        <div class="example-box">
                            <strong><?php echo t('complete_example'); ?>:</strong><br><br>
                            <?php echo t('structure_example'); ?>
                        </div>
                    </div>
                </div>

                <!-- Best Practices Section -->
                <div class="help-card">
                    <div class="help-section">
                        <h3><i class="fas fa-star text-warning me-2"></i><?php echo t('best_practices'); ?></h3>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item"><i class="fas fa-check-circle text-success me-2"></i><?php echo t('practice_1'); ?></li>
                            <li class="list-group-item"><i class="fas fa-check-circle text-success me-2"></i><?php echo t('practice_2'); ?></li>
                            <li class="list-group-item"><i class="fas fa-check-circle text-success me-2"></i><?php echo t('practice_3'); ?></li>
                            <li class="list-group-item"><i class="fas fa-check-circle text-success me-2"></i><?php echo t('practice_4'); ?></li>
                            <li class="list-group-item"><i class="fas fa-check-circle text-success me-2"></i><?php echo t('practice_5'); ?></li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-rocket me-2"></i><?php echo t('quick_actions'); ?></h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="../index.php?page=compose" class="btn btn-primary">
                                <i class="fas fa-edit me-2"></i><?php echo t('compose_message'); ?>
                            </a>
                            <a href="../index.php?page=inbox" class="btn btn-outline-secondary">
                                <i class="fas fa-inbox me-2"></i><?php echo t('view_inbox'); ?>
                            </a>
                            <a href="../index.php?page=tutorial" class="btn btn-outline-info">
                                <i class="fas fa-play-circle me-2"></i><?php echo t('video_tutorial'); ?>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Common Mistakes -->
                <div class="card mt-3">
                    <div class="card-header bg-warning text-dark">
                        <h5><i class="fas fa-exclamation-triangle me-2"></i><?php echo t('common_mistakes'); ?></h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled">
                            <li class="mb-2"><i class="fas fa-times text-danger me-2"></i><?php echo t('mistake_1'); ?></li>
                            <li class="mb-2"><i class="fas fa-times text-danger me-2"></i><?php echo t('mistake_2'); ?></li>
                            <li class="mb-2"><i class="fas fa-times text-danger me-2"></i><?php echo t('mistake_3'); ?></li>
                            <li class="mb-2"><i class="fas fa-times text-danger me-2"></i><?php echo t('mistake_4'); ?></li>
                        </ul>
                    </div>
                </div>

                <!-- Contact Support -->
                <div class="card mt-3">
                    <div class="card-header bg-info text-white">
                        <h5><i class="fas fa-life-ring me-2"></i><?php echo t('need_help'); ?></h5>
                    </div>
                    <div class="card-body">
                        <p><?php echo t('support_text'); ?></p>
                        <small class="text-muted"><?php echo t('support_contact'); ?></small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Back Button -->
        <div class="row mt-4">
            <div class="col-12 text-center">
                <a href="../index.php?page=dashboard" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i><?php echo t('back_to_dashboard'); ?>
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>