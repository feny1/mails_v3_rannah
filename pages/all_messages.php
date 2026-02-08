<?php
// pages/all_messages.php
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Configuration inherited from index.php

$u = current_user();

if (!function_exists('e')) {
  function e($s)
  {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
  }
}

/** Pagination */
$per = min(100, max(10, (int) ($_GET['per'] ?? 25)));
$page = max(1, (int) ($_GET['page'] ?? 1));
$off = ($page - 1) * $per;
$serial_line = trim($_GET['serial'] ?? '');

/** WHERE builder */
// NOTE: by default we show messages visible (hide NULL or 0).
// Change the receiver filter to m.receiver_id = ? if you want to limit to current user.
$where = [
  "(m.hide IS NULL OR m.hide = 0)",
];
$types = "";
$args = [];

// If you want to restrict to current user's received messages, uncomment next two lines:
// $where[] = "m.receiver_id = ?";
// $types .= "i"; $args[] = $u['id'];

if ($serial_line !== '') {
  // escape % _ and backslash so user input is treated literally in LIKE
  $where[] = "m.serial_line LIKE ?";
  $types .= "s";
  $args[] = '%' . $serial_line . '%';
}

$whereSql = implode(" AND ", $where);

/** Total count */
$sqlTotal = "SELECT COUNT(*) AS c FROM messages m WHERE $whereSql";
$stmt = $conn->prepare($sqlTotal);
if ($types === "") {
  // no params
  $stmt->execute();
} else {
  // bind params dynamically
  $stmt->bind_param($types, ...$args);
  $stmt->execute();
}
$total = (int) ($stmt->get_result()->fetch_assoc()['c'] ?? 0);
$stmt->close();

$pages = max(1, (int) ceil($total / $per));
if ($page > $pages) {
  $page = $pages;
  $off = ($page - 1) * $per;
}

/** Paged list */
$sql = "
SELECT
  m.id,
  m.subject,
  m.is_read,
  m.created_at,
  u.pic,
  u.fullname AS sender_name,
  d.name AS sender_department_name,
  EXISTS(SELECT 1 FROM message_attachments ma WHERE ma.message_id = m.id) AS has_files,
  m.serial_line
FROM messages m
LEFT JOIN users u ON u.id = m.sender_id
LEFT JOIN departments d ON d.id = m.department_id
WHERE $whereSql
ORDER BY m.created_at DESC
LIMIT ? OFFSET ?
";
$stmt = $conn->prepare($sql);
$types_list = $types . "ii";
$args_list = array_merge($args, [$per, $off]);
if ($types === "") {
  // only per, off
  $stmt->bind_param("ii", $per, $off);
} else {
  // bind all params
  $stmt->bind_param($types_list, ...$args_list);
}
$stmt->execute();
$list = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/** Helpers for pager links (base URL without page/per) */
function url_wo(array $keys)
{
  $q = $_GET;
  foreach ($keys as $k)
    unset($q[$k]);
  return (empty($q) ? 'index.php?page=all_messages' : ('index.php?page=all_messages&' . http_build_query($q)));
}
$base = url_wo(['page', 'per']);
$sep = (strpos($base, '?') !== false) ? '&' : '?';
$prev = max(1, $page - 1);
$next = min($pages, $page + 1);

/** Language options for Select (uses lang.php helpers) */
$labels = ['ar' => 'العربية', 'en' => 'English', 'ur' => 'اردو', 'bn' => 'বাংলা'];
$langOptions = [];
foreach ($GLOBALS['_LANGS'] as $l) {
  $langOptions[] = ['value' => $l, 'label' => $labels[$l] ?? $l, 'url' => _url_with_lang($l)];
}

/** Payload for React */
$payload = [
  'dir' => html_dir(),
  'lang' => html_lang(),
  'urls' => [
    'dashboard' => 'index.php?page=dashboard',
    'inbox' => 'index.php?page=inbox',
    'all_messages' => 'index.php?page=all_messages',
    'sent' => 'index.php?page=sent',
    'compose' => 'index.php?page=compose',
    'logout' => 'index.php?action=logout',
    'open' => 'index.php?page=view&id=',
  ],
  't' => [
    'inbox' => t('inbox'),
    'home' => t('home'),
    'sent' => t('sent'),
    'compose' => t('compose'),
    'logout' => t('logout'),
    'filters' => t('filters') ?: 'Filters',
    'from' => t('from'),
    'dept' => t('dept'),
    'status' => t('status'),
    'files_q' => t('files_q'),
    'fromDate' => t('fromDate'),
    'toDate' => t('toDate'),
    'apply' => t('apply'),
    'reset' => t('reset'),
    'subject' => t('subject'),
    'date' => t('date'),
    'new' => t('new'),
    'read' => t('read'),
    'yes' => t('yes'),
    'no' => t('no'),
    'perPage' => t('perPage') ?: 'Per page',
    'showing' => t('showing') ?: 'Showing',
    'of' => t('of') ?: 'of',
    'prev' => t('prev'),
    'next' => t('next'),
    'search_mail' => t('search_mail') ?: 'Search mail',
  ],
  'user' => ['fullname' => $u['fullname'], 'pic' => $u['pic']],
  'filters' => [
    'serial' => $_GET['serial'] ?? '',
  ],
  'list' => $list,
  'pagination' => ['total' => $total, 'page' => $page, 'per' => $per, 'pages' => $pages, 'base' => $base, 'sep' => $sep],
  'perOptions' => [10, 25, 50, 100],
  'langOptions' => $langOptions,
];
?>
<!doctype html>
<html lang="<?= e(html_lang()) ?>" dir="<?= e(html_dir()) ?>">

