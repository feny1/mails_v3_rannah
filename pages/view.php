<?php
// pages/view.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configuration inherited from index.php

$type = $_GET['type'] ?? 0;
switch($type){
  case 0 :
    include(__DIR__ . '/views/default.php');
    exit;
  case 1 :
    include(__DIR__ . '/views/problem_analysis.php');
    exit;
  case 2 :
    include(__DIR__ . '/views/view_case.php');
    exit;
  case 3 :
    include(__DIR__ . '/views/violation_referral.php');
    exit;
  case 4 :
    include(__DIR__ . '/views/project_implementation.php');
    exit;
  case 5 :
    include(__DIR__ . '/views/violation_view.php');
    exit;
}