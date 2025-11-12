<?php
$PRN_MODE = getenv('PRN_MODE') ?: 'FILE';        // FILE | SOCKET | WIN | SAVE
$PRN_FILE = getenv('PRN_FILE') ?: '/dev/usb/lp0'; // Linux
$PRN_HOST = getenv('PRN_HOST') ?: '192.168.1.200'; // Red
$PRN_PORT = (int)(getenv('PRN_PORT') ?: 9100);
$PRN_WIN  = getenv('PRN_WIN') ?: 'LPT1';          // Windows
$PRN_SAVE_DIR = __DIR__ . '/../tickets_out';      // SAVE
$LINE_CHARS = 48;
$HEADER_TITLE = "RESTOBAR AREQUIPA";
$HEADER_RUC   = "";
$SHOW_QR = false;
