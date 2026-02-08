<?php
// assets/style.php
declare(strict_types=1);
header('Content-Type: text/css; charset=UTF-8');

// Include theme system
require_once __DIR__ . '/STATICS/statics.php';

// Get current theme variables
$themeVars = getThemeVars();

// Generate CSS with theme variables
echo generateThemeCSS();
?>

/* Base Styles with Theme Variables */
* {
  box-sizing: border-box;
}

body {
  margin: 0;
  font-family: system-ui, -apple-system, Segoe UI, Roboto, Ubuntu, Arial, sans-serif;
  background: linear-gradient(180deg, var(--theme-primary_bg) 0%, var(--theme-secondary_bg) 100%);
  color: var(--theme-text_primary);
  direction: ltr;
  text-align: left;
  min-height: 100vh;
  line-height: 1.5;
}

/* Arabic language support */
html[lang="ar"] body {
  direction: rtl;
  text-align: right;
  font-family: "Tahoma", "Cairo", system-ui, sans-serif;
}

a {
  color: var(--theme-accent_primary);
  text-decoration: none;
  transition: color 0.2s ease;
}

a:hover {
  color: var(--theme-accent_secondary);
}

.line {
  content: "";
  border-bottom: 1px solid var(--theme-border_color);
  margin: 10px 0;
  width: 100%;
}

.gray {
  border-color: var(--theme-border_color);
}

.container {
  max-width: 1100px;
  margin: 0 auto;
  padding: 24px;
}

.card {
  background: var(--theme-card_bg);
  border: 1px solid var(--theme-border_color);
  border-radius: 12px;
  padding: 18px;
  backdrop-filter: blur(20px);
  box-shadow: 0 4px 20px var(--theme-shadow_primary);
  transition: all 0.3s ease;
}

.card:hover {
  box-shadow: 0 8px 32px var(--theme-shadow_secondary);
  border-color: var(--theme-border_hover);
}

.btn {
  display: inline-block;
  padding: 10px 14px;
  border-radius: 10px;
  border: 1px solid var(--theme-border_color);
  background: var(--theme-card_bg);
  color: var(--theme-text_primary);
  cursor: pointer;
  transition: all 0.2s ease;
  font-weight: 500;
  text-decoration: none;
}

.btn:hover {
  background: var(--theme-border_hover);
  transform: translateY(-1px);
}

.btn.primary {
  background: linear-gradient(135deg, var(--theme-accent_primary), var(--theme-accent_secondary));
  border-color: var(--theme-accent_primary);
  color: white;
  box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
}

.btn.primary:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
}

.btn.danger {
  border-color: var(--theme-error);
  color: var(--theme-error);
}

.btn.danger:hover {
  background: rgba(239, 68, 68, 0.1);
}

.btn.success {
  border-color: var(--theme-success);
  color: var(--theme-success);
}

.btn.success:hover {
  background: rgba(16, 185, 129, 0.1);
}

.input, select, textarea {
  width: 100%;
  padding: 10px 12px;
  background: var(--theme-card_bg);
  border: 1px solid var(--theme-border_color);
  color: var(--theme-text_primary);
  border-radius: 10px;
  transition: all 0.2s ease;
  font-family: inherit;
}
.option{
  background: var(--theme-card_bg);
  color: var(--theme-text_primary);
}
.input:focus, select:focus, textarea:focus {
  outline: none;
  border-color: var(--theme-accent_primary);
  box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
  background: var(--theme-border_hover);
}

.input::placeholder, textarea::placeholder {
  color: var(--theme-text_muted);
}

.row {
  display: grid;
  gap: 14px;
}

.grid-2 {
  grid-template-columns: 1fr 1fr;
}

.table {
  width: 100%;
  border-collapse: collapse;
  background: var(--theme-card_bg);
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 4px 20px var(--theme-shadow_primary);
}

.table th, .table td {
  padding: 12px;
  border-bottom: 1px solid var(--theme-border_color);
  text-align: left;
}

.table th {
  background: var(--theme-border_color);
  font-weight: 600;
  color: var(--theme-text_primary);
}

.table tr:hover {
  background: var(--theme-border_hover);
}

.badge {
  display: inline-block;
  padding: 4px 8px;
  border-radius: 999px;
  background: var(--theme-border_color);
  font-size: 12px;
  color: var(--theme-text_secondary);
  font-weight: 500;
}

.badge.primary {
  background: var(--theme-accent_primary);
  color: white;
}

.badge.success {
  background: var(--theme-success);
  color: white;
}

.badge.warning {
  background: var(--theme-warning);
  color: white;
}

.badge.error {
  background: var(--theme-error);
  color: white;
}

.topbar {
  display: flex;
  gap: 10px;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 16px;
}

nav a {
  margin-right: 10px;
  color: var(--theme-text_secondary);
  transition: color 0.2s ease;
}

nav a:hover {
  color: var(--theme-text_primary);
}

h1, h2, h3 {
  margin: 0 0 10px;
  color: var(--theme-text_primary);
}

.small {
  font-size: 12px;
  color: var(--theme-text_muted);
}

.success {
  color: var(--theme-success);
}

.error {
  color: var(--theme-error);
}

.warning {
  color: var(--theme-warning);
}

.info {
  color: var(--theme-info);
}

/* Theme Switcher Component */
.theme-switcher {
  position: fixed;
  top: 20px;
  right: 20px;
  z-index: 1000;
  background: var(--theme-card_bg);
  border: 1px solid var(--theme-border_color);
  border-radius: 12px;
  padding: 16px;
  backdrop-filter: blur(20px);
  box-shadow: 0 4px 20px var(--theme-shadow_primary);
  min-width: 200px;
}

.theme-switcher.collapsed {
  padding: 8px;
  min-width: auto;
}

.theme-switcher-toggle {
  background: none;
  border: none;
  color: var(--theme-text_primary);
  cursor: pointer;
  font-size: 18px;
  padding: 4px;
  border-radius: 6px;
  transition: background 0.2s ease;
}

.theme-switcher-toggle:hover {
  background: var(--theme-border_hover);
}

.theme-options {
  margin-top: 12px;
}

.theme-option {
  display: block;
  width: 100%;
  text-align: left;
  background: none;
  border: none;
  color: var(--theme-text_secondary);
  padding: 8px 12px;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.2s ease;
  margin-bottom: 4px;
}

.theme-option:hover {
  background: var(--theme-border_hover);
  color: var(--theme-text_primary);
}

.theme-option.active {
  background: var(--theme-accent_primary);
  color: white;
}

@media (max-width: 768px) {
  .theme-switcher {
    position: relative;
    top: auto;
    right: auto;
    margin-bottom: 20px;
  }
}
