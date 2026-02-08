<?php
/**
 * Project: Alrannah Mails
 * Description: Simplified routing system with root-level architecture.
 */

require_once __DIR__ . "/functions/configuration/config.php";
include_once __DIR__ . '/components/notfi.php';

$page = $_GET["page"] ?? "dashboard";
$action = $_GET["action"] ?? "";

// Handle special actions first
switch ($action) {
    case "logout":
        session_destroy();
        redirect("index.php?signed_out=1");
        break;
}

// Authentication Check
if (!is_logged_in()) {
    $current_url = [
        "page" => $page,
        "action" => $action,
        "id" => $_GET["id"] ?? "",
        "type" => $_GET["type"] ?? ""
    ];
    include_once __DIR__ . "/pages/login.php";
    exit;
}

// Central Routing logic
$routes = [
    "dashboard" => "pages/dashboard.php",
    "default" => "pages/dashboard.php",
    "inbox" => "pages/inbox.php",
    "sent" => "pages/sent.php",
    "compose" => "pages/compose.php",
    "cases" => "pages/cases.php",
    "case" => "pages/case.php",
    "all_messages" => "pages/all_messages.php",
    "profile" => "pages/profile.php",
    "view" => "pages/view.php",
    "view_email" => "pages/view_email.php",
    "ex_inbox" => "pages/ex_inbox.php",
    "tutorial" => "pages/tutorial.php",
    "documents" => "pages/documents.php",
    "help_compose" => "pages/help_compose.php",

    // Document routes
    "problem_analysis" => "pages/docs/problem_analysis.php",
    "docs/problem_analysis" => "pages/docs/problem_analysis.php",
    "violation_referral" => "pages/docs/violation_referral.php",
    "docs/violation_referral" => "pages/docs/violation_referral.php",
    "assign_violation" => "pages/docs/assign_violation.php",
    "docs/assign_violation" => "pages/docs/assign_violation.php",
    "compose_daily_review" => "pages/docs/compose_daily_review.php",
    "docs/compose_daily_review" => "pages/docs/compose_daily_review.php",
    "project_implementation" => "pages/docs/project_implementation.php",
    "docs/project_implementation" => "pages/docs/project_implementation.php",
];

if (isset($routes[$page])) {
    include_once __DIR__ . "/" . $routes[$page];
} elseif ($page === "ticket") {
    require_once __DIR__ . "/assets/STATICS/statics.php";
    include_once __DIR__ . "/../it/ticket/index.php";
} else {
    redirect("index.php?page=dashboard");
}
?>