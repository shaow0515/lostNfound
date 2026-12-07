<?php

$viewName = ($_GET['route'] ?? '') === 'admin/overview' ? 'overview.php' : 'dashboard.php';
require dirname(ROOT, 2) . '/zhanli/Views/admin/' . $viewName;