<?php
/**
 * POST api/bookings.php
 *   { action: "cancel", booking_id }                    — пользователь отменяет СВОЮ бронь
 *   { action: "status", booking_id, status, note }      — администратор меняет статус
 * GET  api/bookings.php?id=10450                        — бронь + история статусов (владелец или админ)
 */
require __DIR__ . '/_init.php';

allowMethods('GET', 'POST');
$user = apiRequireLogin();

function bookingToJson(array $booking): array
{
    return [
        'id'           => (int) $booking['id'],
        'status'       => $booking['status'],
        'status_label' => BOOKING_STATUSES[$booking['status']],
        'tour_title'   => $booking['tour_title'],
        'total'        => (int) $booking['total'],
        'can_cancel'   => canCancel($booking),
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $booking = getBookingForUser(intParam($_GET, 'id'), $user);
    if (!$booking) {
        jsonError('Бронирование не найдено', 404);
    }
    $history = array_map(fn($row) => [
        'old_status' => $row['old_status'],
        'new_status' => $row['new_status'],
        'label'      => BOOKING_STATUSES[$row['new_status']],
        'note'       => $row['note'],
        'by'         => $row['first_name'] ? $row['first_name'] . ' ' . $row['last_name'] : 'Удалённый пользователь',
        'changed_at' => date('d.m.Y H:i', strtotime($row['changed_at'])),
    ], bookingHistory((int) $booking['id']));
    jsonResponse(['status' => 'ok', 'booking' => bookingToJson($booking), 'history' => $history]);
}

$data = requestData();
apiVerifyCsrf($data);
$bookingId = filter_var($data['booking_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$bookingId) {
    jsonError('Не указан номер бронирования', 422);
}

switch ($data['action'] ?? '') {
    case 'cancel':
        if ($error = cancelBookingByUser($bookingId, $user)) {
            jsonError($error, $error === 'Бронирование не найдено' ? 404 : 409);
        }
        $active = (int) fetchValue(
            "SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status IN ('pending', 'confirmed') AND departure_date >= ?",
            [$user['id'], today()]
        );
        jsonResponse(['status' => 'ok', 'message' => "Бронирование #{$bookingId} отменено",
                      'booking' => bookingToJson(getBooking($bookingId)), 'active_count' => $active]);

    case 'status':
        $admin = apiRequireAdmin();
        $newStatus = (string) ($data['status'] ?? '');
        if ($error = changeBookingStatus($bookingId, $newStatus, $admin, trim((string) ($data['note'] ?? '')))) {
            jsonError($error, $error === 'Бронирование не найдено' ? 404 : 409);
        }
        $booking = getBooking($bookingId);
        jsonResponse(['status' => 'ok', 'message' => "Бронирование #{$bookingId}: «" . BOOKING_STATUSES[$newStatus] . '»',
                      'booking' => bookingToJson($booking), 'allowed' => STATUS_TRANSITIONS[$newStatus]]);

    default:
        jsonError('Неизвестное действие', 400);
}
