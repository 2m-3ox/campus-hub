<?php
require_once __DIR__ . '/includes/session.php';
require_once 'includes/db.php';
require_once 'includes/auth_check.php';
require_once 'includes/csrf.php';

$success = '';
$error = '';

$user_id = (int) ($_SESSION['user_id'] ?? 0);
// Values come from the submitted form, or from a calendar link (GET) to pre-fill it.
$src = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$selected_room_id = (int) ($src['room_id'] ?? 0);

$date = trim((string) ($src['date'] ?? date('Y-m-d')));
$start_time = trim((string) ($src['start_time'] ?? ''));
$end_time = trim((string) ($src['end_time'] ?? ''));
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { $date = date('Y-m-d'); }
    if ($start_time !== '' && !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $start_time)) { $start_time = ''; }
    if ($end_time !== '' && !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $end_time)) { $end_time = ''; }
}
$purpose = trim($_POST['purpose'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_booking'])) {
    csrf_verify();
    $room_id = $selected_room_id;

    if (
        $room_id <= 0 ||
        $date === '' ||
        $start_time === '' ||
        $end_time === '' ||
        $purpose === ''
    ) {
        $error = 'Please complete all booking fields.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $start_time) || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $end_time)) {
        $error = 'Please enter a valid date and time.';
    } elseif ($date < date('Y-m-d')) {
        $error = 'Booking date cannot be in the past.';
    } elseif (strtotime($start_time) >= strtotime($end_time)) {
        $error = 'End time must be after start time.';
    } else {
        $check_stmt = mysqli_prepare(
            $conn,
            "SELECT id
             FROM bookings
             WHERE room_id = ?
               AND date = ?
               AND status IN ('approved', 'pending')
               AND start_time < ?
               AND end_time > ?
             LIMIT 1"
        );

        if (!$check_stmt) {
            $error = 'Unable to check room availability.';
        } else {
            mysqli_stmt_bind_param(
                $check_stmt,
                'isss',
                $room_id,
                $date,
                $end_time,
                $start_time
            );

            mysqli_stmt_execute($check_stmt);
            mysqli_stmt_store_result($check_stmt);

            if (mysqli_stmt_num_rows($check_stmt) > 0) {
                $error = 'This room is already booked or awaiting approval for that time slot.';
            } else {
                $insert_stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO bookings
                    (
                        user_id,
                        room_id,
                        date,
                        start_time,
                        end_time,
                        purpose,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?, ?, 'pending')"
                );

                if (!$insert_stmt) {
                    $error = 'Unable to prepare the booking request.';
                } else {
                    mysqli_stmt_bind_param(
                        $insert_stmt,
                        'iissss',
                        $user_id,
                        $room_id,
                        $date,
                        $start_time,
                        $end_time,
                        $purpose
                    );

                    if (mysqli_stmt_execute($insert_stmt)) {
                        log_activity($conn, $user_id, 'booking_requested', 'Room #' . $room_id . ', ' . $date . ' ' . $start_time . '-' . $end_time);
                        $success = 'Booking request submitted successfully! Waiting for admin approval.';

                        $selected_room_id = 0;
                        $date = date('Y-m-d');
                        $start_time = '';
                        $end_time = '';
                        $purpose = '';
                    } else {
                        $error = 'Booking failed. Please try again.';
                    }

                    mysqli_stmt_close($insert_stmt);
                }
            }

            mysqli_stmt_close($check_stmt);
        }
    }
}

/* Load rooms */
$rooms_arr = [];

$rooms_result = mysqli_query(
    $conn,
    "SELECT
        id,
        name,
        location,
        capacity,
        image,
        status
     FROM rooms
     ORDER BY name"
);

if ($rooms_result) {
    while ($room = mysqli_fetch_assoc($rooms_result)) {
        $rooms_arr[] = $room;
    }
}

