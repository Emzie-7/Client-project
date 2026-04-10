<?php $role = current_user_role(); ?>
<?php
$workerUnreadAlertCount = 0;
$workerRoleTitle = null;
$workerCaps = [];
$workspaceLabel = null;
$navbarSearchQuery = trim((string) ($_GET['q'] ?? ''));
if ($role === 'worker') {
    $workerRoleTitle = (string) (current_worker_role() ?? 'General Worker');
    $workerCaps = worker_capability_map($workerRoleTitle);
    $workspaceLabel = worker_workspace_label($workerRoleTitle);

    require_once __DIR__ . '/../app/db.php';
    $sidebarPdo = db_connection();
    if ($sidebarPdo) {
        ensure_worker_alerts_table($sidebarPdo);
        $sidebarUser = current_user();
        $sidebarWorkerEmail = (string) ($sidebarUser['email'] ?? '');
        if ($sidebarWorkerEmail !== '') {
            $countStmt = $sidebarPdo->prepare('SELECT COUNT(*) FROM worker_alerts WHERE worker_email = ? AND is_read = 0');
            $countStmt->execute([$sidebarWorkerEmail]);
            $workerUnreadAlertCount = (int) $countStmt->fetchColumn();
        }
    }
}
?>
<?php if ($role === 'admin'): ?>
    <div class="admin-topbar admin-topbar--shell mb-0">
        <div class="admin-topbar__menu">
            <button class="btn admin-menu-toggle" type="button" id="adminMenuToggle" aria-expanded="false" aria-controls="adminSidebar">
                Menu
            </button>
        </div>
        <div class="admin-topbar__title">
            <p class="admin-topbar__eyebrow mb-1">VIP FARM</p>
        </div>
        <div class="admin-topbar__search">
            <form class="topbar-search-form" action="search.php" method="get">
                <input type="text" name="q" class="form-control" value="<?php echo htmlspecialchars($navbarSearchQuery); ?>" placeholder="Search orders, workers, customers, batches">
                <button class="btn btn-success" type="submit">Search</button>
            </form>
        </div>
        <div class="admin-topbar__actions">
            <a class="btn btn-outline-secondary" href="admin_users.php">Add Worker</a>
            <a class="btn btn-outline-secondary" href="admin_inbox.php">Inbox</a>
            <a class="btn btn-success" href="admin_orders.php">Orders</a>
            <a class="btn btn-outline-danger" href="logout.php">Logout</a>
        </div>
    </div>
<?php endif; ?>
<?php if ($role === 'worker'): ?>
    <div class="worker-topbar worker-topbar--shell mb-0">
        <div class="worker-topbar__menu">
            <button class="btn worker-menu-toggle" type="button" id="workerMenuToggle" aria-expanded="false" aria-controls="workerSidebar">
                Menu
            </button>
        </div>
        <div class="worker-topbar__title">
            <p class="worker-topbar__eyebrow mb-1">VIP FARM</p>
        </div>
        <div class="worker-topbar__search">
            <form class="topbar-search-form" action="search.php" method="get">
                <input type="text" name="q" class="form-control" value="<?php echo htmlspecialchars($navbarSearchQuery); ?>" placeholder="Search workspace, updates, notifications">
                <button class="btn btn-success" type="submit">Search</button>
            </form>
        </div>
        <div class="worker-topbar__actions">
            <a class="btn btn-outline-secondary worker-notification-btn <?php echo $workerUnreadAlertCount > 0 ? 'has-unread' : ''; ?>" href="worker_notifications.php">
                <span class="worker-notification-btn__icon-wrap">
                    <?php if ($workerUnreadAlertCount > 0): ?>
                        <span class="worker-notification-btn__count"><?php echo $workerUnreadAlertCount; ?></span>
                    <?php endif; ?>
                    <img src="../assets/p7.png" alt="Notifications" class="worker-notification-btn__icon">
                </span>
                <span>Notifications</span>
            </a>
            <a class="btn btn-success" href="worker_hub.php"><?php echo htmlspecialchars((string) ($workspaceLabel ?? 'Workspace')); ?></a>
        </div>
    </div>
<?php endif; ?>
<?php if ($role === 'customer'): ?>
    <div class="customer-topbar customer-topbar--shell <?php echo ($active_page ?? '') === 'customer' ? 'customer-topbar--overlay' : ''; ?> mb-0">
        <div class="customer-topbar__menu">
            <button class="btn customer-menu-toggle" type="button" id="customerMenuToggle" aria-expanded="false" aria-controls="customerSidebar">
                Menu
            </button>
        </div>
        <div class="customer-topbar__title">
            <p class="customer-topbar__eyebrow mb-1">VIP FARM</p>
        </div>
        <div class="customer-topbar__search">
            <form class="topbar-search-form" action="search.php" method="get">
                <input type="text" name="q" class="form-control" value="<?php echo htmlspecialchars($navbarSearchQuery); ?>" placeholder="Search birds, orders, updates">
                <button class="btn btn-success" type="submit">Search</button>
            </form>
        </div>
        <div class="customer-topbar__actions">
            <a class="btn btn-outline-secondary" href="customer_orders.php">My Orders</a>
            <a class="btn btn-outline-secondary" href="customer_notifications.php">Notifications</a>
            <a class="btn btn-success" href="customer_order.php">Place Order</a>
        </div>
    </div>
