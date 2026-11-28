<?php

declare(strict_types=1);

$projectPath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
if ($projectPath === '.' || $projectPath === '/') $projectPath = '';
header('Location: ' . $projectPath . '/views/index.php');
exit;
