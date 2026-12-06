<?php
require_once __DIR__ . '/includes/session.php';
require_once 'includes/db.php';
require_once 'includes/auth_check.php';

/* Support both session formats used in the project */
$user_role = strtolower(trim(
    $_SESSION['user_role']
    ?? $_SESSION['role']
    ?? ''
));

if ($user_role !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

/* Feedback statistics */
$total_feedback = 0;
$average_rating = 0;
$five_star_feedback = 0;

$stats_result = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total,
        COALESCE(AVG(rating), 0) AS average_rating,
        SUM(
            CASE
                WHEN rating = 5 THEN 1
                ELSE 0
            END
        ) AS five_star
     FROM feedback"
);

if ($stats_result) {
    $stats = mysqli_fetch_assoc($stats_result);

    $total_feedback = (int) ($stats['total'] ?? 0);
    $average_rating = (float) ($stats['average_rating'] ?? 0);
    $five_star_feedback = (int) ($stats['five_star'] ?? 0);
}

/* Rating filter */
$rating_filter = isset($_GET['rating'])
    ? (int) $_GET['rating']
    : 0;

if ($rating_filter < 1 || $rating_filter > 5) {
    $rating_filter = 0;
}

/* Load feedback */
$feedback_query = "
    SELECT
        f.*,
        u.name AS uname
    FROM feedback f
    LEFT JOIN users u
        ON f.user_id = u.id
";

if ($rating_filter > 0) {
    $feedback_query .= "
        WHERE f.rating = ?
        ORDER BY f.created_at DESC
    ";
    $feedback_stmt = db_run($conn, $feedback_query, 'i', $rating_filter);
} else {
    $feedback_query .= "
        ORDER BY f.created_at DESC
    ";
    $feedback_stmt = db_run($conn, $feedback_query);
}

$feedbacks = $feedback_stmt ? mysqli_stmt_get_result($feedback_stmt) : false;

