/* Maggadit Attendance — admin shell (sidebar + topbar) shared by all design pages */
(function () {
  const NAV = [
    { label: "الرئيسية", items: [
      { id: "dashboard", href: "dashboard.html", icon: "i-home", text: "لوحة التحكم" },
    ]},
    { label: "الموظفون", items: [
      { id: "employees", href: "employees.html", icon: "i-users", text: "الموظفون", badge: "248" },
      { id: "departments", href: "departments.html", icon: "i-layers", text: "الأقسام والمسميات" },
      { id: "transfers", href: "transfers.html", icon: "i-route", text: "التنقلات بين المواقع" },
    ]},
    { label: "الحضور والانصراف", items: [
      { id: "attendance", href: "attendance.html", icon: "i-clock", text: "سجلات الحضور" },
      { id: "attendance-review", href: "attendance-review.html", icon: "i-shield-check", text: "مراجعة المحاولات", badge: "6", badgeClass: "amber" },
    ]},
    { label: "الإجازات", items: [
      { id: "leave-requests", href: "leave-requests.html", icon: "i-calendar-check", text: "طلبات الإجازات", badge: "12" },
      { id: "leave-balances", href: "leave-balances.html", icon: "i-wallet", text: "أرصدة الإجازات" },
      { id: "leave-types", href: "leave-types.html", icon: "i-list", text: "أنواع الإجازات" },
      { id: "holidays", href: "holidays.html", icon: "i-calendar", text: "العطلات الرسمية" },
    ]},
    { label: "العمليات", items: [
      { id: "locations", href: "locations.html", icon: "i-map-pin", text: "مواقع العمل" },
      { id: "reports", href: "reports.html", icon: "i-chart", text: "مركز التقارير" },
      { id: "notifications", href: "notifications.html", icon: "i-bell", text: "الإشعارات" },
    ]},
    { label: "النظام", items: [
      { id: "roles", href: "roles.html", icon: "i-shield", text: "الأدوار والصلاحيات" },
      { id: "settings", href: "settings.html", icon: "i-settings", text: "إعدادات النظام" },
      { id: "audit", href: "audit.html", icon: "i-history", text: "سجل التدقيق" },
      { id: "design", href: "../index.html", icon: "i-sparkles", text: "دليل التصميم" },
    ]},
  ];

  const PAGES = {
    dashboard: { crumb: "لوحة التحكم", title: "نظرة عامة" },
    employees: { crumb: "الموظفون", title: "الموظفون" },
    departments: { crumb: "الأقسام والمسميات" },
    transfers: { crumb: "التنقلات بين المواقع" },
    attendance: { crumb: "سجلات الحضور" },
    "attendance-review": { crumb: "مراجعة المحاولات" },
    "leave-requests": { crumb: "طلبات الإجازات" },
    "leave-balances": { crumb: "أرصدة الإجازات" },
    "leave-types": { crumb: "أنواع الإجازات" },
    holidays: { crumb: "العطلات الرسمية" },
    locations: { crumb: "مواقع العمل" },
    reports: { crumb: "مركز التقارير" },
    notifications: { crumb: "الإشعارات" },
    roles: { crumb: "الأدوار والصلاحيات" },
    settings: { crumb: "إعدادات النظام" },
    audit: { crumb: "سجل التدقيق" },
  };

  const page = document.body.dataset.page || "";
  const meta = PAGES[page] || { crumb: "" };

  const navHtml = NAV.map(function (group) {
    return '<div class="nav-label">' + group.label + "</div>" +
      group.items.map(function (it) {
        const active = it.id === page ? " active" : "";
        const badge = it.badge ? '<span class="nav-badge ' + (it.badgeClass || "") + '">' + it.badge + "</span>" : "";
        return '<a class="nav-item' + active + '" href="' + it.href + '">' +
          '<svg class="i"><use href="../assets/icons.svg#' + it.icon + '"></use></svg>' +
          "<span>" + it.text + "</span>" + badge + "</a>";
      }).join("");
  }).join("");

  const sidebar = document.getElementById("sidebar");
  if (sidebar) {
    sidebar.innerHTML =
      '<a class="brand" href="dashboard.html">' +
        '<img class="brand-logo" src="../assets/logo-mark-white.svg" alt="Maggadit">' +
        '<div><div class="brand-name">Maggadit Attendance</div>' +
        '<div class="brand-sub">ماغاديت للصناعات الغذائية</div></div>' +
      "</a>" +
      '<nav class="nav">' + navHtml + "</nav>" +
      '<div class="sidebar-foot">' +
        '<div class="user-chip">' +
          '<div class="avatar" style="background:rgba(255,255,255,.14);color:#fff;border-color:transparent">س</div>' +
          '<div><div class="u-name">سارة المهدي</div><div class="u-role">مدير الموارد البشرية</div></div>' +
          '<svg class="i i-sm"><use href="../assets/icons.svg#i-chevron-down"></use></svg>' +
        "</div>" +
      "</div>";
  }

  const topbar = document.getElementById("topbar");
  if (topbar) {
    topbar.innerHTML =
      '<div class="crumbs"><span>Maggadit Attendance</span>' +
        '<svg class="i i-sm"><use href="../assets/icons.svg#i-chevron-left"></use></svg>' +
        "<b>" + (meta.crumb || "") + "</b></div>" +
      '<div class="topbar-search"><svg class="i"><use href="../assets/icons.svg#i-search"></use></svg>' +
        "<span>ابحث عن موظف، رقم وظيفي، موقع…</span><kbd>⌘K</kbd></div>" +
      '<button class="lang-switch" title="اللغة"><svg class="i i-sm"><use href="../assets/icons.svg#i-globe"></use></svg>' +
        '<span class="on">AR</span><span style="color:var(--ink-300)">/</span><span>EN</span></button>' +
      '<button class="icon-btn" title="الإشعارات"><svg class="i"><use href="../assets/icons.svg#i-bell"></use></svg><span class="dot"></span></button>' +
      '<button class="icon-btn" title="المساعدة"><svg class="i"><use href="../assets/icons.svg#i-info"></use></svg></button>' +
      '<div class="avatar" style="width:40px;height:40px">س</div>';
  }
})();

