<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('admin')
            ->path('admin')
            ->brandName('Compete')
            ->brandLogo(fn () => new \Illuminate\Support\HtmlString(view('filament.brand-logo')->render()))
            ->brandLogoHeight('3.5rem')
            ->colors([
                'primary' => Color::Orange,
                'gray'    => Color::Zinc,
            ])
            ->navigationGroups([
                'System',
                'Accounts',
            ])
            ->userMenuItems([
                MenuItem::make()
                    ->label('Two-Factor Auth')
                    ->icon('heroicon-o-shield-check')
                    ->url(fn () => \App\Filament\Admin\Pages\TwoFactorSetup::getUrl()),
            ])
            ->discoverResources(in: app_path('Filament/Admin/Resources'), for: 'App\\Filament\\Admin\\Resources')
            ->discoverPages(in: app_path('Filament/Admin/Pages'), for: 'App\\Filament\\Admin\\Pages')
            ->pages([
                \App\Filament\Admin\Pages\Dashboard::class,
                \App\Filament\Admin\Pages\OrgBillingReport::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Admin/Widgets'), for: 'App\\Filament\\Admin\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                \App\Http\Middleware\AdminPanelAuthenticate::class,
                \App\Http\Middleware\EnsureTwoFactorAuthenticated::class,
            ])
            ->globalSearch(false)
            ->sidebarCollapsibleOnDesktop()
            ->authGuard('web')
            ->renderHook(
                'panels::head.end',
                fn () => new \Illuminate\Support\HtmlString(
                    '<meta name="apple-mobile-web-app-capable" content="yes">' .
                    '<meta name="apple-mobile-web-app-status-bar-style" content="default">' .
                    '<meta name="apple-mobile-web-app-title" content="' . e(config('app.name')) . '">' .
                    '<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">' .
                    '<link rel="stylesheet" href="' . \Illuminate\Support\Facades\Vite::asset('resources/css/filament-app.css') . '">' .
                    '<style>
                    /* =====================================================
                       COMPETE THEME — ADMIN PANEL
                       To retheme: edit ONLY the values in :root and .dark
                       ===================================================== */
                    :root {
                        --app-topbar:         #1e3a6e;
                        --app-accent:         #e07828;
                        --app-sidebar:        #f8fafc;
                        --app-sidebar-border: #e2e8f0;
                        --app-bg:             #eef1f5;
                        --app-card:           #ffffff;
                        --app-card-header:    #f8fafc;
                        --app-card-border:    #e5e7eb;
                        --app-nav-active-bg:  #eff6ff;
                        --app-nav-active-fg:  #1e3a6e;
                        --app-nav-fg:         #52525b;
                    }
                    .dark {
                        --app-topbar:         #18181b;
                        --app-sidebar:        #1b1b1e;
                        --app-sidebar-border: rgba(255,255,255,0.06);
                        --app-bg:             #111113;
                        --app-card:           #1b1b1e;
                        --app-card-header:    #222226;
                        --app-card-border:    rgba(255,255,255,0.08);
                        --app-nav-active-bg:  rgba(224,120,40,0.12);
                        --app-nav-active-fg:  #e07828;
                        --app-nav-fg:         #a8a8b2;
                    }

                    /* Page header layout */
                    .fi-page-header > div { flex-direction: column !important; align-items: flex-start !important; gap: 0.75rem !important; }
                    .fi-page-header > div > div:last-child { margin-left: 0 !important; flex-wrap: wrap; }
                    @media (min-width: 640px) { .sm\:table-cell { display: table-cell; } }
                    @media (min-width: 768px) { .md\:table-cell { display: table-cell; } }
                    @media (min-width: 1024px) { .lg\:table-cell { display: table-cell; } }

                    /* Topbar */
                    .fi-topbar { background-color: var(--app-topbar) !important; position: relative; box-shadow: 0 1px 4px rgba(0,0,0,0.25) !important; color: rgba(255,255,255,0.85) !important; padding-top: env(safe-area-inset-top); }
                    .fi-topbar nav { background-color: var(--app-topbar) !important; }
                    .fi-topbar::after { content: ""; position: absolute; bottom: 0; left: 0; right: 0; height: 3px; background: var(--app-accent); }
                    .fi-topbar * { color: rgba(255,255,255,0.85) !important; }
                    .fi-topbar *:hover { color: #ffffff !important; }
                    .fi-topbar svg, .fi-topbar svg * { color: rgba(255,255,255,0.85) !important; fill: currentColor; }
                    .fi-topbar .fi-breadcrumbs-item-separator { opacity: 0.4; }
                    @media (max-width: 1023px) {
                        .fi-topbar-open-sidebar-btn, .fi-topbar-close-sidebar-btn { order: -1; }
                    }

                    /* All dropdown/filter panels (topbar + page filters + schedule/user screens) */
                    .fi-dropdown-panel { background-color: var(--app-card) !important; border-color: var(--app-card-border) !important; }
                    .fi-dropdown-panel * { color: #374151 !important; }
                    .fi-dropdown-panel svg, .fi-dropdown-panel svg * { color: #374151 !important; fill: currentColor !important; }
                    .dark .fi-dropdown-panel { background-color: var(--app-card) !important; border-color: var(--app-card-border) !important; }
                    .dark .fi-dropdown-panel * { color: #e4e4e7 !important; }
                    .dark .fi-dropdown-panel svg, .dark .fi-dropdown-panel svg * { color: #e4e4e7 !important; fill: currentColor !important; }
                    .fi-dropdown-panel *:hover { background-color: rgba(0,0,0,0.04) !important; color: #111827 !important; }
                    .dark .fi-dropdown-panel *:hover { background-color: rgba(255,255,255,0.06) !important; color: #ffffff !important; }

                    /* Sidebar */
                    .fi-sidebar { background-color: var(--app-sidebar) !important; border-right-color: var(--app-sidebar-border) !important; }
                    .fi-sidebar-header { background-color: var(--app-sidebar) !important; border-bottom-color: var(--app-sidebar-border) !important; }
                    .fi-sidebar-group-label { color: #94a3b8 !important; }
                    .dark .fi-sidebar-group-label { color: #8a8a94 !important; }
                    .fi-sidebar-item-button { color: var(--app-nav-fg) !important; border-right: 3px solid transparent !important; border-radius: 0 !important; }
                    .fi-sidebar-item-button:hover { background-color: rgba(30,58,110,0.06) !important; }
                    .dark .fi-sidebar-item-button:hover { background-color: rgba(255,255,255,0.05) !important; }
                    .fi-sidebar-item-button.fi-active { background-color: var(--app-nav-active-bg) !important; color: var(--app-nav-active-fg) !important; font-weight: 600 !important; border-right-color: var(--app-accent) !important; }

                    /* Main content + cards */
                    .fi-main, body.fi-body { background-color: var(--app-bg) !important; }
                    .fi-section, .fi-wi-stats-overview-stat, .fi-ta-ctn { background-color: var(--app-card) !important; border-color: var(--app-card-border) !important; box-shadow: 0 1px 4px rgba(0,0,0,0.06) !important; }
                    .dark .fi-section, .dark .fi-wi-stats-overview-stat, .dark .fi-ta-ctn { box-shadow: none !important; }
                    .fi-section-header, .fi-ta-header-cell, .fi-ta-header, .fi-ta-ctn thead, .fi-ta-ctn thead tr, .fi-ta-ctn thead th { background-color: var(--app-card-header) !important; border-bottom-color: var(--app-card-border) !important; }
                    .fi-modal-window { background-color: var(--app-card) !important; }

                    /* Nav-confirm modal */
                    #nav-confirm-modal { display:none; position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.5); align-items:center; justify-content:center; }
                    #nav-confirm-modal.is-open { display:flex; }
                    .ncm-box { background:#fff; border-radius:0.75rem; padding:1.5rem; max-width:28rem; width:calc(100% - 2rem); box-shadow:0 20px 60px rgba(0,0,0,0.3); }
                    .ncm-header { display:flex; align-items:center; gap:0.75rem; margin-bottom:1rem; }
                    .ncm-icon { width:2.5rem; height:2.5rem; background:#fef2f2; border-radius:50%; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
                    .ncm-icon svg { width:1.25rem; height:1.25rem; color:#dc2626; }
                    .ncm-title { font-size:1rem; font-weight:600; color:#111827; margin:0; }
                    .ncm-body { font-size:0.875rem; color:#6b7280; margin:0 0 1.5rem; }
                    .ncm-footer { display:flex; gap:0.75rem; justify-content:flex-end; }
                    .ncm-btn-stay { padding:0.5rem 1rem; border:1px solid #d1d5db; border-radius:0.5rem; font-size:0.875rem; font-weight:500; color:#374151; background:#fff; cursor:pointer; }
                    .ncm-btn-leave { padding:0.5rem 1rem; border:none; border-radius:0.5rem; font-size:0.875rem; font-weight:500; color:#fff; background:#dc2626; cursor:pointer; }
                </style>')
            )
            ->renderHook(
                'panels::body.end',
                fn () => new \Illuminate\Support\HtmlString('<script>
                    (function () {
                        function patchSearchInputs() {
                            document.querySelectorAll(".fi-ta-search-field input").forEach(function (el) {
                                el.setAttribute("inputmode", "search");
                                el.setAttribute("enterkeyhint", "search");
                                if (!el._searchPatched) {
                                    el._searchPatched = true;
                                    el.addEventListener("keydown", function (e) {
                                        if (e.key === "Enter") { el.blur(); }
                                    });
                                }
                            });
                        }
                        patchSearchInputs();
                        document.addEventListener("livewire:navigated", patchSearchInputs);
                        new MutationObserver(function (mutations) {
                            mutations.forEach(function (m) {
                                m.addedNodes.forEach(function (n) {
                                    if (n.nodeType === 1) {
                                        if (n.matches && n.matches(".fi-ta-search-field input")) patchSearchInputs();
                                        else if (n.querySelector && n.querySelector(".fi-ta-search-field input")) patchSearchInputs();
                                    }
                                });
                            });
                        }).observe(document.body, { childList: true, subtree: true });
                    })();
                </script>')
            )
            ->renderHook(
                'panels::body.end',
                function () {
                    $timeoutMinutes = config('compete.inactivity_timeout', 30);
                    $logoutUrl      = route('filament.admin.auth.logout');
                    $loginUrl       = route('filament.portal.auth.login', ['reason' => 'session_expired']);

                    return new \Illuminate\Support\HtmlString('<script>
                        document.addEventListener("alpine:initialized", function () {
                            // Sidebar auto-collapse on resize
                            var BREAKPOINT = 1280;
                            function syncSidebar() {
                                if (window.innerWidth < BREAKPOINT) {
                                    Alpine.store("sidebar").close();
                                } else {
                                    Alpine.store("sidebar").open();
                                }
                            }
                            window.addEventListener("resize", syncSidebar);
                            syncSidebar();
                        });

                        // Redirect to login with session-expired notice when Livewire detects page expiry.
                        window.addEventListener("livewire:page-expired", function () {
                            window.location.href = ' . json_encode($loginUrl) . ';
                        });

                        // Inactivity session timeout
                        (function () {
                            var TIMEOUT_MS = ' . ($timeoutMinutes * 60 * 1000) . ';
                            var WARN_MS    = TIMEOUT_MS - 120000; // warn 2 min before
                            var LOGOUT_URL = ' . json_encode($logoutUrl) . ';
                            var LOGIN_URL  = ' . json_encode($loginUrl) . ';
                            if (TIMEOUT_MS <= 0) return;

                            var lastActivity = Date.now();
                            var warned       = false;

                            var events = ["mousemove","mousedown","keydown","touchstart","scroll","click"];
                            events.forEach(function (e) {
                                document.addEventListener(e, function () {
                                    lastActivity = Date.now();
                                    warned       = false;
                                }, { passive: true });
                            });

                            setInterval(function () {
                                var idle = Date.now() - lastActivity;

                                if (idle >= TIMEOUT_MS) {
                                    // POST to the logout endpoint, then redirect to login with a session-expired notice.
                                    var csrf = document.querySelector("meta[name=\'csrf-token\']");
                                    fetch(LOGOUT_URL, {
                                        method: "POST",
                                        headers: { "X-CSRF-TOKEN": csrf ? csrf.getAttribute("content") : "" },
                                        credentials: "same-origin"
                                    }).catch(function () {}).finally(function () {
                                        window.location.href = LOGIN_URL;
                                    });
                                    return;
                                }

                                if (idle >= WARN_MS && ! warned) {
                                    warned = true;
                                    var remaining = Math.ceil((TIMEOUT_MS - idle) / 60000);
                                    if (window.Filament && Filament.notifications) {
                                        window.dispatchEvent(new CustomEvent("filament-notifications.notify", {
                                            detail: { type: "warning", title: "Session expiring soon", body: "You will be logged out in " + remaining + " minute(s) due to inactivity." }
                                        }));
                                    }
                                }
                            }, 15000);
                        })();
                    </script>');
                }
            )
            ->renderHook(
                'panels::body.end',
                fn () => new \Illuminate\Support\HtmlString('
                    <div id="nav-confirm-modal" onclick="if(event.target===this)navConfirmStay()">
                        <div class="ncm-box">
                            <div class="ncm-header">
                                <div class="ncm-icon">
                                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd"/></svg>
                                </div>
                                <h2 class="ncm-title">Unsaved changes</h2>
                            </div>
                            <p class="ncm-body">You have unsaved changes that will be lost if you leave this page.</p>
                            <div class="ncm-footer">
                                <button onclick="navConfirmStay()" class="ncm-btn-stay">Stay on page</button>
                                <button onclick="navConfirmLeave()" class="ncm-btn-leave">Leave page</button>
                            </div>
                        </div>
                    </div>
                    <script>
                    (function () {
                        var formDirty      = false;
                        var onEditPage     = false;
                        var pendingNavHref = null;

                        function checkEditPage() {
                            onEditPage = /\/(edit|create)(\?|\/|$)/.test(window.location.href);
                            if (!onEditPage) formDirty = false;
                        }

                        function showNavConfirm(href) {
                            pendingNavHref = href;
                            var m = document.getElementById("nav-confirm-modal");
                            if (m) m.classList.add("is-open");
                        }

                        window.navConfirmStay = function () {
                            pendingNavHref = null;
                            var m = document.getElementById("nav-confirm-modal");
                            if (m) m.classList.remove("is-open");
                        };

                        window.navConfirmLeave = function () {
                            var href = pendingNavHref;
                            pendingNavHref = null;
                            formDirty = false;
                            var m = document.getElementById("nav-confirm-modal");
                            if (m) m.classList.remove("is-open");
                            if (typeof Livewire !== "undefined" && typeof Livewire.navigate === "function") {
                                Livewire.navigate(href);
                            } else {
                                window.location.href = href;
                            }
                        };

                        document.addEventListener("input",  function () { if (onEditPage) formDirty = true; });
                        document.addEventListener("change", function () { if (onEditPage) formDirty = true; });

                        // Capture phase — fires before Livewire\'s wire:navigate bubble listener.
                        document.addEventListener("click", function (e) {
                            var btn = e.target.closest("button, a");
                            if (!btn) return;
                            var text = btn.textContent.trim();
                            // Save / Cancel actions: clear dirty and allow normally.
                            if (/^(cancel|save|create|update)/i.test(text)) {
                                formDirty = false;
                                return;
                            }
                            // Any other link while dirty: intercept and show custom dialog.
                            if (formDirty && btn.tagName === "A") {
                                var href = btn.getAttribute("href");
                                if (href && href !== "#" && !href.startsWith("javascript:") && !href.startsWith("mailto:")) {
                                    e.preventDefault();
                                    e.stopImmediatePropagation();
                                    showNavConfirm(href);
                                }
                            }
                        }, true);

                        // Full-page unloads (browser close, address bar, refresh).
                        window.addEventListener("beforeunload", function (e) {
                            if (formDirty) { e.preventDefault(); e.returnValue = ""; }
                        });

                        document.addEventListener("livewire:navigated", function () { checkEditPage(); });

                        checkEditPage();
                    })();
                    </script>')
            )
            ->renderHook(
                'panels::body.end',
                fn () => new \Illuminate\Support\HtmlString(view('partials.kompetic-watermark')->render())
            );
    }
}
