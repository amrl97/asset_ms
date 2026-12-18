<?php

declare(strict_types=1);

function navbar_css(): string
{
    return <<<'CSS'
.nav-shell {
    position: sticky;
    top: 0;
    z-index: 50;
    padding: 12px 0;
    background: linear-gradient(135deg, var(--accent-dark) 0%, var(--accent) 100%);
    box-shadow: 0 10px 28px rgba(16, 42, 67, 0.16);
}

.nav-wrap {
    width: 95%;
    min-height: 88px;
    max-width: 100%;
    margin: 0 auto;
    padding: 14px 20px;
    display: grid;
    grid-template-columns: auto 1fr auto;
    align-items: center;
    gap: 16px;
    border-radius: 60px;
    background: rgba(255, 255, 255, 0.92);
    border: 0;
    border-bottom: 1px solid var(--border);
    box-shadow: none;
}

.brand-link {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    font-family: "Oswald", "Segoe UI", sans-serif;
    font-weight: 700;
    font-size: 0.96rem;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: var(--accent-dark);
    padding: 8px 12px;
    border-radius: 999px;
    background: var(--surface-sunken);
    border: 1px solid var(--border);
    white-space: nowrap;
}

.brand-link .brand-mark {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
    color: #fff;
    font-size: 0.85rem;
}

.nav-links {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    flex-wrap: wrap;
}

.nav-item {
    position: relative;
    display: inline-flex;
}

.nav-item.open .nav-submenu {
    display: flex;
}

.nav-link {
    text-decoration: none;
    border-radius: 999px;
    padding: 8px 12px;
    color: var(--muted);
    font-size: 0.84rem;
    font-weight: 700;
    letter-spacing: 0.02em;
    line-height: 1.2;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 36px;
    box-sizing: border-box;
    transition: none;
}

.nav-item.open .nav-link {
    background: var(--accent-tint);
    color: var(--accent-dark);
    transform: translateY(-1px);
}

.nav-submenu {
    display: none;
    position: absolute;
    top: calc(100% + 8px);
    left: 0;
    min-width: 180px;
    padding: 8px;
    flex-direction: column;
    gap: 6px;
    border-radius: 14px;
    background: #fff;
    border: 1px solid var(--border);
    box-shadow: 0 10px 24px rgba(16, 42, 67, 0.08);
    z-index: 10;
}

.nav-submenu-link {
    text-decoration: none;
    border-radius: 10px;
    padding: 7px 10px;
    color: var(--muted);
    font-size: 0.8rem;
    font-weight: 600;
}

.nav-submenu-link:hover,
.nav-submenu-link.active {
    background: var(--accent-tint);
    color: var(--accent-dark);
}

.nav-link:hover {
    background: var(--accent-tint);
    color: var(--accent-dark);
    transform: translateY(-1px);
}

.nav-link.active {
    background: var(--accent);
    color: #fff;
    box-shadow: none;
    border: 1px solid transparent;
    padding: 8px 12px;
}

.nav-link.secondary {
    background: var(--danger-bg);
    color: var(--danger);
    border: 1px solid transparent;
}

.nav-link.secondary:hover {
    background: var(--danger-bg);
    color: var(--danger);
}

.nav-actions {
    display: flex;
    align-items: center;
    gap: 8px;
}

.nav-user {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: var(--accent-dark);
    font-size: 0.82rem;
    font-weight: 700;
    padding: 8px 12px;
    border-radius: 999px;
    background: var(--surface-sunken);
    border: 1px solid var(--border);
    white-space: nowrap;
    text-decoration: none;
}

.nav-user .nav-role {
    color: var(--accent);
    font-family: "IBM Plex Mono", ui-monospace, monospace;
    font-size: 0.7rem;
    letter-spacing: 0.06em;
    text-transform: uppercase;
}

@media (max-width: 980px) {
    .nav-wrap {
        grid-template-columns: 1fr;
        justify-items: start;
    }

    .nav-links {
        justify-content: flex-start;
    }
}

@media (max-width: 640px) {
    .nav-shell {
        padding: 8px 0;
    }

    .nav-wrap {
        padding: 12px;
        gap: 10px;
        border-radius: 18px;
    }

    .brand-link {
        font-size: 0.88rem;
        padding: 6px 10px;
    }

    .nav-link {
        padding: 6px 10px;
        font-size: 0.78rem;
    }

    .nav-actions {
        width: 100%;
        flex-wrap: wrap;
    }

    .nav-user {
        width: 100%;
        justify-content: space-between;
    }
}
CSS;
}

