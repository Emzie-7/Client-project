</div>
</div>
</div>
<script>
const todayDate = document.getElementById('todayDate');
if (todayDate) {
    todayDate.textContent = new Date().toLocaleDateString();
}

const adminMenuToggle = document.getElementById('adminMenuToggle');
const adminSidebar = document.getElementById('adminSidebar');
const adminSidebarOverlay = document.getElementById('adminSidebarOverlay');

function setAdminSidebar(open) {
    document.body.classList.toggle('admin-sidebar-open', open);
    if (adminMenuToggle) {
        adminMenuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
}

if (adminMenuToggle && adminSidebar) {
    adminMenuToggle.addEventListener('click', function () {
        const isOpen = document.body.classList.contains('admin-sidebar-open');
        setAdminSidebar(!isOpen);
    });
}

if (adminSidebarOverlay) {
    adminSidebarOverlay.addEventListener('click', function () {
        setAdminSidebar(false);
    });
}

const workerMenuToggle = document.getElementById('workerMenuToggle');
const workerSidebar = document.getElementById('workerSidebar');
const workerSidebarOverlay = document.getElementById('workerSidebarOverlay');

function setWorkerSidebar(open) {
    document.body.classList.toggle('worker-sidebar-open', open);
    if (workerMenuToggle) {
        workerMenuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
}

if (workerMenuToggle && workerSidebar) {
    workerMenuToggle.addEventListener('click', function () {
        const isOpen = document.body.classList.contains('worker-sidebar-open');
        setWorkerSidebar(!isOpen);
    });
}

if (workerSidebarOverlay) {
    workerSidebarOverlay.addEventListener('click', function () {
        setWorkerSidebar(false);
    });
}

const customerMenuToggle = document.getElementById('customerMenuToggle');
const customerSidebar = document.getElementById('customerSidebar');
const customerSidebarOverlay = document.getElementById('customerSidebarOverlay');

function setCustomerSidebar(open) {
    document.body.classList.toggle('customer-sidebar-open', open);
    if (customerMenuToggle) {
        customerMenuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
}

if (customerMenuToggle && customerSidebar) {
    customerMenuToggle.addEventListener('click', function () {
        const isOpen = document.body.classList.contains('customer-sidebar-open');
        setCustomerSidebar(!isOpen);
    });
}

if (customerSidebarOverlay) {
    customerSidebarOverlay.addEventListener('click', function () {
        setCustomerSidebar(false);
    });
}

document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
        setAdminSidebar(false);
        setWorkerSidebar(false);
        setCustomerSidebar(false);
    }
});

document.querySelectorAll('[data-toggle-target]').forEach(function (button) {
    button.addEventListener('click', function () {
        const targetId = button.getAttribute('data-toggle-target');
        const target = document.getElementById(targetId);
        if (!target) {
            return;
        }

        const isOpen = target.classList.toggle('is-open');
        button.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        const icon = button.querySelector('.app-nav-toggle__icon');
        if (icon) {
            icon.textContent = isOpen ? '-' : '+';
        }
    });
});
</script>
</body>
</html>