/* Create rating stars */
function displayStars(int $rating): string
{
    $rating = max(0, min(5, $rating));

    return str_repeat('★', $rating)
        . str_repeat('☆', 5 - $rating);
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

    <title>Student Feedback - Admin | Campus Hub</title>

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
        .feedback-page {
            --feedback-card: #ffffff;
            --feedback-border: #e7e5f4;
            --feedback-heading: #2d2460;
            --feedback-text: #6f6a91;
            --feedback-muted: #9490b8;
            --feedback-accent: #6257d5;
            --feedback-accent-light: #eeecff;
            --feedback-warning: #e39a15;
            --feedback-warning-bg: #fff6df;
            --feedback-hover: #faf9ff;

            padding-bottom: 40px;
        }

        html.dark-mode .feedback-page,
        body.dark-mode .feedback-page {
            --feedback-card: #201c49;
            --feedback-border: rgba(139, 130, 246, 0.22);
            --feedback-heading: #f1efff;
            --feedback-text: #c4bfdf;
            --feedback-muted: #aaa5cf;
            --feedback-accent: #9c91ff;
            --feedback-accent-light: rgba(139, 130, 246, 0.16);
            --feedback-warning: #ffd36f;
            --feedback-warning-bg: rgba(245, 158, 11, 0.14);
            --feedback-hover: rgba(139, 130, 246, 0.08);
        }

        .feedback-heading {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 24px;
        }

        .feedback-heading h2 {
            margin: 0;
            color: var(--feedback-heading);
            font-size: 26px;
            font-weight: 700;
        }

        .feedback-heading p {
            margin: 6px 0 0;
            color: var(--feedback-muted);
            font-size: 13px;
        }

        .feedback-heading-icon {
            width: 48px;
            height: 48px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            background: var(--feedback-accent-light);
            color: var(--feedback-accent);
            font-size: 23px;
        }

        /* Statistics */
        .feedback-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 22px;
        }

        .feedback-stat-card {
            position: relative;
            display: flex;
            align-items: center;
            gap: 16px;
            overflow: hidden;
            padding: 20px;
            border: 1px solid var(--feedback-border);
            border-radius: 16px;
            background: var(--feedback-card);
            box-shadow: 0 6px 20px rgba(55, 44, 112, 0.05);
        }

        .feedback-stat-card::after {
            content: "";
            position: absolute;
            right: -25px;
            bottom: -40px;
            width: 105px;
            height: 105px;
            border-radius: 50%;
            background: var(--feedback-accent-light);
        }

        .feedback-stat-icon {
            width: 48px;
            height: 48px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            background: var(--feedback-accent-light);
            color: var(--feedback-accent);
            font-size: 21px;
        }

        .rating-stat .feedback-stat-icon,
        .five-star-stat .feedback-stat-icon {
            background: var(--feedback-warning-bg);
            color: var(--feedback-warning);
        }

        .feedback-stat-content {
            position: relative;
            z-index: 1;
        }

        .feedback-stat-value {
            color: var(--feedback-heading);
            font-size: 26px;
            line-height: 1;
            font-weight: 700;
        }

        .feedback-stat-label {
            margin-top: 7px;
            color: var(--feedback-muted);
            font-size: 12px;
            font-weight: 500;
        }

        /* Main feedback card */
        .feedback-card {
            overflow: hidden;
            padding: 0;
            border: 1px solid var(--feedback-border);
            border-radius: 16px;
            background: var(--feedback-card);
            box-shadow: 0 8px 25px rgba(55, 44, 112, 0.05);
        }

        .feedback-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            padding: 20px 22px;
            border-bottom: 1px solid var(--feedback-border);
        }

        .feedback-toolbar-title h3 {
            margin: 0;
            color: var(--feedback-heading);
            font-size: 16px;
            font-weight: 600;
        }

        .feedback-toolbar-title p {
            margin: 4px 0 0;
            color: var(--feedback-muted);
            font-size: 11px;
        }

        .rating-filter {
            display: flex;
            align-items: center;
            gap: 9px;
        }

        .rating-filter label {
            color: var(--feedback-text);
            font-size: 12px;
            font-weight: 500;
        }

        .rating-filter select {
            min-width: 150px;
            padding: 9px 32px 9px 12px;
            border: 1px solid var(--feedback-border);
            border-radius: 9px;
            outline: none;
            background: var(--feedback-card);
            color: var(--feedback-heading);
            font-family: inherit;
            font-size: 12px;
            cursor: pointer;
        }

        .rating-filter select:focus {
            border-color: var(--feedback-accent);
            box-shadow: 0 0 0 3px var(--feedback-accent-light);
        }

        /* Feedback table */
        .feedback-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .feedback-table {
            width: 100%;
            min-width: 1000px;
            border-collapse: collapse;
        }

        .feedback-table th {
            padding: 14px 16px;
            border-bottom: 1px solid var(--feedback-border);
            background: var(--feedback-accent-light);
            color: var(--feedback-text);
            text-align: left;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.3px;
            text-transform: uppercase;
        }

        .feedback-table td {
            padding: 15px 16px;
            border-bottom: 1px solid var(--feedback-border);
            color: var(--feedback-text);
            font-size: 12px;
            vertical-align: middle;
        }

        .feedback-table tbody tr {
            transition: background 0.2s ease;
        }

        .feedback-table tbody tr:hover {
            background: var(--feedback-hover);
        }

        .feedback-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .feedback-number {
            color: var(--feedback-accent);
            font-weight: 600;
        }

        .student-cell {
            display: flex;
            align-items: center;
            gap: 9px;
            min-width: 145px;
        }

        .student-avatar {
            width: 32px;
            height: 32px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: var(--feedback-accent-light);
            color: var(--feedback-accent);
            font-size: 12px;
            font-weight: 700;
        }

        .student-name {
            color: var(--feedback-heading);
            font-weight: 500;
        }

        .feedback-subject {
            max-width: 170px;
            color: var(--feedback-heading);
            font-weight: 600;
            line-height: 1.5;
        }

        .feedback-message {
            max-width: 270px;
            line-height: 1.55;
            word-break: break-word;
        }

        .feedback-rating {
            min-width: 105px;
            color: var(--feedback-warning);
            font-size: 17px;
            letter-spacing: 1px;
            white-space: nowrap;
        }

        .rating-number {
            display: block;
            margin-top: 3px;
            color: var(--feedback-muted);
            font-size: 10px;
            letter-spacing: normal;
        }

        .feedback-photo-link {
            display: inline-block;
            border-radius: 9px;
            transition: transform 0.2s ease;
        }

        .feedback-photo-link:hover {
            transform: scale(1.05);
        }

        .feedback-photo {
            width: 62px;
            height: 48px;
            display: block;
            object-fit: cover;
            border: 1px solid var(--feedback-border);
            border-radius: 9px;
        }

        .no-photo {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: var(--feedback-muted);
            font-size: 11px;
            white-space: nowrap;
        }

        .feedback-date {
            color: var(--feedback-muted);
            white-space: nowrap;
        }

        /* Empty state */
        .empty-feedback {
            padding: 55px 20px !important;
            text-align: center;
        }

        .empty-feedback-icon {
            width: 58px;
            height: 58px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            border-radius: 18px;
            background: var(--feedback-accent-light);
            color: var(--feedback-accent);
            font-size: 26px;
        }

        .empty-feedback h4 {
            margin: 0;
            color: var(--feedback-heading);
            font-size: 15px;
        }

        .empty-feedback p {
            margin: 6px 0 0;
            color: var(--feedback-muted);
            font-size: 12px;
        }

        @media (max-width: 1000px) {
            .feedback-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .feedback-stat-card:last-child {
                grid-column: span 2;
            }
        }

        @media (max-width: 700px) {
            .feedback-heading {
                align-items: center;
            }

            .feedback-heading h2 {
                font-size: 22px;
            }

            .feedback-stats {
                grid-template-columns: 1fr;
            }

            .feedback-stat-card:last-child {
                grid-column: auto;
            }

            .feedback-toolbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .rating-filter {
                width: 100%;
                justify-content: space-between;
            }

            .rating-filter select {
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

<div class="main-content feedback-page">

    <div class="feedback-heading">
        <div>
            <h2>Student Feedback</h2>
            <p>
                Review ratings, comments and suggestions submitted by students.
            </p>
        </div>

        <div class="feedback-heading-icon">
            &#11088;
        </div>
    </div>

    <div class="feedback-stats">

        <div class="feedback-stat-card">
            <div class="feedback-stat-icon">
                &#128172;
            </div>

            <div class="feedback-stat-content">
                <div class="feedback-stat-value">
                    <?= $total_feedback ?>
                </div>

                <div class="feedback-stat-label">
                    Total Feedback
                </div>
            </div>
        </div>

        <div class="feedback-stat-card rating-stat">
            <div class="feedback-stat-icon">
                &#11088;
            </div>

            <div class="feedback-stat-content">
                <div class="feedback-stat-value">
                    <?= number_format($average_rating, 1) ?>
                </div>

                <div class="feedback-stat-label">
                    Average Rating
                </div>
            </div>
        </div>

        <div class="feedback-stat-card five-star-stat">
            <div class="feedback-stat-icon">
                &#127942;
            </div>

            <div class="feedback-stat-content">
                <div class="feedback-stat-value">
                    <?= $five_star_feedback ?>
                </div>

                <div class="feedback-stat-label">
                    Five-Star Reviews
                </div>
            </div>
        </div>

    </div>

    <div class="feedback-card">

        <div class="feedback-toolbar">
            <div class="feedback-toolbar-title">
                <h3>Feedback Submissions</h3>
                <p>
                    All student feedback is displayed below.
                </p>
            </div>

            <form
                method="GET"
                class="rating-filter"
            >
                <label for="rating">
                    Rating:
                </label>

                <select
                    name="rating"
                    id="rating"
                    onchange="this.form.submit()"
                >
                    <option
                        value="0"
                        <?= $rating_filter === 0 ? 'selected' : '' ?>
                    >
                        All Ratings
                    </option>

                    <option
                        value="5"
                        <?= $rating_filter === 5 ? 'selected' : '' ?>
                    >
                        5 Stars
                    </option>

                    <option
                        value="4"
                        <?= $rating_filter === 4 ? 'selected' : '' ?>
                    >
                        4 Stars
                    </option>

                    <option
                        value="3"
                        <?= $rating_filter === 3 ? 'selected' : '' ?>
                    >
                        3 Stars
                    </option>

                    <option
                        value="2"
                        <?= $rating_filter === 2 ? 'selected' : '' ?>
                    >
                        2 Stars
                    </option>

                    <option
                        value="1"
                        <?= $rating_filter === 1 ? 'selected' : '' ?>
                    >
                        1 Star
                    </option>
                </select>
            </form>
        </div>

        <div class="feedback-table-wrap">
            <table class="feedback-table">
                <thead>
                    <tr>
                        <th>Feedback</th>
                        <th>Student</th>
                        <th>Subject</th>
                        <th>Message</th>
                        <th>Rating</th>
                        <th>Photo</th>
                        <th>Date</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (
                        $feedbacks
                        && mysqli_num_rows($feedbacks) > 0
                    ): ?>

                        <?php while (
                            $feedback = mysqli_fetch_assoc($feedbacks)
                        ): ?>
                            <?php
                            $feedback_id = (int) $feedback['id'];

                            $student_name = trim(
                                $feedback['uname'] ?? 'Unknown'
                            );

                            $student_initial = strtoupper(
                                substr($student_name, 0, 1)
                            );

                            $subject = trim(
                                $feedback['subject'] ?? ''
                            );

                            $message = trim(
                                $feedback['message'] ?? ''
                            );

                            $short_message =
                                strlen($message) > 100
                                    ? substr($message, 0, 100) . '...'
                                    : $message;

                            $rating = (int) (
                                $feedback['rating'] ?? 0
                            );

                            $rating = max(0, min(5, $rating));

                            $image_path = trim(
                                $feedback['image'] ?? ''
                            );
                            ?>

                            <tr>
                                <td>
                                    <span class="feedback-number">
                                        #<?= $feedback_id ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="student-cell">
                                        <div class="student-avatar">
                                            <?= htmlspecialchars(
                                                $student_initial
                                            ) ?>
                                        </div>

                                        <span class="student-name">
                                            <?= htmlspecialchars(
                                                $student_name
                                            ) ?>
                                        </span>
                                    </div>
                                </td>

                                <td>
                                    <div class="feedback-subject">
                                        <?= htmlspecialchars(
                                            $subject !== ''
                                                ? $subject
                                                : '-'
                                        ) ?>
                                    </div>
                                </td>

                                <td
                                    class="feedback-message"
                                    title="<?= htmlspecialchars($message) ?>"
                                >
                                    <?= htmlspecialchars(
                                        $short_message !== ''
                                            ? $short_message
                                            : '-'
                                    ) ?>
                                </td>

                                <td>
                                    <div class="feedback-rating">
                                        <?= displayStars($rating) ?>

                                        <span class="rating-number">
                                            <?= $rating ?>/5
                                        </span>
                                    </div>
                                </td>

                                <td>
                                    <?php if ($image_path !== ''): ?>

                                        <a
                                            href="<?= htmlspecialchars(
                                                $image_path
                                            ) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="feedback-photo-link"
                                        >
                                            <img
                                                src="<?= htmlspecialchars(
                                                    $image_path
                                                ) ?>"
                                                class="feedback-photo"
                                                alt="Feedback attachment"
                                                onerror="handleFeedbackImageError(this)"
                                            >
                                        </a>

                                    <?php else: ?>

                                        <span class="no-photo">
                                            &#128247; None
                                        </span>

                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span class="feedback-date">
                                        <?php if (
                                            !empty($feedback['created_at'])
                                        ): ?>
                                            <?= date(
                                                'd M Y',
                                                strtotime(
                                                    $feedback['created_at']
                                                )
                                            ) ?>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td
                                colspan="7"
                                class="empty-feedback"
                            >
                                <div class="empty-feedback-icon">
                                    &#128172;
                                </div>

                                <h4>No feedback found</h4>

                                <p>
                                    There is no feedback matching this rating.
                                </p>
                            </td>
                        </tr>

                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function handleFeedbackImageError(image) {
        const link = image.parentElement;

        const message = document.createElement('span');
        message.className = 'no-photo';
        message.innerHTML = '&#128247; Not available';

        link.replaceWith(message);
    }
</script>

<?php include_once 'includes/chatbot.php'; ?>

</body>
</html>