function render_navbar(string $active, bool $isAuthenticated = false, bool $isAdmin = false, string $fullname = '', string $role = 'Staff'): void
{
    $safeFullname = htmlspecialchars($fullname, ENT_QUOTES, 'UTF-8');
    $normalizedRole = strtolower(trim($role));
    $isManager = in_array($normalizedRole, ['manager', 'head of department', 'hod'], true);
    $isManagement = $normalizedRole === 'management';
    $isAdminOrManagement = $isAdmin || $isManagement;
    $siteTitle = defined('SITE_NAME') ? SITE_NAME : 'Asset Management System';
    $safeSiteTitle = htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8');
    $assetsHref = $isAdmin ? 'index.php' : 'assets.php';
    $assetsActive = in_array($active, ['assets', 'assignments', 'maintenances'], true);
    $dashboardActive = $active === 'dashboard';
    $safeRole = htmlspecialchars($role, ENT_QUOTES, 'UTF-8');

    echo '<style>' . navbar_css() . '</style>';
    echo '<nav class="nav-shell" role="navigation">';
    echo '<script>
        document.addEventListener("click", function (event) {
            var openItems = document.querySelectorAll(".nav-item.open");
            openItems.forEach(function (item) {
                if (!item.contains(event.target)) {
                    item.classList.remove("open");
                }
            });
        });
    </script>';
    echo '<div class="nav-wrap">';
    echo '<a class="brand-link" href="' . ($isAuthenticated ? $assetsHref : 'login.php') . '"><span class="brand-mark">◉</span><span>' . $safeSiteTitle . '</span></a>';
    echo '<div class="nav-links">';

    if ($isAuthenticated) {
        if ($isAdminOrManagement) {
            echo '<a class="nav-link ' . ($dashboardActive ? 'active' : '') . '" href="dashboard.php">Dashboard</a>';
        }

        if ($isAdmin) {
            // Admin gets a dropdown for Assets with Assignments and Maintenance
            echo '<div class="nav-item ' . ($assetsActive ? 'open' : '') . '">';
            echo '<a class="nav-link ' . ($assetsActive ? 'active' : '') . '" href="javascript:void(0)" onclick="event.preventDefault(); this.parentElement.classList.toggle(\'open\')">Assets</a>';
            echo '<div class="nav-submenu">';
            echo '<a class="nav-submenu-link ' . ($active === 'assets' ? 'active' : '') . '" href="index.php">Manage Assets</a>';
            echo '<a class="nav-submenu-link ' . ($active === 'assignments' ? 'active' : '') . '" href="assignments.php">Assignments</a>';
            echo '<a class="nav-submenu-link ' . ($active === 'maintenances' ? 'active' : '') . '" href="maintenances.php">Maintenance</a>';
            echo '</div>';
            echo '</div>';
        } else {
            // Non-admin users get a simple Assets link
            echo '<a class="nav-link ' . ($assetsActive ? 'active' : '') . '" href="assets.php">Assets</a>';
        }

        if ($isAdmin) {
            echo '<a class="nav-link ' . ($active === 'users' ? 'active' : '') . '" href="users.php">Users</a>';
            echo '<a class="nav-link ' . ($active === 'departments' ? 'active' : '') . '" href="departments.php">Departments</a>';
            echo '<a class="nav-link ' . ($active === 'categories' ? 'active' : '') . '" href="categories.php">Categories</a>';
            echo '<a class="nav-link ' . ($active === 'asset_types' ? 'active' : '') . '" href="asset_types.php">Types</a>';
            echo '<a class="nav-link ' . ($active === 'locations' ? 'active' : '') . '" href="locations.php">Locations</a>';
            echo '<a class="nav-link ' . ($active === 'suppliers' ? 'active' : '') . '" href="suppliers.php">Suppliers</a>';
            echo '<a class="nav-link ' . ($active === 'settings' ? 'active' : '') . '" href="settings.php">Settings</a>';
        } elseif ($isManager || $isManagement) {
            echo '<a class="nav-link ' . ($active === 'users' ? 'active' : '') . '" href="users.php">Users</a>';
        }

        echo '<a class="nav-link ' . ($active === 'profile' ? 'active' : '') . '" href="profile.php">Profile</a>';
    } else {
        echo '<a class="nav-link ' . ($active === 'login' ? 'active' : '') . '" href="login.php">Login</a>';
    }

    echo '</div>';
    echo '<div class="nav-actions">';

    if ($isAuthenticated) {
        echo '<a class="nav-user" href="profile.php">' . $safeFullname . '<span class="nav-role">' . $safeRole . '</span></a>';
        echo '<a class="nav-link secondary" href="logout.php">Logout</a>';
    }

    echo '</div>';
    echo '</div>';
    echo '</nav>';
}