<?php

echo <<<HTML
<style>
    .chips {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      margin-top: 8px
    }

    .chip {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: #f3f4f6;
      color: #111827;
      border-radius: 16px;
      padding: 6px 10px;
      font-size: 13px;
      border: 1px solid #e5e7eb
    }

    .chip-ava {
      width: 20px;
      height: 20px;
      border-radius: 50%;
      background: #e5e7eb;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 10px;
      color: #374151;
      user-select: none;
      object-fit: cover
    }

    .chip-x {
      border: 0;
      background: transparent;
      cursor: pointer;
      padding: 0 4px;
      font-weight: 700
    }

    .to-wrap {
      display: grid;
      grid-template-columns: 1fr;
      gap: 8px
    }

    /* Floating status stamp (screen) */
    #mail-card {
      position: relative;
    }

    .print-status {
      position: absolute;
      inset-block-start: 12px;
      inset-inline-end: 12px;
      /* RTL/LTR aware */
      display: inline-flex;
      align-items: center;
      gap: .5rem;
      border: 3px dashed gray;
      border-radius: 8px;
      font-weight: bold;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
      transform: rotate(-10deg);
      font-size: 10px;
      padding: 10px 30px;
      background: rgba(0, 0, 0, .04);
    }

    .print-status.status-accepted {
      color: #0f6d0f;
      border-color: #0f6d0f;
      background-color: #dcfce755;
    }

    .print-status.status-rejected {
      color: #8b0000;
      border-color: #8b0000;
      background-color: #fee2e255;
    }

    .print-status.status-pending {
      color: #b45309;
      border-color: #b45309;
      background-color: #fef3c755;
    }

    .status-pending {
      color: orange
    }

    .status-accepted {
      color: green
    }

    .status-rejected {
      color: red
    }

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
      animation: shake .4s both
    }

    /* ===== Print ===== */
    .print-header {
      display: none
    }

    .print-footer {
      display: none
    }

    .print {
      display: none
    }

    @media print {
      body .print {
        display: block
      }

      body,
      html {
        margin: 0;
        padding: 0;
        overflow: visible;
        font-family: Arial, sans-serif
      }

      body {
        background: white;
        color: black;
        font-size: 14px
      }

      .print {
        display: block;
        position: relative;
        width: 210mm;
        height: 284mm;
        overflow: hidden;
        font-family: 'Calibri', sans-serif
      }

      .topbar nav a,
      .topbar nav button {
        display: none
      }

      .topbar {
        display: none
      }

      .print-header {
        display: block;
        width: 100%;
        height: auto
      }

      .print-header img {
        width: 100%;
        height: auto
      }

      .print-footer {
        position: absolute;
        bottom: 0;
        display: block;
        width: 100%;
        height: auto
      }

      .print-doneby {
        position: absolute;
        bottom: 37mm;
        right: 29mm;
        font-size: 11px;
        font-weight: bold;
        text-align: left
      }
      .print-done-signature{
        position: absolute;
        right: 5mm;
        /* img fit */
        width: auto;
        height: 10mm !important;
        display: block;
        transform: rotate(-45deg);
        margin: 0 auto;
        object-fit: contain;
      }

      .print-signature {
        position: absolute;
        bottom: 3mm;
        left: 50%;
        transform: translateX(-50%);
        /* img fit */
        width: auto;
        height: 20mm !important;
        display: block;
        margin: 0 auto;
        object-fit: contain;
      }



      .print-footer img {
        width: 100%;
        height: auto
      }

      .not-print {
        display: none !important
      }

      a[href]:after {
        content: none !important
      }

      #content a:link:after,
      #content a:visited:after {
        content: \" (\" attr(href) \") \";
        font-size: 90%
      }

      .print-subject {
        position: absolute;
        width: 30mm;
        height: auto;
        text-align: right;
        align-content: end;
        padding-top: 2mm;
        top: 77mm;
        left: 15mm
      }

      .print-subject h1 {
        font-size: 12px;
        margin-bottom: 4px;
        font-weight: normal
      }

      .print-to {
        position: absolute;
        top: 65mm;
        right: 20mm;
        font-size: 20px;
        font-weight: bold
      }

      .print-to_appricate {
        position: absolute;
        width: 150mm;
        top: 65mm;
        left: 30mm;
        font-size: 20px;
        font-weight: bold;
        text-align: left
      }


      .print-content {
        position: absolute;
        top: 75mm;
        left: 20mm;
        right: 20mm;
        font-size: 18px;
        line-height: 1.5;
        white-space: pre-wrap;
        word-wrap: break-word;
        text-align: right
      }

      .print-content.first {
        top: 85mm
      }

      .print:not(:first-of-type) .print-content {
        top: 60mm
      }

      .print-sender {
        position: absolute;
        bottom: 30mm;
        left: 20mm;
        font-size: 18px;
        font-weight: bold;
        text-align: center
      }
     .print-ceo-stamp{
        position: absolute;
        bottom: 50mm;
        left: 120mm;
        width: 40mm;
        height: auto;
        transform: rotate(-15deg);
      }

      .print-sender span {
        font-weight: normal
      }

      .print-year {
        position: absolute;
        top: 37mm;
        right: 50mm;
        font-size: 18px;
        font-weight: bold
      }

      @font-face {
        font-family: 'Tharwat Emara Ruqaa';
        src: url('https://mails.alrannah.sa/assets/tharwat-emara-ruqaa-light.ttf') format('truetype');
        font-weight: normal;
        font-style: normal;
      }

      .print-note {
        position: absolute;
        bottom: 6mm;
        right: -76mm;
        font-size: 16px;
        transform: rotate(-15deg);
        align-content: baseline;
        color: #0f6d0f;
        text-wrap: break-word;
        width: 55mm;
        padding: 1mm;
        height: 34mm;
        font-family: 'Tharwat Emara Ruqaa', serif !important;
      }

      .print-note-signature {
        position: absolute;
        bottom: -<?= $lines*5?>;
        right: 0mm;
        width: 25mm;
        height: auto;
      }

      .print-note-stamp {
        position: absolute;
        bottom: 4mm;
        right: 50mm;
        width: 35mm;
        height: auto;
        transform: rotate(-10deg);
      }

      .print-month {
        position: absolute;
        top: 37mm;
        right: 40mm;
        font-size: 18px;
        font-weight: bold
      }

      .print-day {
        position: absolute;
        top: 37mm;
        right: 25mm;
        font-size: 18px;
        font-weight: bold
      }


      .print-status {
        display: none !important;
      }

      @page {
        size: A4;
        margin: 0
      }
    }

    .ltr-force {
      direction: ltr !important;
      text-align: left !important
    }

    .rtl-force {
      direction: rtl !important;
      text-align: right !important
    }

    .embedded {
      display: block;
      height: 8px;
      background-color: #ccc
    }

    blockquote {
      margin: 8px 0;
      padding: 8px 12px;
      border-inline-start: 4px solid #ccc;
      background: #11141a;
      border-radius: 6px
    }

    .open {
      height: 500px !important;
      transition: height 1s ease;
      overflow: hidden !important
    }

    .closed {
      height: 55px !important;
      transition: height .3s ease;
      overflow: hidden !important
    }
  </style>
HTML;