<head>
  <link rel="icon" type="image/png" href="https://mails.alrannah.sa/assets/%D8%B4%D8%B9%D8%A7%D8%B1.png">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <link rel="stylesheet" href="assets/style.php?<?= time() ?>">
  <link rel="stylesheet" href="https://unpkg.com/antd@5/dist/reset.css">
  <script src="https://unpkg.com/react@18/umd/react.production.min.js"></script>
  <script src="https://unpkg.com/react-dom@18/umd/react-dom.production.min.js"></script>
  <script src="https://unpkg.com/dayjs/dayjs.min.js"></script>
  <script src="https://unpkg.com/antd@5.19.1/dist/antd.min.js"></script>
  <title><?= e(t('inbox')) ?></title>
  <style>
    body {
      background: var(--bg);
    }

    .shell {
      max-width: 1200px;
      margin: 12px auto;
      padding: 0 12px;
    }

    .header {
      position: sticky;
      top: 0;
      z-index: 10;
      display: flex;
      gap: 10px;
      align-items: center;
      padding: 10px 12px;
      background: var(--panel);
      border: 1px solid #1b1f27;
      border-radius: 12px;
      margin-bottom: 10px;
    }

    @supports(padding:max(0px)) {
      .header {
        padding-inline-start: max(10px, env(safe-area-inset-left));
        padding-inline-end: max(10px, env(safe-area-inset-right));
      }
    }

    .brand {
      color: var(--ink);
      font-weight: 600;
      white-space: nowrap;
    }

    .flex {
      flex: 1;
    }

    .card {
      background: var(--panel);
      border: 1px solid #1b1f27;
      border-radius: 12px;
      padding: 12px;
    }

    .hide-xs {
      display: inline-flex;
    }

    .only-xs {
      display: none;
    }

    .ellipsis-1 {
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    @media (max-width: 576px) {
      .shell {
        padding: 0 8px;
      }

      .header {
        border-radius: 10px;
      }

      .hide-xs {
        display: none !important;
      }

      .only-xs {
        display: inline-flex !important;
      }

      .card {
        padding: 10px;
      }
    }
  </style>
</head>

<body>
  <div id="root"></div>

  <script>
    window.__APP__ = <?= json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
  </script>

  <script>
    (function () {
      const { createElement: h, useState } = React;
      const { createRoot } = ReactDOM;
      const {
        ConfigProvider, theme, Grid, Row, Col, Button, Input, Avatar, Select, DatePicker,
        Space, Typography, Table, Tag, Pagination, Divider, Drawer
      } = antd;

      const app = window.__APP__;
      const isRTL = app.dir === 'rtl';
      const { useBreakpoint } = Grid;

      const LangSelect = () => h(Select, {
        style: { width: 140 },
        value: app.lang,
        options: (app.langOptions || []).map(o => ({ value: o.value, label: o.label })),
        onChange: (val) => { const opt = (app.langOptions || []).find(o => o.value === val); if (opt) location.href = opt.url; }
      });

      function buildQuery(q) {
        const params = new URLSearchParams();
        Object.entries(q).forEach(([k, v]) => { if (v !== null && v !== undefined && v !== '') params.set(k, v); });
        const s = params.toString();
        return 'index.php?page=all_messages' + (s ? ('&' + s) : '');
      }

      const HeaderBar = ({ onOpenFilters }) => h('div', { className: 'header' }, [
        h('div', { className: 'brand' }, app.t.sent),
        h('div', { className: 'flex' }),
        h(Button, { className: 'only-xs', onClick: onOpenFilters, type: 'default' }, app.t.filters),
        h(LangSelect),
        h(Button, { href: app.urls.dashboard, className: 'hide-xs' }, app.t.home),
        h(Button, { href: app.urls.sent, className: 'hide-xs' }, app.t.sent),
        h(Button, { type: 'primary', href: app.urls.compose, className: 'hide-xs' }, app.t.compose),
        h(Button, { danger: true, href: app.urls.logout, className: 'hide-xs' }, app.t.logout),
        h(Button, { type: 'text', onClick: () => location.href = 'index.php?page=profile' },
          h(Space, { size: 8 }, [
            h(Avatar, { src: app.user.pic, size: 28 }),
            h('span', { className: 'hide-xs', style: { color: 'var(--muted)', fontSize: 12 } }, app.user.fullname)
          ])
        )
      ]);

      const FiltersForm = ({ f, setF, onApply, onReset }) =>
        h('div', null, [
          h(Typography.Text, { type: 'secondary' }, app.t.filters),
          h(Divider, { style: { margin: '8px 0' } }),
          h(Row, { gutter: [8, 8] }, [
            h(Col, { xs: 24, md: 6 }, h(Input, {
              allowClear: true, placeholder: "XXX-0001/2025", style: { width: '100%' },
              value: f.serial || undefined,
              onChange: (e) => setF({ ...f, serial: e.target.value || '' })
            })),
            h(Col, { xs: 24, md: 6 }, h(Space, null, [
              h(Button, { type: 'primary', onClick: onApply }, app.t.apply),
              h(Button, { onClick: onReset }, app.t.reset),
            ]))
          ])
        ]);

      const FiltersBar = ({ screens, open, setOpen }) => {
        const [f, setF] = useState({ serial: app.filters.serial ?? '' });

        const apply = () => {
          const q = { page: 1, per: app.pagination.per, ...f };
          location.href = buildQuery(q);
        };
        const reset = () => { location.href = 'index.php?page=all_messages'; };

        return screens.md ? (
          h('div', { className: 'card', style: { marginBottom: 12 } },
            h(FiltersForm, { f, setF, onApply: apply, onReset: reset })
          )
        ) : (
          h(React.Fragment, null,
            h(Drawer, {
              open, onClose: () => setOpen(false),
              placement: isRTL ? 'right' : 'left',
              width: 320, bodyStyle: { padding: 12 }, title: app.t.filters
            }, h(FiltersForm, { f, setF, onApply: apply, onReset: reset })),
            null
          )
        );
      };

      const MailTable = ({ screens }) => {
        const columns = [
          {
            title: '', dataIndex: 'pic', width: 56,
            render: (src, row) => h(Avatar, { src, size: 36 }, (row.sender_name || 'U').charAt(0).toUpperCase()),
            responsive: ['xs', 'sm', 'md', 'lg']
          },
          {
            title: app.t.status, dataIndex: 'is_read', align: 'center', width: 90,
            render: (v) => v ? h(Tag, null, app.t.read) : h(Tag, { color: 'gold' }, app.t.new),
            responsive: ['sm', 'md', 'lg']
          },
          { title: app.t.from, dataIndex: 'sender_name', align: 'center', onCell: () => ({ className: 'ellipsis-1' }), responsive: ['xs', 'sm', 'md', 'lg'] },
          { title: app.t.dept, dataIndex: 'sender_department_name', align: 'center', responsive: ['md', 'lg'] },
          { title: app.t.subject, dataIndex: 'subject', render: (text, row) => h('a', { href: app.urls.open + encodeURIComponent(row.id), className: 'ellipsis-1' }, text || '(No subject)'), responsive: ['xs', 'sm', 'md', 'lg'] },
          { title: app.t.date, dataIndex: 'created_at', align: 'center', width: 160, responsive: ['sm', 'md', 'lg'] },
          { title: app.t.files_q, dataIndex: 'has_files', align: 'center', width: 70, render: (v) => v ? '📎' : '—', responsive: ['md', 'lg'] },
          { title: 'Serial', dataIndex: 'serial_line', align: 'center', width: 160 }
        ];

        return h('div', { className: 'card' }, [
          h(Table, { rowKey: 'id', columns, dataSource: app.list || [], pagination: false, size: screens.md ? 'middle' : 'small' }),
          h('div', { style: { display: 'flex', alignItems: 'center', marginTop: 12 } }, [
            h(Pagination, {
              current: app.pagination.page, total: app.pagination.total, pageSize: app.pagination.per,
              showSizeChanger: false, simple: !screens.md,
              onChange: (p) => { const q = Object.fromEntries(new URLSearchParams(location.search).entries()); q.page = p; q.per = app.pagination.per; location.href = buildQuery(q); }
            }),
            h('span', { style: { marginInlineStart: 'auto', color: 'var(--muted)' } },
              app.t.showing + ' ' + String((app.list || []).length) + ' ' + app.t.of + ' ' + new Intl.NumberFormat().format(app.pagination.total)
            )
          ])
        ]);
      };

      const App = () => {
        const screens = Grid.useBreakpoint();
        const [filtersOpen, setFiltersOpen] = useState(false);
        return h(ConfigProvider, { direction: isRTL ? 'rtl' : 'ltr', theme: { algorithm: theme.darkAlgorithm } },
          h('div', { className: 'shell' }, [h(HeaderBar, { onOpenFilters: () => setFiltersOpen(true) }), h(FiltersBar, { screens, open: filtersOpen, setOpen: setFiltersOpen }), h(MailTable, { screens })])
        );
      };

      createRoot(document.getElementById('root')).render(h(App));
    })();
  </script>
</body>

</html>