<?php endif; ?>
<?php if ($role === 'admin'): ?>
    <div class="admin-sidebar-overlay" id="adminSidebarOverlay"></div>
<?php endif; ?>
<?php if ($role === 'worker'): ?>
    <div class="worker-sidebar-overlay" id="workerSidebarOverlay"></div>
<?php endif; ?>
<?php if ($role === 'customer'): ?>
    <div class="customer-sidebar-overlay" id="customerSidebarOverlay"></div>
<?php endif; ?>
<div class="row g-0 app-layout">
<aside id="<?php echo $role === 'admin' ? 'adminSidebar' : ($role === 'worker' ? 'workerSidebar' : ($role === 'customer' ? 'customerSidebar' : 'appSidebar')); ?>" class="col-xl-2 col-lg-3 app-sidebar <?php echo $role === 'admin' ? 'admin-sidebar' : ($role === 'worker' ? 'worker-sidebar' : ($role === 'customer' ? 'customer-sidebar' : 'standard-sidebar')); ?>">
    <div class="app-sidebar__inner">
        <div class="app-brand">
            <span class="app-brand__mark">V</span>
            <div>
                <h5 class="mb-0">VIP FARM</h5>
                <?php if ($role === 'admin'): ?>
                    <p class="app-brand__meta mb-0">Admin Console</p>
                <?php elseif ($role === 'worker'): ?>
                    <p class="app-brand__meta mb-0">Worker Workspace</p>
                <?php elseif ($role === 'customer'): ?>
                    <p class="app-brand__meta mb-0">Customer Portal</p>
                <?php endif; ?>
            </div>
        </div>

    <ul class="nav flex-column gap-2 app-nav">
        <?php if ($role === 'admin'): ?>
            <li class="nav-item"><a class="nav-link <?php echo ($active_page ?? '') === 'dashboard' ? 'active' : ''; ?>" href="dashboard.php">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link <?php echo ($active_page ?? '') === 'admin_inbox' ? 'active' : ''; ?>" href="admin_inbox.php">Operations Inbox</a></li>
            <li class="nav-item"><a class="nav-link <?php echo ($active_page ?? '') === 'admin_payroll' ? 'active' : ''; ?>" href="admin_payroll.php">Payroll</a></li>
            <?php
            $operationsPages = ['flocks', 'water', 'environment', 'health', 'alerts'];
            $operationsOpen = in_array(($active_page ?? ''), $operationsPages, true);
            ?>
            <li class="nav-item">
                <button class="nav-link app-nav-toggle <?php echo $operationsOpen ? 'active' : ''; ?>" type="button" data-toggle-target="adminOperationsMenu" aria-expanded="<?php echo $operationsOpen ? 'true' : 'false'; ?>">
                    <span>Farm Operations</span>
                    <span class="app-nav-toggle__icon"><?php echo $operationsOpen ? '-' : '+'; ?></span>
                </button>
                <div id="adminOperationsMenu" class="app-subnav <?php echo $operationsOpen ? 'is-open' : ''; ?>">
                    <a class="nav-link app-subnav__link <?php echo ($active_page ?? '') === 'flocks' ? 'active' : ''; ?>" href="flocks.php">Flocks</a>
                    <a class="nav-link app-subnav__link <?php echo ($active_page ?? '') === 'water' ? 'active' : ''; ?>" href="water.php">Water</a>
                    <a class="nav-link app-subnav__link <?php echo ($active_page ?? '') === 'environment' ? 'active' : ''; ?>" href="environment.php">Environment</a>
                    <a class="nav-link app-subnav__link <?php echo ($active_page ?? '') === 'health' ? 'active' : ''; ?>" href="health.php">Health</a>
                    <a class="nav-link app-subnav__link <?php echo ($active_page ?? '') === 'alerts' ? 'active' : ''; ?>" href="alerts.php">Alerts</a>
                </div>
            </li>
            <li class="nav-item"><a class="nav-link <?php echo ($active_page ?? '') === 'admin_users' ? 'active' : ''; ?>" href="admin_users.php">Users</a></li>
            <li class="nav-item"><a class="nav-link <?php echo ($active_page ?? '') === 'reports' ? 'active' : ''; ?>" href="reports.php">Reports</a></li>
            <li class="nav-item">
                <a class="nav-link d-flex align-items-center gap-2 <?php echo ($active_page ?? '') === 'settings' ? 'active' : ''; ?>" href="settings.php">
                    <img src="../assets/p8.png" alt="Settings" class="sidebar-nav-icon">
                    <span>Settings</span>
                </a>
            </li>
        <?php elseif ($role === 'worker'): ?>
            <li class="nav-item"><a class="nav-link <?php echo ($active_page ?? '') === 'worker_overview' ? 'active' : ''; ?>" href="worker.php">Overview</a></li>
            <li class="nav-item"><a class="nav-link <?php echo ($active_page ?? '') === 'worker_hub' ? 'active' : ''; ?>" href="worker_hub.php"><?php echo htmlspecialchars($workspaceLabel ?? 'Operations Hub'); ?></a></li>
            <?php if (user_can_manage_domain('flocks')): ?>
                <li class="nav-item"><a class="nav-link <?php echo ($active_page ?? '') === 'flocks' ? 'active' : ''; ?>" href="flocks.php">Flocks</a></li>
            <?php endif; ?>
            <?php if (user_can_manage_domain('health')): ?>
                <li class="nav-item"><a class="nav-link <?php echo ($active_page ?? '') === 'health' ? 'active' : ''; ?>" href="health.php">Health</a></li>
            <?php endif; ?>
            <?php if (user_can_manage_domain('environment')): ?>
                <li class="nav-item"><a class="nav-link <?php echo ($active_page ?? '') === 'environment' ? 'active' : ''; ?>" href="environment.php">Environment</a></li>
            <?php endif; ?>
            <?php if (user_can_manage_domain('water_metrics')): ?>
                <li class="nav-item"><a class="nav-link <?php echo ($active_page ?? '') === 'water' ? 'active' : ''; ?>" href="water.php">Water</a></li>
            <?php endif; ?>
            <?php if (!empty($workerCaps['manage_orders'])): ?>
                <li class="nav-item"><a class="nav-link <?php echo ($active_page ?? '') === 'worker_orders' ? 'active' : ''; ?>" href="worker_orders.php">Demand Queue</a></li>
            <?php endif; ?>
            <?php if (!empty($workerCaps['manage_payments'])): ?>
                <li class="nav-item"><a class="nav-link <?php echo ($active_page ?? '') === 'worker_payments' ? 'active' : ''; ?>" href="worker_payments.php">Payment Desk</a></li>
            <?php endif; ?>
            <?php if (!empty($workerCaps['submit_reports'])): ?>
                <li class="nav-item"><a class="nav-link <?php echo ($active_page ?? '') === 'worker_report' ? 'active' : ''; ?>" href="worker_report.php">Generate Report</a></li>
            <?php endif; ?>
            <?php if (!empty($workerCaps['view_reports'])): ?>
                <li class="nav-item"><a class="nav-link <?php echo ($active_page ?? '') === 'worker_reports' ? 'active' : ''; ?>" href="worker_reports.php">Submitted Updates</a></li>
            <?php endif; ?>
            <li class="nav-item"><a class="nav-link <?php echo ($active_page ?? '') === 'worker_payroll' ? 'active' : ''; ?>" href="worker_payroll.php">Payroll</a></li>
            <li class="nav-item"><a class="nav-link text-danger" href="logout.php">Logout</a></li>
        <?php elseif ($role === 'customer'): ?>
            <li class="nav-item"><a class="nav-link <?php echo ($active_page ?? '') === 'customer' ? 'active' : ''; ?>" href="customer.php">Overview</a></li>
            <li class="nav-item"><a class="nav-link <?php echo ($active_page ?? '') === 'customer_available' ? 'active' : ''; ?>" href="customer_available.php">Available Birds</a></li>
            <li class="nav-item"><a class="nav-link <?php echo ($active_page ?? '') === 'customer_quality' ? 'active' : ''; ?>" href="customer_quality.php">Quality and Care</a></li>
            <li class="nav-item"><a class="nav-link <?php echo ($active_page ?? '') === 'customer_order' ? 'active' : ''; ?>" href="customer_order.php">Place Order</a></li>
            <li class="nav-item"><a class="nav-link <?php echo ($active_page ?? '') === 'customer_orders' ? 'active' : ''; ?>" href="customer_orders.php">My Orders</a></li>
            <li class="nav-item"><a class="nav-link <?php echo ($active_page ?? '') === 'customer_notifications' ? 'active' : ''; ?>" href="customer_notifications.php">Notifications</a></li>
            <li class="nav-item"><a class="nav-link text-danger" href="logout.php">Logout</a></li>
        <?php endif; ?>
    </ul>
    </div>
</aside>
<main class="col-xl-10 col-lg-9 app-main <?php echo $role === 'admin' ? 'admin-main' : ''; ?>">
    <div class="app-main__inner">
