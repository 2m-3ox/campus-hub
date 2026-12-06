<?php
require_once __DIR__ . '/includes/session.php';
require_once 'includes/db.php';
require_once 'includes/auth_check.php';
require_once 'includes/csrf.php';

$user_role = strtolower(trim(
    $_SESSION['user_role']
    ?? $_SESSION['role']
    ?? ''
));

if ($user_role !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

/* Resolve report */
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['resolve_report'])
) {
    csrf_verify();
    $report_id = (int) ($_POST['report_id'] ?? 0);

    if ($report_id > 0) {
        $resolve_stmt = mysqli_prepare(
            $conn,
            "UPDATE reports
             SET status = 'resolved'
             WHERE id = ?"
        );

        if ($resolve_stmt) {
            mysqli_stmt_bind_param(
                $resolve_stmt,
                'i',
                $report_id
            );

            mysqli_stmt_execute($resolve_stmt);
            if (mysqli_stmt_affected_rows($resolve_stmt) > 0) {
                log_activity($conn, (int) $_SESSION['user_id'], 'report_resolved', 'Report #' . $report_id);
            }
            mysqli_stmt_close($resolve_stmt);
        }
    }

    header('Location: admin_reports.php');
    exit;
}

/* Report statistics */
$total_reports = 0;
$open_reports = 0;
$resolved_reports = 0;

$total_result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM reports"
);

if ($total_result) {
    $total_reports = (int) (
        mysqli_fetch_assoc($total_result)['total'] ?? 0
    );
}

$open_result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM reports
     WHERE status IN ('open', 'pending')"
);

if ($open_result) {
    $open_reports = (int) (
        mysqli_fetch_assoc($open_result)['total'] ?? 0
    );
}

$resolved_result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM reports
     WHERE status = 'resolved'"
);

if ($resolved_result) {
    $resolved_reports = (int) (
        mysqli_fetch_assoc($resolved_result)['total'] ?? 0
    );
}

/* Status filter */
$allowed_filters = [
    'all',
    'open',
    'pending',
    'resolved'
];

$status_filter = strtolower(
    trim($_GET['status'] ?? 'all')
);

if (!in_array($status_filter, $allowed_filters, true)) {
    $status_filter = 'all';
}

