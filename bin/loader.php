<?php
// Click/loading spinner. Included by pages; identical behaviour on XAMPP and cPanel.
if (PHP_SAPI === 'cli') return;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') return; // endpoints redirect / emit JSON
if (!ob_get_level()) { ob_start(); }
?>
<script src="loader.js" defer></script>