/* Select an icon based on the room name */
function getRoomIcon($room_name)
{
    $name = strtolower($room_name);

    if (strpos($name, 'meeting') !== false) {
        return '💡';
    }

    if (strpos($name, 'library') !== false) {
        return '📚';
    }

    if (strpos($name, 'tower') !== false) {
        return '🏢';
    }

    if (strpos($name, 'academic') !== false) {
        return '🏛️';
    }

    if (strpos($name, 'lab') !== false) {
        return '🔬';
    }

    return '🏫';
}

$user_name = $_SESSION['name']
    ?? $_SESSION['user_name']
    ?? 'Student';

$user_initial = strtoupper(substr($user_name, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Book a Room - Campus Hub</title>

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
        .booking-page {
            padding-bottom: 40px;
            overflow-x: hidden;
        }

        .booking-layout {
            display: grid;
            grid-template-columns:
                minmax(0, 1.08fr)
                minmax(390px, 0.92fr);
            gap: 28px;
            align-items: start;
        }

        .booking-panel {
            min-width: 0;
            padding: 25px;
            border: 1px solid #eceaf7;
            border-radius: 16px;
            background: #ffffff;
            box-shadow: 0 8px 25px rgba(55, 44, 112, 0.05);
        }

        .booking-panel-title {
            display: flex;
            align-items: center;
            gap: 9px;
            margin: 0 0 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #dedbef;
            color: #2d2460;
            font-size: 17px;
            font-weight: 700;
        }

        .room-section-label {
            margin-bottom: 13px;
            color: #7771a1;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .room-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
        }

        .room-card {
            position: relative;
            min-width: 0;
            min-height: 150px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 15px 10px;
            border: 2px solid #e2dff5;
            border-radius: 13px;
            background: #ffffff;
            cursor: pointer;
            text-align: center;
            overflow: hidden;
            box-sizing: border-box;
            transition:
                border-color 0.2s ease,
                background 0.2s ease,
                transform 0.2s ease,
                box-shadow 0.2s ease;
        }

        .room-card:hover {
            transform: translateY(-2px);
            border-color: #8177e8;
            box-shadow: 0 7px 18px rgba(74, 63, 181, 0.12);
        }

        .room-card.selected {
            border-color: #5145c7;
            background: #f5f3ff;
            box-shadow: 0 0 0 3px rgba(81, 69, 199, 0.12);
        }

        .room-card.unavailable {
            opacity: 0.48;
            cursor: not-allowed;
        }

        .room-card.unavailable:hover {
            transform: none;
            box-shadow: none;
        }

        .room-card input[type="radio"] {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .room-icon {
            display: block;
            font-size: 31px;
            line-height: 1;
        }

        .room-name {
            display: block;
            width: 100%;
            color: #2d2460;
            font-size: 11px;
            line-height: 1.45;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .room-location {
            display: block;
            width: 100%;
            color: #9994b9;
            font-size: 9px;
            line-height: 1.4;
            overflow-wrap: anywhere;
        }

        .room-unavailable-label {
            position: absolute;
            top: 7px;
            right: 7px;
            padding: 3px 7px;
            border-radius: 12px;
            background: #dc4c4c;
            color: #ffffff;
            font-size: 8px;
            font-weight: 600;
        }

        .selected-room-label {
            display: block;
            margin-bottom: 8px;
            color: #2d2460;
            font-size: 11px;
            font-weight: 600;
        }

        .selected-room-box {
            min-height: 47px;
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 11px 13px;
            margin-bottom: 20px;
            border: 1px solid #dedbef;
            border-radius: 9px;
            background: #f8f7ff;
            color: #66617f;
            font-size: 12px;
            box-sizing: border-box;
        }

        .selected-room-box.has-room {
            border-color: #8177e8;
            background: #f2f0ff;
            color: #2d2460;
            font-weight: 600;
        }

        .booking-form-group {
            margin-bottom: 18px;
        }

        .booking-form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2d2460;
            font-size: 11px;
            font-weight: 600;
        }

        .booking-form-group input,
        .booking-form-group textarea {
            width: 100%;
            border: 1px solid #dedbef;
            border-radius: 9px;
            outline: none;
            background: #f8f7ff;
            color: #2d2460;
            font-family: inherit;
            font-size: 12px;
            box-sizing: border-box;
            transition:
                border-color 0.2s ease,
                box-shadow 0.2s ease;
        }

        .booking-form-group input {
            min-height: 47px;
            padding: 11px 13px;
        }

        .booking-form-group textarea {
            min-height: 108px;
            padding: 13px;
            resize: vertical;
        }

        .booking-form-group input:focus,
        .booking-form-group textarea:focus {
            border-color: #6257d5;
            box-shadow: 0 0 0 3px rgba(98, 87, 213, 0.12);
        }

        .booking-form-group textarea::placeholder {
            color: #9691ad;
        }

        .time-row {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 13px;
        }

        .availability-message {
            display: none;
            margin: -4px 0 17px;
            padding: 10px 13px;
            border-radius: 8px;
            font-size: 11px;
        }

        .availability-message.available {
            display: block;
            background: #e1f5ee;
            color: #0f6e56;
        }

        .availability-message.unavailable {
            display: block;
            background: #fdecea;
            color: #a32d2d;
        }

        .submit-booking-button {
            width: 100%;
            min-height: 49px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            border: 0;
            border-radius: 10px;
            background: #5145c7;
            color: #ffffff;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition:
                background 0.2s ease,
                transform 0.2s ease,
                box-shadow 0.2s ease;
        }

        .submit-booking-button:hover {
            transform: translateY(-1px);
            background: #4237ae;
            box-shadow: 0 7px 18px rgba(81, 69, 199, 0.25);
        }

        .submit-booking-button:disabled {
            opacity: 0.55;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* Dark mode */
        html.dark-mode .booking-panel,
        body.dark-mode .booking-panel {
            background: #201c49;
            border-color: rgba(139, 130, 246, 0.22);
        }

        html.dark-mode .booking-panel-title,
        body.dark-mode .booking-panel-title {
            color: #f1efff;
            border-bottom-color: rgba(139, 130, 246, 0.25);
        }

        html.dark-mode .room-section-label,
        body.dark-mode .room-section-label {
            color: #aaa5cf;
        }

        html.dark-mode .room-card,
        body.dark-mode .room-card {
            background: #211d4d;
            border-color: rgba(139, 130, 246, 0.3);
        }

        html.dark-mode .room-card:hover,
        body.dark-mode .room-card:hover {
            border-color: #988eff;
        }

        html.dark-mode .room-card.selected,
        body.dark-mode .room-card.selected {
            border-color: #988eff;
            background: #2c2662;
            box-shadow: 0 0 0 3px rgba(152, 142, 255, 0.14);
        }

        html.dark-mode .room-name,
        body.dark-mode .room-name,
        html.dark-mode .selected-room-label,
        body.dark-mode .selected-room-label,
        html.dark-mode .booking-form-group label,
        body.dark-mode .booking-form-group label {
            color: #f1efff;
        }

        html.dark-mode .room-location,
        body.dark-mode .room-location {
            color: #aaa5cf;
        }

        html.dark-mode .selected-room-box,
        body.dark-mode .selected-room-box,
        html.dark-mode .booking-form-group input,
        body.dark-mode .booking-form-group input,
        html.dark-mode .booking-form-group textarea,
        body.dark-mode .booking-form-group textarea {
            background: #181536;
            border-color: rgba(139, 130, 246, 0.3);
            color: #f1efff;
        }

        html.dark-mode .selected-room-box.has-room,
        body.dark-mode .selected-room-box.has-room {
            background: #29245c;
            border-color: #8b82f6;
            color: #f1efff;
        }

        html.dark-mode .booking-form-group textarea::placeholder,
        body.dark-mode .booking-form-group textarea::placeholder {
            color: #8f89b4;
        }

        html.dark-mode .availability-message.available,
        body.dark-mode .availability-message.available {
            background: rgba(22, 163, 113, 0.17);
            color: #70e0b5;
        }

        html.dark-mode .availability-message.unavailable,
        body.dark-mode .availability-message.unavailable {
            background: rgba(220, 60, 60, 0.17);
            color: #ff9c9c;
        }

        /* Smaller laptops and tablets */
        @media (max-width: 1180px) {
            .booking-layout {
                grid-template-columns: 1fr;
            }

            .room-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }

        @media (max-width: 850px) {
            .room-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 650px) {
            .booking-panel {
                padding: 20px 16px;
            }

            .room-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .time-row {
                grid-template-columns: 1fr;
            }

            .topbar-right span {
                display: none;
            }
        }

        @media (max-width: 359px) {
            .room-grid {
                grid-template-columns: 1fr;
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

<div class="main-content booking-page">

    <div class="topbar">
        <div class="topbar-left">
            <h2>Book a Room</h2>
            <p><?= date('l, d F Y') ?></p>
        </div>

        <div class="topbar-right">
            <div class="user-avatar">
                <?= htmlspecialchars($user_initial) ?>
            </div>

            <span>
                <?= htmlspecialchars($user_name) ?>
            </span>
        </div>
    </div>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success">
            &#10003; <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger">
            &#10007; <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" id="bookingForm">
        <?= csrf_field() ?>
        <div class="booking-layout">

            <section class="booking-panel">
                <h3 class="booking-panel-title">
                    🛋 Select a Room
                </h3>

                <div class="room-section-label">
                    Available Rooms
                </div>

                <div class="room-grid">
                    <?php if (empty($rooms_arr)): ?>

                        <p>No rooms are currently available.</p>

                    <?php else: ?>

                        <?php foreach ($rooms_arr as $room): ?>
                            <?php
                            $room_id = (int) $room['id'];

                            $room_status = strtolower(
                                trim($room['status'] ?? 'available')
                            );

                            $is_available =
                                $room_status === 'available';

                            $room_name =
                                trim($room['name'] ?? 'Room');

                            $room_location =
                                trim($room['location'] ?? '');

                            $is_selected =
                                $selected_room_id === $room_id;
                            ?>

                            <label
                                class="room-card
                                    <?= $is_available ? '' : ' unavailable' ?>
                                    <?= $is_selected ? ' selected' : '' ?>"
                                for="room_<?= $room_id ?>"
                                data-room-name="<?= htmlspecialchars($room_name) ?>"
                            >
                                <input
                                    type="radio"
                                    name="room_id"
                                    id="room_<?= $room_id ?>"
                                    value="<?= $room_id ?>"
                                    <?= $is_available ? 'required' : 'disabled' ?>
                                    <?= $is_selected ? 'checked' : '' ?>
                                    onchange="selectRoom(this)"
                                >

                                <?php if (!$is_available): ?>
                                    <span class="room-unavailable-label">
                                        Unavailable
                                    </span>
                                <?php endif; ?>

                                <span class="room-icon">
                                    <?= getRoomIcon($room_name) ?>
                                </span>

                                <span class="room-name">
                                    <?= htmlspecialchars($room_name) ?>
                                </span>

                                <span class="room-location">
                                    <?= htmlspecialchars(
                                        $room_location !== ''
                                            ? $room_location
                                            : 'Campus Facility'
                                    ) ?>
                                </span>
                            </label>
                        <?php endforeach; ?>

                    <?php endif; ?>
                </div>
            </section>

            <section class="booking-panel">
                <h3 class="booking-panel-title">
                    ✎ Booking Details
                </h3>

                <span class="selected-room-label">
                    Selected Room
                </span>

                <div
                    id="selectedRoomBox"
                    class="selected-room-box"
                >
                    👆 Click a room to select
                </div>

                <div class="booking-form-group">
                    <label for="date">
                        Booking Date
                    </label>

                    <input
                        type="date"
                        name="date"
                        id="date"
                        min="<?= date('Y-m-d') ?>"
                        value="<?= htmlspecialchars($date) ?>"
                        required
                        onchange="checkAvailability()"
                    >
                </div>

                <div class="time-row">
                    <div class="booking-form-group">
                        <label for="start_time">
                            Start Time
                        </label>

                        <input
                            type="time"
                            name="start_time"
                            id="start_time"
                            value="<?= htmlspecialchars($start_time) ?>"
                            required
                            onchange="checkAvailability()"
                        >
                    </div>

                    <div class="booking-form-group">
                        <label for="end_time">
                            End Time
                        </label>

                        <input
                            type="time"
                            name="end_time"
                            id="end_time"
                            value="<?= htmlspecialchars($end_time) ?>"
                            required
                            onchange="checkAvailability()"
                        >
                    </div>
                </div>

                <div class="booking-form-group">
                    <label for="purpose">
                        Purpose / Reason
                    </label>

                    <textarea
                        name="purpose"
                        id="purpose"
                        maxlength="500"
                        required
                        placeholder="e.g. Group study session, project meeting..."
                    ><?= htmlspecialchars($purpose) ?></textarea>
                </div>

                <div
                    id="availabilityMessage"
                    class="availability-message"
                ></div>

                <button
                    type="submit"
                    name="submit_booking"
                    id="submitBookingButton"
                    class="submit-booking-button"
                >
                    🗓 Submit Booking Request
                </button>
            </section>

        </div>
    </form>
</div>

<script>
    function selectRoom(input) {
        document.querySelectorAll('.room-card').forEach(function (card) {
            card.classList.remove('selected');
        });

        const card = input.closest('.room-card');

        if (!card) {
            return;
        }

        card.classList.add('selected');

        const roomName = card.dataset.roomName || 'Selected Room';

        const selectedRoomBox =
            document.getElementById('selectedRoomBox');

        selectedRoomBox.textContent = '✓ ' + roomName;
        selectedRoomBox.classList.add('has-room');

        checkAvailability();
    }

    function checkAvailability() {
        const selectedRoom = document.querySelector(
            'input[name="room_id"]:checked'
        );

        const roomId = selectedRoom
            ? selectedRoom.value
            : '';

        const date =
            document.getElementById('date').value;

        const startTime =
            document.getElementById('start_time').value;

        const endTime =
            document.getElementById('end_time').value;

        const message =
            document.getElementById('availabilityMessage');

        const button =
            document.getElementById('submitBookingButton');

        message.className = 'availability-message';
        message.textContent = '';
        button.disabled = false;

        if (!roomId || !date || !startTime || !endTime) {
            return;
        }

        if (startTime >= endTime) {
            message.className =
                'availability-message unavailable';

            message.textContent =
                '✗ End time must be after start time.';

            button.disabled = true;
            return;
        }

        const parameters = new URLSearchParams({
            room_id: roomId,
            date: date,
            start_time: startTime,
            end_time: endTime
        });

        fetch(
            'api/check_availability.php?'
            + parameters.toString()
        )
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Availability request failed.');
                }

                return response.json();
            })
            .then(function (data) {
                if (data.available) {
                    message.className =
                        'availability-message available';

                    message.textContent =
                        '✓ This room is available for the selected time.';

                    button.disabled = false;
                } else {
                    message.className =
                        'availability-message unavailable';

                    message.textContent =
                        '✗ '
                        + (
                            data.message
                            || 'This room is not available.'
                        );

                    button.disabled = true;
                }
            })
            .catch(function () {
                /*
                 * If the API cannot be reached, keep the button enabled.
                 * PHP performs the final availability validation.
                 */
                message.className = 'availability-message';
                message.textContent = '';
                button.disabled = false;
            });
    }

    document.addEventListener('DOMContentLoaded', function () {
        const selectedRoom = document.querySelector(
            'input[name="room_id"]:checked'
        );

        if (selectedRoom) {
            selectRoom(selectedRoom);
        }
    });
</script>

<?php include_once 'includes/chatbot.php'; ?>

</body>
</html>