/* Load reports */
if ($status_filter === 'all') {
    $reports = mysqli_query(
        $conn,
        "SELECT
            r.*,
            u.name AS uname
         FROM reports r
         LEFT JOIN users u
            ON r.user_id = u.id
         ORDER BY r.created_at DESC"
    );
} else {
    $report_stmt = mysqli_prepare(
        $conn,
        "SELECT
            r.*,
            u.name AS uname
         FROM reports r
         LEFT JOIN users u
            ON r.user_id = u.id
         WHERE r.status = ?
         ORDER BY r.created_at DESC"
    );

    mysqli_stmt_bind_param(
        $report_stmt,
        's',
        $status_filter
    );

    mysqli_stmt_execute($report_stmt);

    $reports = mysqli_stmt_get_result($report_stmt);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Issue Reports - Admin | Campus Hub</title>

    <script>
        if (localStorage.getItem('darkMode') === '1') {
            document.documentElement.classList.add('dark-mode');
        }
    </script>

    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="assets/style.css?v=9">

    <style>
        .reports-page {
            --report-card-bg: #ffffff;
            --report-border: #e7e5f4;
            --report-heading: #2d2460;
            --report-text: #6f6a91;
            --report-muted: #9490b8;
            --report-table-hover: #faf9ff;
            --report-accent: #6257d5;
            --report-accent-light: #eeecff;
            --report-success: #13875f;
            --report-success-bg: #e1f5ee;
            --report-warning: #ad7100;
            --report-warning-bg: #fff4d7;
        }

        html.dark-mode .reports-page,
        body.dark-mode .reports-page {
            --report-card-bg: #201c49;
            --report-border: rgba(139, 130, 246, 0.22);
            --report-heading: #f1efff;
            --report-text: #c4bfdf;
            --report-muted: #aaa5cf;
            --report-table-hover: rgba(139, 130, 246, 0.08);
            --report-accent: #9c91ff;
            --report-accent-light: rgba(139, 130, 246, 0.16);
            --report-success: #70e0b5;
            --report-success-bg: rgba(22, 163, 113, 0.16);
            --report-warning: #ffd27a;
            --report-warning-bg: rgba(245, 158, 11, 0.15);
        }

        .reports-page {
            padding-bottom: 40px;
        }

        .reports-heading {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 24px;
        }

        .reports-heading h2 {
            margin: 0;
            color: var(--report-heading);
            font-size: 26px;
            font-weight: 700;
        }

        .reports-heading p {
            margin: 6px 0 0;
            color: var(--report-muted);
            font-size: 13px;
        }

        .reports-heading-icon {
            width: 48px;
            height: 48px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            background: var(--report-accent-light);
            color: var(--report-accent);
            font-size: 23px;
        }

        .report-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 22px;
        }

        .report-stat-card {
            position: relative;
            display: flex;
            align-items: center;
            gap: 16px;
            overflow: hidden;
            padding: 20px;
            border: 1px solid var(--report-border);
            border-radius: 16px;
            background: var(--report-card-bg);
            box-shadow: 0 6px 20px rgba(55, 44, 112, 0.05);
        }

        .report-stat-card::after {
            content: "";
            position: absolute;
            right: -24px;
            bottom: -38px;
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: var(--report-accent-light);
        }

        .report-stat-icon {
            width: 48px;
            height: 48px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            background: var(--report-accent-light);
            color: var(--report-accent);
            font-size: 21px;
        }

        .report-stat-card.open-card .report-stat-icon {
            background: var(--report-warning-bg);
            color: var(--report-warning);
        }

        .report-stat-card.resolved-card .report-stat-icon {
            background: var(--report-success-bg);
            color: var(--report-success);
        }

        .report-stat-content {
            position: relative;
            z-index: 1;
        }

        .report-stat-value {
            color: var(--report-heading);
            font-size: 26px;
            line-height: 1;
            font-weight: 700;
        }

        .report-stat-label {
            margin-top: 7px;
            color: var(--report-muted);
            font-size: 12px;
            font-weight: 500;
        }

        .reports-card {
            overflow: hidden;
            padding: 0;
            border: 1px solid var(--report-border);
            border-radius: 16px;
            background: var(--report-card-bg);
            box-shadow: 0 8px 25px rgba(55, 44, 112, 0.05);
        }

        .reports-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            padding: 20px 22px;
            border-bottom: 1px solid var(--report-border);
        }

        .reports-toolbar-title h3 {
            margin: 0;
            color: var(--report-heading);
            font-size: 16px;
            font-weight: 600;
        }

        .reports-toolbar-title p {
            margin: 4px 0 0;
            color: var(--report-muted);
            font-size: 11px;
        }

        .report-filter-form {
            display: flex;
            align-items: center;
            gap: 9px;
        }

        .report-filter-form label {
            color: var(--report-text);
            font-size: 12px;
            font-weight: 500;
        }

        .report-filter-form select {
            min-width: 135px;
            padding: 9px 32px 9px 12px;
            border: 1px solid var(--report-border);
            border-radius: 9px;
            outline: none;
            background: var(--report-card-bg);
            color: var(--report-heading);
            font-family: inherit;
            font-size: 12px;
            cursor: pointer;
        }

        .report-filter-form select:focus {
            border-color: var(--report-accent);
            box-shadow: 0 0 0 3px var(--report-accent-light);
        }

        .report-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .report-table {
            width: 100%;
            min-width: 1050px;
            border-collapse: collapse;
        }

        .report-table th {
            padding: 14px 16px;
            border-bottom: 1px solid var(--report-border);
            background: var(--report-accent-light);
            color: var(--report-text);
            text-align: left;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.3px;
            text-transform: uppercase;
        }

        .report-table td {
            padding: 15px 16px;
            border-bottom: 1px solid var(--report-border);
            color: var(--report-text);
            font-size: 12px;
            vertical-align: middle;
        }

        .report-table tbody tr {
            transition: background 0.2s ease;
        }

        .report-table tbody tr:hover {
            background: var(--report-table-hover);
        }

        .report-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .report-number {
            color: var(--report-accent);
            font-weight: 600;
        }

        .student-cell {
            display: flex;
            align-items: center;
            gap: 9px;
            min-width: 150px;
        }

        .student-avatar {
            width: 32px;
            height: 32px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: var(--report-accent-light);
            color: var(--report-accent);
            font-size: 12px;
            font-weight: 700;
        }

        .student-name {
            color: var(--report-heading);
            font-weight: 500;
        }

        .report-title-text {
            max-width: 170px;
            color: var(--report-heading);
            font-weight: 600;
        }

        .report-description {
            max-width: 250px;
            line-height: 1.55;
            word-break: break-word;
        }

        .report-photo-link {
            display: inline-block;
            border-radius: 9px;
            transition: transform 0.2s ease;
        }

        .report-photo-link:hover {
            transform: scale(1.05);
        }

        .report-photo {
            width: 62px;
            height: 48px;
            display: block;
            object-fit: cover;
            border: 1px solid var(--report-border);
            border-radius: 9px;
        }

        .no-photo {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: var(--report-muted);
            font-size: 11px;
        }

        .report-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            text-transform: capitalize;
            white-space: nowrap;
        }

        .report-status::before {
            content: "";
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
        }

        .report-status.open,
        .report-status.pending {
            background: var(--report-warning-bg);
            color: var(--report-warning);
        }

        .report-status.resolved {
            background: var(--report-success-bg);
            color: var(--report-success);
        }

        .report-date {
            color: var(--report-muted);
            white-space: nowrap;
        }

        .resolve-form {
            margin: 0;
        }

        .resolve-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 13px;
            border: 0;
            border-radius: 8px;
            background: #15966b;
            color: #ffffff;
            font-family: inherit;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition:
                transform 0.2s ease,
                background 0.2s ease,
                box-shadow 0.2s ease;
        }

        .resolve-button:hover {
            transform: translateY(-1px);
            background: #107a57;
            box-shadow: 0 5px 14px rgba(21, 150, 107, 0.22);
        }

        .resolved-text {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--report-success);
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .empty-reports {
            padding: 55px 20px !important;
            text-align: center;
        }

        .empty-reports-icon {
            width: 58px;
            height: 58px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            border-radius: 18px;
            background: var(--report-accent-light);
            color: var(--report-accent);
            font-size: 26px;
        }

        .empty-reports h4 {
            margin: 0;
            color: var(--report-heading);
            font-size: 15px;
        }

        .empty-reports p {
            margin: 6px 0 0;
            color: var(--report-muted);
            font-size: 12px;
        }

        @media (max-width: 1000px) {
            .report-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .report-stat-card:last-child {
                grid-column: span 2;
            }
        }

        @media (max-width: 700px) {
            .reports-heading {
                align-items: center;
            }

            .reports-heading h2 {
                font-size: 22px;
            }

            .report-stats {
                grid-template-columns: 1fr;
            }

            .report-stat-card:last-child {
                grid-column: auto;
            }

            .reports-toolbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .report-filter-form {
                width: 100%;
                justify-content: space-between;
            }

            .report-filter-form select {
                flex: 1;
            }
        }
    </style>
