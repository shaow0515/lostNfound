<?php
// Module owner: Ng Shao Wei.
$isAdmin = $actor['role'] === 'admin';
$dashboardQuery = array_intersect_key(foundListQuery(), ['from_dashboard' => true]);
$tabs = [
    [$isAdmin ? 'unclaimed.index' : 'found.index', $isAdmin ? 'Unclaimed tracking' : 'Found items', $dashboardQuery],
    ['found.create', 'Register found item', $dashboardQuery],
    $isAdmin
        ? ['found.intake', 'Campus intake', $dashboardQuery + ['intake_status' => 'pending_intake']]
        : ['found.mine', 'My registered items', []],
];
?>
<nav class="found-workflow-tabs" aria-label="Found item views">
  <?php foreach ($tabs as [$tabRoute, $tabLabel, $tabQuery]): ?>
    <a href="<?= escape(route($tabRoute, [], $tabQuery)) ?>"<?= routeIs($tabRoute) ? ' aria-current="page"' : '' ?>><?= escape($tabLabel) ?></a>
  <?php endforeach; ?>
</nav>
