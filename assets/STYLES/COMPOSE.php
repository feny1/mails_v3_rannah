<?php

// echo the whole text below 

echo "
<style>
    * {
      box-sizing: border-box;
    }

    body {
      background: linear-gradient(180deg, var(--theme-primary_bg) 0%, var(--theme-secondary_bg) 100%);
      margin: 0;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      min-height: 100vh;
      color: var(--theme-text_primary);
      line-height: 1.5;
      padding: 0;
    }

    .mail-shell {
      display: flex;
      flex-direction: column;
      min-height: 100vh;
      width: 100%;
      max-width: 1200px;
      margin: 0 auto;
      padding: 0;
      border-radius: 0;
      overflow: hidden;
      box-shadow: none;
      border: none;
      background: var(--theme-backdrop_blur);
    }

    .main-content {
      padding: 32px;
      flex: 1;
      width: 100%;
      max-width: 1200px;
      margin: 0 auto;
      display: block;
      background: transparent;
    }

    .mail-header {
      position: sticky;
      top: 0;
      z-index: 1000;
      width: 100%;
      background: linear-gradient(180deg,
          var(--theme-backdrop_blur) 0%,
          var(--theme-secondary_bg) 100%);
      backdrop-filter: blur(20px);
      border: none;
      border-bottom: 1px solid var(--theme-border_color);
      border-radius: 0;
      margin-bottom: 0;
      box-shadow:
        0 4px 16px var(--theme-shadow_primary),
        0 1px 4px var(--theme-shadow_secondary);
      transition: all 0.2s ease;
      min-height: 72px;
      position: relative;
    }

    .mail-header::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 3px;
      background: linear-gradient(90deg,
          var(--theme-accent_secondary) 0%,
          var(--theme-accent_primary) 50%,
          var(--theme-accent_secondary) 100%);
    }

    .navbar-container {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 16px 32px;
      width: 100%;
      gap: 24px;
      position: relative;
      z-index: 2;
    }

    .navbar-section {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .navbar-left {
      justify-content: flex-start;
      flex: 0 0 auto;
      min-width: 200px;
    }

    .navbar-center {
      justify-content: center;
      flex: 1;
      gap: 20px;
    }

    .navbar-right {
      justify-content: flex-end;
      flex: 0 0 auto;
      min-width: 300px;
    }

    .brand {
      display: flex;
      align-items: center;
      gap: 12px;
      color: var(--theme-text_primary);
      font-weight: 700;
      font-size: 20px;
      white-space: nowrap;
      position: relative;
      padding: 8px 16px;
      border-radius: 4px;
      background: var(--theme-card_bg);
      border: 1px solid var(--theme-border_color);
      transition: all 0.2s ease;
      cursor: pointer;
      letter-spacing: 0.5px;
    }

    .brand::before {
      content: '■';
      font-size: 16px;
      margin-right: 4px;
      color: var(--theme-accent_primary);
      font-weight: 900;
    }

    .brand span {
      background: linear-gradient(135deg, var(--theme-text_primary) 0%, var(--theme-text_secondary) 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }

    .content-like {
      background: var(--theme-card_bg);
      backdrop-filter: blur(20px);
      border: 1px solid var(--theme-border_color);
      border-radius: 16px;
      box-shadow: 0 4px 20px var(--theme-shadow_primary);
      transition: all 0.3s ease;
      padding: 32px;
      min-height: 600px;
      width: 100%;
      box-sizing: border-box;
      position: relative;
      overflow: auto;
      margin-bottom: 24px;
    }

    .content-like:hover {
      box-shadow: 0 8px 32px var(--theme-shadow_secondary);
      border-color: var(--theme-border_hover);
    }

    /* Navigation Links */
    .nav-link {
      color: var(--theme-text_secondary);
      text-decoration: none;
      padding: 8px 16px;
      border-radius: 8px;
      transition: all 0.2s ease;
      font-weight: 500;
      border: 1px solid transparent;
    }

    .nav-link:hover {
      background: var(--theme-border_hover);
      color: var(--theme-text_primary);
      border-color: var(--theme-border_color);
    }

    /* Button Styles */
    .btn {
      padding: 8px 16px;
      border: none;
      border-radius: 8px;
      font-weight: 600;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: all 0.2s ease;
      cursor: pointer;
      font-size: 14px;
      border: 1px solid transparent;
    }

    .btn-primary {
      background: linear-gradient(135deg, var(--theme-accent_primary), var(--theme-accent_secondary));
      color: white;
      box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
    }

    .btn-primary:hover {
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
    }

    .btn-secondary {
      background: var(--theme-border_hover);
      color: var(--theme-text_primary);
      border: 1px solid var(--theme-border_color);
    }

    .btn-secondary:hover {
      background: var(--theme-border_color);
      transform: translateY(-1px);
    }

    /* Form Elements */
    .input,
    .textarea {
      width: 100%;
      padding: 12px 16px;
      background: var(--theme-card_bg);
      border: 1px solid var(--theme-border_color);
      border-radius: 8px;
      color: var(--theme-text_primary);
      font-size: 14px;
      transition: all 0.2s ease;
      font-family: inherit;
    }

    .input:focus,
    .textarea:focus {
      outline: none;
      border-color: var(--theme-accent_primary);
      box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
      background: var(--theme-border_hover);
    }

    .input::placeholder,
    .textarea::placeholder {
      color: var(--theme-text_muted);
    }

    .input:disabled {
      opacity: 0.5;
      cursor: not-allowed;
    }

    select.input {
      cursor: pointer;
    }

    select.input option {
      background: var(--theme-secondary_bg);
      color: var(--theme-text_primary);
    }

    textarea.input {
      resize: vertical;
      min-height: 120px;
    }

    label {
      display: block;
      color: var(--theme-text_secondary);
      font-weight: 500;
      margin-bottom: 8px;
      margin-top: 16px;
      font-size: 14px;
    }

    label:first-child {
      margin-top: 0;
    }

    /* Recipients chips UI */
    .chips {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      margin-top: 8px;
    }

    .chip {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: rgba(59, 130, 246, 0.2);
      color: white;
      border-radius: 16px;
      padding: 6px 10px;
      font-size: 13px;
      border: 1px solid rgba(59, 130, 246, 0.3);
    }

    .chip-ava {
      width: 20px;
      height: 20px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.2);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 10px;
      color: white;
      user-select: none;
      object-fit: cover;
    }

    .chip-x {
      border: 0;
      background: transparent;
      cursor: pointer;
      padding: 0 4px;
      font-weight: 700;
      color: rgba(255, 255, 255, 0.8);
      transition: color 0.2s ease;
    }

    .chip-x:hover {
      color: #ef4444;
    }

    .to-wrap {
      display: grid;
      grid-template-columns: 1fr;
      gap: 8px;
    }

    /* File upload area */
    .file-upload-area {
      border: 2px dashed rgba(255, 255, 255, 0.3);
      border-radius: 8px;
      padding: 20px;
      text-align: center;
      background: rgba(255, 255, 255, 0.02);
      transition: all 0.2s ease;
      cursor: pointer;
    }

    .file-upload-area:hover {
      border-color: rgba(59, 130, 246, 0.5);
      background: rgba(59, 130, 246, 0.05);
    }

    .file-upload-area.dragover {
      border-color: #3b82f6;
      background: rgba(59, 130, 246, 0.1);
    }

    /* Attachment display */
    .attachment-item {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 8px 12px;
      background: rgba(255, 255, 255, 0.05);
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 6px;
      margin-top: 8px;
    }

    .attachment-name {
      flex: 1;
      font-size: 13px;
      color: rgba(255, 255, 255, 0.9);
    }

    .attachment-remove {
      background: none;
      border: none;
      color: #ef4444;
      cursor: pointer;
      padding: 4px 8px;
      border-radius: 4px;
      transition: background 0.2s ease;
    }

    .attachment-remove:hover {
      background: rgba(239, 68, 68, 0.1);
    }

    /* Shake animation for validation feedback */
    @keyframes shake {

      10%,
      90% {
        transform: translateX(-1px)
      }

      20%,
      80% {
        transform: translateX(2px)
      }

      30%,
      50%,
      70% {
        transform: translateX(-4px)
      }

      40%,
      60% {
        transform: translateX(4px)
      }
    }

    .shake {
      animation: shake .4s both;
    }

    /* Live page meter */
    .meter {
      margin-top: 6px;
      font-size: 12px;
      color: rgba(255, 255, 255, 0.6);
    }

    .meter strong {
      color: rgba(255, 255, 255, 0.9);
    }

    /* Mobile Responsive */
    @media (max-width: 768px) {
      .main-content {
        padding: 12px;
      }

      .navbar-container {
        padding: 12px 16px;
        flex-direction: row;
        gap: 12px;
      }

      .navbar-left {
        min-width: auto;
        flex: 0 0 auto;
        display: flex;
        align-items: center;
        gap: 12px;
      }

      .navbar-center {
        display: none;
      }

      .navbar-right {
        min-width: auto;
        flex: 1;
        justify-content: flex-end;
        gap: 8px;
      }

      .navbar-right .btn {
        padding: 6px 10px;
        font-size: 12px;
      }

      .mobile-menu-btn {
        display: block;
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 8px;
        padding: 8px 10px;
        color: white;
        cursor: pointer;
        font-size: 18px;
        transition: all 0.2s ease;
        line-height: 1;
      }

      .mobile-menu-btn:hover {
        background: rgba(255, 255, 255, 0.2);
      }

      .content-like {
        padding: 20px;
      }
    }

    @media (min-width: 769px) {
      .mobile-menu-btn {
        display: none;
      }
    }

    /* Mobile Drawer */
    .drawer-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.6);
      backdrop-filter: blur(4px);
      z-index: 998;
      opacity: 0;
      visibility: hidden;
      transition: all 0.3s ease;
      -webkit-tap-highlight-color: transparent;
    }

    .drawer-overlay.active {
      opacity: 1;
      visibility: visible;
    }

    .mobile-drawer {
      position: fixed;
      top: 0;
      left: 0;
      width: 280px;
      height: 100%;
      background: rgba(15, 23, 42, 0.98);
      backdrop-filter: blur(20px);
      border-right: 1px solid rgba(255, 255, 255, 0.2);
      z-index: 999;
      transform: translateX(-100%);
      transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      overflow-y: auto;
      padding: 20px 0;
      box-shadow: 4px 0 20px rgba(0, 0, 0, 0.3);
    }

    .mobile-drawer.active {
      transform: translateX(0);
    }

    .drawer-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 0 20px;
      margin-bottom: 20px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      padding-bottom: 16px;
    }

    .drawer-close {
      background: rgba(255, 255, 255, 0.1);
      border: 1px solid rgba(255, 255, 255, 0.2);
      color: white;
      font-size: 20px;
      cursor: pointer;
      padding: 8px;
      border-radius: 8px;
      transition: all 0.3s ease;
      width: 36px;
      height: 36px;
      display: flex;
      align-items: center;
      justify-content: center;
      -webkit-tap-highlight-color: transparent;
    }

    .drawer-close:hover,
    .drawer-close:active {
      background: rgba(255, 255, 255, 0.2);
      transform: scale(1.05);
    }

    .drawer-nav {
      list-style: none;
      padding: 0 16px;
    }

    .drawer-nav-item {
      margin-bottom: 6px;
    }

    .drawer-nav-link {
      display: flex;
      align-items: center;
      padding: 14px 16px;
      color: rgba(255, 255, 255, 0.9);
      text-decoration: none;
      border-radius: 12px;
      transition: all 0.3s ease;
      font-weight: 500;
      gap: 12px;
      font-size: 15px;
      -webkit-tap-highlight-color: transparent;
      position: relative;
    }

    .drawer-nav-link:hover,
    .drawer-nav-link:active,
    .drawer-nav-link.active {
      background: rgba(59, 130, 246, 0.2);
      color: white;
      transform: translateX(4px);
      border-left: 3px solid #3b82f6;
    }

    .drawer-nav-icon {
      font-size: 18px;
      width: 24px;
      text-align: center;
      flex-shrink: 0;
    }

    @media (min-width: 769px) {

      .drawer-overlay,
      .mobile-drawer {
        display: none;
      }
    }

    /* Print Preview Styles - Original A4 styling preserved */
    .screen-preview .print-content {
      position: absolute;
      top: 75mm;
      left: 20mm;
      right: 20mm;
      font-size: 18px;
      line-height: 1.5;
      white-space: pre-wrap;
      word-wrap: break-word;
      text-align: right;
      color: #000;
    }

    .screen-preview .print-content.first {
      top: 85mm;
    }

    .screen-preview .print:not(:first-of-type) .print-content {
      top: 60mm;
    }

    .screen-preview .print-sender {
      position: absolute;
      bottom: 30mm;
      left: 20mm;
      font-size: 18px;
      font-weight: bold;
      text-align: center;
      color: #000;
    }

    .screen-preview .print-signature {
      position: absolute;
      bottom: 33mm;
      left: 35mm;
      font-size: 18px;
      font-weight: bold;
      text-align: center;
      width: 90px;
    }

    .screen-preview .print-sender span {
      font-weight: normal;
      color: #000;
    }

    .screen-preview .print-year {
      position: absolute;
      top: 37mm;
      right: 50mm;
      font-size: 18px;
      font-weight: bold;
      color: #000;
    }

    .screen-preview .print-month {
      position: absolute;
      top: 37mm;
      right: 40mm;
      font-size: 18px;
      font-weight: bold;
      color: #000;
    }

    .screen-preview .print-day {
      position: absolute;
      top: 37mm;
      right: 25mm;
      font-size: 18px;
      font-weight: bold;
      color: #000;
    }

    /* On-screen print preview frame (A4 look) - Original styling preserved */
    .screen-preview {
      margin-top: 20px;
      background: #f8f9fa;
      padding: 20px;
      border-radius: 8px;
    }

    .screen-preview .print-header,
    .screen-preview .print-footer {
      display: block;
    }

    .screen-preview .print-footer {
      position: absolute;
      bottom: 0;
      width: 210mm;
    }

    .screen-preview .print {
      display: block;
      position: relative;
      width: 210mm;
      height: 284mm;
      overflow: hidden;
      font-family: 'Calibri', sans-serif;
      background: #fff;
      color: #000;
      border: 1px solid #e5e7eb;
      border-radius: 6px;
      margin: 0 auto 20px auto;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    .screen-preview .print+.page-break {
      height: 18px;
    }

    .screen-preview .print-header img,
    .screen-preview .print-footer img {
      width: 100%;
      height: auto;
    }

    .screen-preview .print-doneby {
      position: absolute;
      bottom: 37mm;
      right: 29mm;
      font-size: 11px;
      font-weight: bold;
      text-align: left;
      color: #000;
    }

    /* Print preview: absolute-positioned fields */
    .screen-preview .print-subject {
      position: absolute;
      width: 30mm;
      height: 25mm;
      text-align: right;
      align-content: end;
      top: 65mm;
      left: 15mm;
      color: #000;
    }

    .screen-preview .print-subject h1 {
      font-size: 12px;
      margin-bottom: 4px;
      font-weight: normal;
      color: #000;
    }

    .screen-preview .print-to {
      position: absolute;
      top: 65mm;
      right: 20mm;
      font-size: 20px;
      font-weight: bold;
      color: #000;
    }

    .screen-preview .print-to_appricate {
      position: absolute;
      width: 150mm;
      top: 65mm;
      left: 30mm;
      font-size: 20px;
      font-weight: bold;
      text-align: left;
      color: #000;
    }

    /* Basic layout & inputs/buttons */
    .topbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 12px;
    }

    nav a,
    nav .btn {
      margin-inline-start: .4rem;
    }

    .input {
      border: 1px solid #7b7b7bff;
      border-radius: .5rem;
      padding: .5rem .6rem;
      min-height: 36px;
    }

    .btn.primary {
      background: #111827;
      color: #fff;
      border-color: #111827;
    }

    .btn[disabled] {
      opacity: .6;
      pointer-events: none;
    }

    .small {
      font-size: .9em;
    }

    /* Tooltip Styles */
    .tooltip-trigger {
      cursor: help;
      margin-left: 6px;
      margin-right: 6px;
      font-size: 16px;
      color: #6b7280;
      transition: color 0.2s ease;
      position: relative;
      display: inline-block;
    }

    .tooltip-trigger:hover {
      color: #3b82f6;
    }

    

    .tooltip-trigger[title]:hover::before {
      content: '';
      position: absolute;
      top: 120%;
      left: 50%;
      transform: translateX(-50%);
      border: 8px solid transparent;
      border-bottom-color: rgba(0, 0, 0, 0.92);
      z-index: 1001;
      pointer-events: none;
    }

    @keyframes tooltipFadeIn {
      from {
        opacity: 0;
        transform: translateX(-50%) translateY(10px);
      }
      to {
        opacity: 1;
        transform: translateX(-50%) translateY(0);
      }
    }

    /* RTL adjustments for tooltips */
    [dir='rtl'] .tooltip-trigger[title]:hover::after {
      left: 50%;
      right: auto;
      transform: translateX(-50%);
      text-align: right;
    }

    [dir='rtl'] .tooltip-trigger[title]:hover::before {
      left: 50%;
      right: auto;
      transform: translateX(-50%);
    }

    /* Responsive tooltip adjustments */
    @media (max-width: 768px) {
      .tooltip-trigger[title]:hover::after {
      content: attr(title);
      position: absolute;
      top: 130%;
      left: 50%;
      transform: translateX(-50%);
      background: rgba(0, 0, 0, 0.92);
      color: white;
      padding: 12px 16px;
      border-radius: 8px;
      font-size: 14px;
      line-height: 1.4;
      white-space: pre-line;
      min-width: 250px;
      max-width: 400px;
      width: max-content;
      text-align: right;
      z-index: 1000;
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.4);
      pointer-events: none;
      animation: tooltipFadeIn 0.3s ease-out;
      border: 1px solid rgba(255, 255, 255, 0.1);
    }
      .tooltip-trigger[title]:hover::after {
        position: fixed;
        top: auto;
        bottom: 20px;
        left: 10px;
        right: 10px;
        transform: none;
        min-width: auto;
        max-width: none;
        width: auto;
        font-size: 13px;
        padding: 12px 16px;
        border-radius: 12px;
        margin: 0;
      }
      
      .tooltip-trigger[title]:hover::before {
        display: none;
      }

      [dir='rtl'] .tooltip-trigger[title]:hover::after {
        left: 10px;
        right: 10px;
        transform: none;
        bottom: 300px;
      }
    }
  </style>
";