</head>

<body>
<script>
    if (localStorage.getItem('darkMode') === '1') {
        document.body.classList.add('dark-mode');
    }
</script>

<?php include 'includes/sidebar.php'; ?>

<div class="main-content reports-page">

    <div class="reports-heading">
        <div>
            <h2>Issue Reports</h2>
            <p>Review, track and resolve issues submitted by students.</p>
        </div>

        <div class="reports-heading-icon">
            &#128736;
        </div>
    </div>

    <div class="report-stats">

        <div class="report-stat-card">
            <div class="report-stat-icon">
                &#128203;
            </div>

            <div class="report-stat-content">
                <div class="report-stat-value">
                    <?= $total_reports ?>
                </div>

                <div class="report-stat-label">
                    Total Reports
                </div>
            </div>
        </div>

        <div class="report-stat-card open-card">
            <div class="report-stat-icon">
                &#9203;
            </div>

            <div class="report-stat-content">
                <div class="report-stat-value">
                    <?= $open_reports ?>
                </div>

                <div class="report-stat-label">
                    Open Reports
                </div>
            </div>
        </div>

        <div class="report-stat-card resolved-card">
            <div class="report-stat-icon">
                &#10003;
            </div>

            <div class="report-stat-content">
                <div class="report-stat-value">
                    <?= $resolved_reports ?>
                </div>

                <div class="report-stat-label">
                    Resolved Reports
                </div>
            </div>
        </div>

    </div>

    <div class="reports-card">

        <div class="reports-toolbar">
            <div class="reports-toolbar-title">
                <h3>Student Reports</h3>
                <p>All reported campus issues are listed below.</p>
            </div>

            <form
                method="GET"
                class="report-filter-form"
            >
                <label for="status">
                    Filter:
                </label>

                <select
                    name="status"
                    id="status"
                    onchange="this.form.submit()"
                >
                    <option
                        value="all"
                        <?= $status_filter === 'all' ? 'selected' : '' ?>
                    >
                        All Reports
                    </option>

                    <option
                        value="open"
                        <?= $status_filter === 'open' ? 'selected' : '' ?>
                    >
                        Open
                    </option>

                    <option
                        value="pending"
                        <?= $status_filter === 'pending' ? 'selected' : '' ?>
                    >
                        Pending
                    </option>

                    <option
                        value="resolved"
                        <?= $status_filter === 'resolved' ? 'selected' : '' ?>
                    >
                        Resolved
                    </option>
                </select>
            </form>
        </div>

        <div class="report-table-wrap">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Report</th>
                        <th>Student</th>
                        <th>Title</th>
                        <th>Description</th>
                        <th>Photo</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($reports && mysqli_num_rows($reports) > 0): ?>

                        <?php while ($report = mysqli_fetch_assoc($reports)): ?>
                            <?php
                            $report_id = (int) $report['id'];

                            $status = strtolower(
                                trim($report['status'] ?? 'open')
                            );

                            $description =
                                trim($report['description'] ?? '');

                            $short_description =
                                strlen($description) > 90
                                    ? substr($description, 0, 90) . '...'
                                    : $description;

                            $image_path =
                                trim($report['image'] ?? '');

                            $student_name =
                                trim($report['uname'] ?? 'Unknown');

                            $student_initial =
                                strtoupper(
                                    substr($student_name, 0, 1)
                                );
                            ?>

                            <tr>
                                <td>
                                    <span class="report-number">
                                        #<?= $report_id ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="student-cell">
                                        <div class="student-avatar">
                                            <?= htmlspecialchars($student_initial) ?>
                                        </div>

                                        <span class="student-name">
                                            <?= htmlspecialchars($student_name) ?>
                                        </span>
                                    </div>
                                </td>

                                <td>
                                    <div class="report-title-text">
                                        <?= htmlspecialchars(
                                            $report['title'] ?? '-'
                                        ) ?>
                                    </div>
                                </td>

                                <td class="report-description">
                                    <?= htmlspecialchars(
                                        $short_description !== ''
                                            ? $short_description
                                            : '-'
                                    ) ?>
                                </td>

                                <td>
                                    <?php if ($image_path !== ''): ?>

                                        <a
                                            href="<?= htmlspecialchars($image_path) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="report-photo-link"
                                        >
                                            <img
                                                src="<?= htmlspecialchars($image_path) ?>"
                                                class="report-photo"
                                                alt="Report attachment"
                                                onerror="this.parentElement.outerHTML='<span class=&quot;no-photo&quot;>No image</span>';"
                                            >
                                        </a>

                                    <?php else: ?>

                                        <span class="no-photo">
                                            &#128247; None
                                        </span>

                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span class="report-status <?= htmlspecialchars($status) ?>">
                                        <?= htmlspecialchars(ucfirst($status)) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="report-date">
                                        <?php if (!empty($report['created_at'])): ?>
                                            <?= date(
                                                'd M Y',
                                                strtotime($report['created_at'])
                                            ) ?>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if (
                                        $status === 'open'
                                        || $status === 'pending'
                                    ): ?>

                                        <form
                                            method="POST"
                                            class="resolve-form"
                                            onsubmit="return confirm('Mark this report as resolved?');"
                                        >
                                            <?= csrf_field() ?>
                                            <input
                                                type="hidden"
                                                name="report_id"
                                                value="<?= $report_id ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="resolve_report"
                                                class="resolve-button"
                                            >
                                                &#10003; Resolve
                                            </button>
                                        </form>

                                    <?php else: ?>

                                        <span class="resolved-text">
                                            &#10003; Completed
                                        </span>

                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td
                                colspan="8"
                                class="empty-reports"
                            >
                                <div class="empty-reports-icon">
                                    &#128203;
                                </div>

                                <h4>No reports found</h4>

                                <p>
                                    There are no reports matching this filter.
                                </p>
                            </td>
                        </tr>

                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_once 'includes/chatbot.php'; ?>

</body>
</html>
