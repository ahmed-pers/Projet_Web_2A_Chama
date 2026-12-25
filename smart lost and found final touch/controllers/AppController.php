<?php
declare(strict_types=1);

/*
 * Smart Lost & Found (mybledi).
 * Keeps existing DB/functionality working: USERS, CATEGORIES, ITEMS, MESSAGES.
 * Adds: user accounts (login/register/logout), roles (user/admin), admin backoffice.
 */

require __DIR__ . '/../config/db.php';
require __DIR__ . '/../core/lang.php';
require __DIR__ . '/../core/helpers.php';
require __DIR__ . '/../core/validate.php';
require __DIR__ . '/../core/matching.php';
require __DIR__ . '/../core/search.php';
require __DIR__ . '/../core/workflow.php';
require __DIR__ . '/../core/reputation.php';
require __DIR__ . '/../core/image_matching.php';
require __DIR__ . '/../models/User.php';
require __DIR__ . '/../models/Category.php';
require __DIR__ . '/../models/Item.php';
require __DIR__ . '/../models/Message.php';
require __DIR__ . '/../models/Match.php';
require __DIR__ . '/../models/Notification.php';
require __DIR__ . '/../models/ItemImage.php';
require __DIR__ . '/../models/MessageRead.php';
require __DIR__ . '/../models/Trust.php';
require __DIR__ . '/../models/Stats.php';

header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

$lang = current_lang();
$dir = lang_dir();
$action = (string) ($_GET['action'] ?? 'home');
// Backward-compatible aliases: ?action=lost / ?action=found behave like list with a type filter.
if ($action === 'lost' || $action === 'found') {
    $_GET['type'] = $action;
    $action = 'list';
}
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$error = '';
$notice = '';
$item = null;
$needsLeaflet = false;
$mapConfig = [];







/* ---------- Logout ---------- */
if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    go(item_url('home'));
}

/* ---------- Email verification (one-time local link) ---------- */
if ($action === 'verify_email') {
    require_login();
    $token = (string) ($_GET['token'] ?? '');
    $verifiedUser = verify_email_token($token);
    if ($verifiedUser && (int) $verifiedUser['user_id'] === (int) current_user()['user_id']) {
        $_SESSION['user']['email_verified'] = 1;
        $_SESSION['flash_notice'] = t('email_verified_notice');
    } else {
        $_SESSION['flash_error'] = t('invalid_verification_link');
    }
    go(item_url('profile'));
}

/* ---------- Register ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'register') {
    require_csrf();
    $name = clean_input($_POST['full_name'] ?? '');
    $email = mb_strtolower(clean_input($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if (($err = field_length_error($name, 2, 80, 'your_name')) !== '') {
        $error = $err;
    } elseif (!valid_email($email)) {
        $error = t('invalid_email');
    } elseif (chars($password) < 6) {
        $error = t('password_short');
    } elseif (strlen($password) > 72) {
        $error = t('password_long');
    } elseif ($password !== $confirm) {
        $error = t('password_mismatch');
    } elseif (find_user_by_email($email)) {
        $error = t('email_exists');
    } else {
        try {
            create_user($name, $email, $password);
            $newUser = find_user_by_email($email);
            if ($newUser) create_verification_token((int) $newUser['user_id']);
            $_SESSION['flash_notice'] = t('account_created');
            go(item_url('login'));
        } catch (PDOException $e) {
            $error = t('email_exists');
        }
    }
}

/* ---------- Login ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'login') {
    require_csrf();
    $email = mb_strtolower(clean_input($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '') {
        $error = sprintf(t('field_required'), t('your_email'));
    } elseif ($password === '') {
        $error = sprintf(t('field_required'), t('password'));
    } elseif (!valid_email($email)) {
        $error = t('login_error');
    } else {
        $user = find_user_by_email($email);
        if (!$user || empty($user['password_hash']) || !password_verify($password, $user['password_hash'])) {
            $error = t('login_error');
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'user_id' => (int) $user['user_id'],
                'full_name' => $user['full_name'],
                'email' => $user['email'],
                'role' => $user['role'],
                'avatar' => $user['avatar'],
                'email_verified' => (int) $user['email_verified'],
            ];
            go(is_admin() ? item_url('admin') : item_url('home'));
        }
    }
}

/* ---------- Load item ---------- */
if ($id > 0) {
    $item = get_item($id);
    if (!$item && in_array($action, ['detail', 'edit', 'delete', 'returned', 'message'], true)) {
        go(item_url('home'));
    }
}

/* ---------- Save item ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, ['create', 'edit'], true)) {
    require_login();
    if ($action === 'edit' && (!$item || !can_manage_item($item))) {
        $_SESSION['flash_error'] = t('owner_only');
        go(item_url('home'));
    }
    require_csrf();
    $title = clean_input($_POST['title'] ?? '');
    $typeRaw = (string) ($_POST['type'] ?? '');
    $type = one_of($typeRaw, ['lost', 'found']) ? $typeRaw : 'lost';
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $location = clean_input($_POST['location'] ?? '');
    $date = clean_input($_POST['item_date'] ?? '');
    $description = clean_input($_POST['description'] ?? '', true);
    $brand = clean_input($_POST['brand'] ?? '');
    $color = clean_input($_POST['color'] ?? '');
    $marks = clean_input($_POST['marks'] ?? '', true);
    $contact = clean_input($_POST['contact'] ?? '');
    // Status is never set directly to returned; only the claim/handover workflow can do that.
    $status = ($action === 'edit' && $item) ? (string) $item['status'] : 'active';

    $categoryOk = false;
    if ($categoryId > 0) {
        $check = db()->prepare('SELECT COUNT(*) FROM CATEGORIES WHERE category_id = :id');
        $check->execute(['id' => $categoryId]);
        $categoryOk = (int) $check->fetchColumn() > 0;
    }
    $dateKeyError = date_error_key($date);

    if (($err = field_length_error($title, 3, 120, 'title')) !== '') {
        $error = $err;
    } elseif (($err = field_length_error($location, 2, 120, 'location')) !== '') {
        $error = $err;
    } elseif (($err = field_length_error($contact, 3, 120, 'contact')) !== '') {
        $error = $err;
    } elseif (!valid_contact($contact)) {
        $error = t('invalid_contact');
    } elseif (($err = field_max_error($description, 1000, 'description')) !== '') {
        $error = $err;
    } elseif (($err = field_max_error($brand, 100, 'brand')) !== '') {
        $error = $err;
    } elseif (($err = field_max_error($color, 60, 'color')) !== '') {
        $error = $err;
    } elseif (($err = field_max_error($marks, 300, 'marks')) !== '') {
        $error = $err;
    } elseif (!$categoryOk) {
        $error = sprintf(t('field_required'), t('category'));
    } elseif ($dateKeyError !== '') {
        $error = t($dateKeyError);
    } else {
        $userId = (int) current_user()['user_id'];
        if ($action === 'create') {
            $stmt = db()->prepare('INSERT INTO ITEMS
                (user_id, category_id, type, title, brand, color, marks, description, location, item_date, status, contact)
                VALUES (:user_id, :category_id, :type, :title, :brand, :color, :marks, :description, :location, :item_date, :status, :contact)');
            $stmt->execute([
                'user_id' => $userId, 'category_id' => $categoryId, 'type' => $type, 'title' => $title,
                'brand' => $brand, 'color' => $color, 'marks' => $marks,
                'description' => $description, 'location' => $location, 'item_date' => $date,
                'status' => $status, 'contact' => $contact,
            ]);
            $newId = (int) db()->lastInsertId();
            $imgErrors = save_item_images($newId, $_FILES['images'] ?? [], 0);
            if ($imgErrors) $_SESSION['flash_error'] = implode(' ', array_map('t', $imgErrors));
            sync_item_search_and_geo($newId, $location, $_POST['latitude'] ?? null, $_POST['longitude'] ?? null);
            rebuild_matches_for_item($newId, $userId);
            go(item_url('detail', $newId));
        } else {
            $ownerId = is_admin() ? (int) $item['user_id'] : $userId;
            $stmt = db()->prepare('UPDATE ITEMS SET
                user_id = :user_id, category_id = :category_id, type = :type, title = :title,
                brand = :brand, color = :color, marks = :marks,
                description = :description, location = :location, item_date = :item_date,
                status = :status, contact = :contact
                WHERE item_id = :id');
            $stmt->execute([
                'user_id' => $ownerId, 'category_id' => $categoryId, 'type' => $type, 'title' => $title,
                'brand' => $brand, 'color' => $color, 'marks' => $marks,
                'description' => $description, 'location' => $location, 'item_date' => $date,
                'status' => $status, 'contact' => $contact, 'id' => $id,
            ]);
            $imgErrors = save_item_images($id, $_FILES['images'] ?? []);
            if ($imgErrors) $_SESSION['flash_error'] = implode(' ', array_map('t', $imgErrors));
            sync_item_search_and_geo($id, $location, $_POST['latitude'] ?? null, $_POST['longitude'] ?? null);
            rebuild_matches_for_item($id, $userId);
            go(item_url('detail', $id));
        }
    }
}

/* ---------- Message ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'message' && $item) {
    require_login();
    require_csrf();
    $content = clean_input($_POST['content'] ?? '', true);
    [$imageName, $imageErr] = save_message_image($_FILES['image'] ?? []);
    if ($imageErr !== '') {
        $error = t($imageErr);
    } elseif (chars($content) > 1000) {
        $error = t('message_long');
    } elseif ($content === '' && $imageName === null) {
        $error = sprintf(t('field_required'), t('message'));
    } elseif (chars($content) > 0 && chars($content) < 2 && $imageName === null) {
        $error = t('message_short');
    } else {
        $senderId = (int) current_user()['user_id'];
        $messageId = create_message($id, $senderId, $content, $imageName);
        $ownerId = (int) $item['user_id'];
        $notifKey = $imageName !== null ? 'notif_new_message_photo' : 'notif_new_message';
        $notifArgs = [(string) current_user()['full_name'], (string) $item['title']];
        $recipients = [];
        if ($ownerId !== $senderId) $recipients[$ownerId] = true;
        $participants = db()->prepare('SELECT DISTINCT sender_id FROM MESSAGES WHERE item_id = :item AND sender_id <> :sender');
        $participants->execute(['item' => $id, 'sender' => $senderId]);
        foreach ($participants->fetchAll() as $row) $recipients[(int) $row['sender_id']] = true;
        unset($recipients[0], $recipients[$senderId]);
        foreach (array_keys($recipients) as $uid) {
            if (notification_exists($uid, 'message', $notifKey, $id, $senderId)) continue;
            create_notification($uid, 'message', $notifKey, $notifArgs, $id, $senderId);
        }
        go(filtered_item_url('detail', $id) . '&sent=1#messages');
    }
}

/* ---------- Reports & claims ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'report_item' && $item) {
    require_login();
    require_csrf();
    $uid = (int) current_user()['user_id'];
    $reason = (string) ($_POST['reason'] ?? 'other');
    $details = clean_input($_POST['details'] ?? '', true);
    if ((int) $item['user_id'] === $uid) {
        $_SESSION['flash_error'] = t('cannot_report_own');
    } elseif (chars($details) > 500) {
        $_SESSION['flash_error'] = t('report_details_long');
    } elseif (create_item_report($id, $uid, $reason, $details)) {
        $_SESSION['flash_notice'] = t('report_submitted');
    } else {
        $_SESSION['flash_error'] = t('report_duplicate');
    }
    go(filtered_item_url('detail', $id));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'claim_item' && $item) {
    require_login();
    require_csrf();
    $uid = (int) current_user()['user_id'];
    $proof = clean_input($_POST['proof'] ?? '', true);
    if ((int) $item['user_id'] === $uid) {
        $_SESSION['flash_error'] = t('cannot_claim_own');
    } elseif ($item['status'] !== 'active') {
        $_SESSION['flash_error'] = t('claim_closed');
    } elseif (($err = field_length_error($proof, 10, 1000, 'proof')) !== '') {
        $_SESSION['flash_error'] = $err;
    } elseif (create_item_claim($id, $uid, $proof)) {
        create_notification(
            (int) $item['user_id'],
            'system',
            'notif_new_claim',
            [(string) $item['title']],
            $id,
            $uid
        );
        $_SESSION['flash_notice'] = t('claim_submitted');
    } else {
        $_SESSION['flash_error'] = t('claim_duplicate');
    }
    go(filtered_item_url('detail', $id));
}

/* ---------- Match dismissal ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'match_dismiss' && $id > 0) {
    require_login();
    require_csrf();
    $sourceId = (int) ($_POST['item_id'] ?? 0);
    if (dismiss_item_match($id, (int) current_user()['user_id'])) {
        $_SESSION['flash_notice'] = t('match_dismissed');
    }
    go($sourceId > 0 ? filtered_item_url('detail', $sourceId) . '#matches' : item_url('matches'));
}

/* ---------- Message read receipts ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'message_read' && $id > 0) {
    require_login();
    require_csrf();
    $target = get_item($id);
    $uid = (int) current_user()['user_id'];
    if ($target) {
        $participant = (int) $target['user_id'] === $uid;
        if (!$participant) {
            $check = db()->prepare('SELECT 1 FROM MESSAGES WHERE item_id = :id AND sender_id = :uid LIMIT 1');
            $check->execute(['id' => $id, 'uid' => $uid]);
            $participant = $check->fetchColumn() !== false;
        }
        if ($participant) mark_messages_read_for_item($id, $uid);
    }
    go(item_url('messages'));
}

/* ---------- Profile: avatar & email verification ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'profile_avatar') {
    require_login();
    require_csrf();
    $uid = (int) current_user()['user_id'];
    if (isset($_POST['remove_avatar'])) {
        remove_user_avatar($uid);
        $_SESSION['user']['avatar'] = null;
        $_SESSION['flash_notice'] = t('avatar_removed');
    } else {
        $result = update_user_avatar($uid, $_FILES['avatar'] ?? []);
        if ($result['ok']) {
            $_SESSION['user']['avatar'] = $result['avatar'];
            $_SESSION['flash_notice'] = t('avatar_saved');
        } else {
            $_SESSION['flash_error'] = t($result['error'] ?? 'image_invalid');
        }
    }
    go(item_url('profile'));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'verification_link') {
    require_login();
    require_csrf();
    create_verification_token((int) current_user()['user_id']);
    $_SESSION['flash_notice'] = t('verification_link_ready');
    go(item_url('profile'));
}

/* ---------- Notifications ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'notification_read' && $id > 0) {
    require_login();
    require_csrf();
    mark_notification_read($id, (int) current_user()['user_id']);
    go(item_url('notifications'));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'notification_read_all') {
    require_login();
    require_csrf();
    mark_all_notifications_read((int) current_user()['user_id']);
    $_SESSION['flash_notice'] = t('notifications_marked_read');
    go(item_url('notifications'));
}

/* ---------- Image deletion ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'image_delete' && $id > 0) {
    require_login();
    require_csrf();
    $target = get_item($id);
    $imageId = (int) ($_POST['image_id'] ?? 0);
    if ($target && can_manage_item($target) && $imageId > 0) {
        if (delete_item_image($imageId, $id)) $_SESSION['flash_notice'] = t('image_removed');
    }
    go(item_url('edit', $id));
}

/* ---------- Delete / status ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'delete' && $id > 0) {
    require_login();
    require_csrf();
    $target = get_item($id);
    if ($target && can_manage_item($target)) {
        delete_reads_for_item($id);
        db()->prepare('DELETE FROM MESSAGES WHERE item_id = :id')->execute(['id' => $id]);
        db()->prepare('DELETE FROM ITEM_MATCHES WHERE lost_item_id = :id1 OR found_item_id = :id2')->execute(['id1' => $id, 'id2' => $id]);
        delete_images_for_item($id);
        delete_trust_for_item($id);
        delete_status_history_for_item($id);
        delete_notifications_for_item($id);
        db()->prepare('DELETE FROM ITEMS WHERE item_id = :id')->execute(['id' => $id]);
    }
    go(is_admin() ? item_url('admin', 0, ['section' => 'items']) : item_url('my_items'));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'returned' && $id > 0) {
    require_login();
    require_csrf();
    $_SESSION['flash_error'] = t('direct_return_blocked');
    go(item_url('detail', $id));
}

/* ---------- Ownership claim review & handover ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'claim_review' && $id > 0) {
    require_login();
    require_csrf();
    $decision = (string) ($_POST['decision'] ?? '');
    $result = review_claim($id, $decision, (int) current_user()['user_id']);
    $_SESSION[$result['ok'] ? 'flash_notice' : 'flash_error'] = t($result['ok']
        ? ($decision === 'approved' ? 'claim_approved_notice' : 'claim_rejected_notice')
        : ($result['error'] ?? 'invalid_action'));
    $targetId = (int) ($_POST['item_id'] ?? 0);
    go($targetId > 0 ? filtered_item_url('detail', $targetId) : item_url('home'));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'handover_confirm' && $id > 0) {
    require_login();
    require_csrf();
    $code = (string) ($_POST['handover_code'] ?? '');
    $result = confirm_handover($id, (int) current_user()['user_id'], $code);
    $_SESSION[$result['ok'] ? 'flash_notice' : 'flash_error'] = t($result['ok']
        ? 'handover_confirmed_notice'
        : ($result['error'] ?? 'invalid_action'));
    go(item_url('detail', $id));
}

/* ---------- Admin actions ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'admin_delete_user' && $id > 0) {
    require_admin();
    require_csrf();
    if ($id === (int) current_user()['user_id']) {
        $_SESSION['flash_error'] = t('cannot_delete_self');
        go(item_url('admin', 0, ['section' => 'users']));
    }
    // delete user's messages and items (and messages on their items)
    $itemIds = db()->prepare('SELECT item_id FROM ITEMS WHERE user_id = :id');
    $itemIds->execute(['id' => $id]);
    foreach ($itemIds->fetchAll() as $r) {
        db()->prepare('DELETE FROM MESSAGES WHERE item_id = :iid')->execute(['iid' => $r['item_id']]);
    }
    db()->prepare('DELETE FROM MESSAGES WHERE sender_id = :id')->execute(['id' => $id]);
    delete_reads_for_user($id);
    db()->prepare('DELETE FROM ITEM_MATCHES WHERE lost_item_id IN (SELECT item_id FROM ITEMS WHERE user_id = :id)
        OR found_item_id IN (SELECT item_id FROM ITEMS WHERE user_id = :id2)')->execute(['id' => $id, 'id2' => $id]);
    delete_notifications_for_user($id);
    delete_images_for_user($id);
    delete_trust_for_user($id);
    db()->prepare('DELETE FROM ITEMS WHERE user_id = :id')->execute(['id' => $id]);
    $avatarStmt = db()->prepare('SELECT avatar FROM USERS WHERE user_id = :id');
    $avatarStmt->execute(['id' => $id]);
    $oldAvatar = $avatarStmt->fetchColumn();
    db()->prepare('DELETE FROM USERS WHERE user_id = :id')->execute(['id' => $id]);
    if (is_string($oldAvatar) && $oldAvatar !== '') delete_orphan_avatar($oldAvatar);
    go(item_url('admin', 0, ['section' => 'users']));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'admin_set_role' && $id > 0) {
    require_admin();
    require_csrf();
    $roleRaw = (string) ($_POST['role'] ?? '');
    $role = one_of($roleRaw, ['admin', 'user']) ? $roleRaw : 'user';
    if ($id !== (int) current_user()['user_id']) {
        db()->prepare('UPDATE USERS SET role = :role WHERE user_id = :id')->execute(['role' => $role, 'id' => $id]);
    }
    go(item_url('admin', 0, ['section' => 'users']));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'admin_delete_message' && $id > 0) {
    require_admin();
    require_csrf();
    delete_reads_for_message($id);
    db()->prepare('DELETE FROM MESSAGES WHERE message_id = :id')->execute(['id' => $id]);
    go(item_url('admin', 0, ['section' => 'messages']));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'admin_report_status' && $id > 0) {
    require_admin();
    require_csrf();
    $status = (string) ($_POST['status'] ?? '');
    if (update_report_status($id, $status)) $_SESSION['flash_notice'] = t('status_updated');
    go(item_url('admin', 0, ['section' => 'reports']));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'admin_claim_status' && $id > 0) {
    require_admin();
    require_csrf();
    $status = (string) ($_POST['status'] ?? '');
    if (update_claim_status($id, $status, (int) current_user()['user_id'])) $_SESSION['flash_notice'] = t('status_updated');
    go(item_url('admin', 0, ['section' => 'claims']));
}

/* ---------- Data ---------- */
$counts = get_counts();
$items = [];
$messages = [];
$matches = [];
$typeFilter = (string) ($_GET['type'] ?? '');
if (!in_array($typeFilter, ['lost', 'found'], true)) $typeFilter = '';
$q = clean_input($_GET['q'] ?? '');
if (chars($q) > 100) $q = mb_substr($q, 0, 100);
$categoryFilter = (int) ($_GET['category_id'] ?? 0);
$locationFilter = clean_input($_GET['location'] ?? '');
if (chars($locationFilter) > 100) $locationFilter = mb_substr($locationFilter, 0, 100);
$brandFilter = clean_input($_GET['brand'] ?? '');
if (chars($brandFilter) > 80) $brandFilter = mb_substr($brandFilter, 0, 80);
$colorFilter = clean_input($_GET['color'] ?? '');
if (chars($colorFilter) > 60) $colorFilter = mb_substr($colorFilter, 0, 60);
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 9;
$totalPages = 1;
$totalRows = 0;
$dateFromRaw = clean_input($_GET['date_from'] ?? '');
$dateToRaw = clean_input($_GET['date_to'] ?? '');
$dateFrom = valid_date($dateFromRaw, true) ? $dateFromRaw : '';
$dateTo = valid_date($dateToRaw, true) ? $dateToRaw : '';
$dateRangeError = ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) ? t('date_range_error') : '';
if ($dateRangeError !== '') { $dateFrom = ''; $dateTo = ''; }
$statusRaw = (string) ($_GET['status'] ?? '');
$statusFilter = in_array($statusRaw, ['active', 'pending_handover', 'returned'], true) ? $statusRaw : '';
$sortRaw = (string) ($_GET['sort'] ?? '');
$sort = in_array($sortRaw, ['newest', 'oldest', 'relevance'], true) ? $sortRaw : 'newest';
$categories = categories();
$resultCount = 0;
$myCounts = ['total' => 0, 'lost' => 0, 'found' => 0, 'returned' => 0, 'messages' => 0];
$dashboardActivity = [];
$myMatchCount = is_logged_in() ? match_count_for_user((int) current_user()['user_id']) : 0;
$myUnreadCount = is_logged_in() ? unread_notification_count((int) current_user()['user_id']) : 0;
$notifications = [];
$itemImages = [];
$conversations = [];
$myClaims = [];
$adminReports = [];
$adminClaims = [];
$myClaimForItem = false;
$itemClaims = [];
$statusHistory = [];
$messageReceipts = [];
$profileUser = null;
$profileReputation = [];
$profileActivity = [];
$profileVerificationUrl = '';
$reporterReputation = [];
$imageMatchStatus = image_matching_status();
$visualSuggestions = [];
$myUnreadMessages = is_logged_in() ? unread_messages_for_user((int) current_user()['user_id']) : 0;

if ($action === 'notifications') {
    require_login();
    $notifications = notifications_for_user((int) current_user()['user_id'], 40);
}
if ($action === 'messages') {
    require_login();
    $conversations = conversations_for_user((int) current_user()['user_id'], 50);
}

if (in_array($action, ['home', 'list', 'my_items', 'dashboard', 'admin'], true)) {
    $fromSql = ' FROM ITEMS i
            JOIN CATEGORIES c ON c.category_id = i.category_id
            JOIN USERS u ON u.user_id = i.user_id';
    $whereSql = ' WHERE 1=1';
    $params = [];
    $paramIdx = 0;

    if (in_array($action, ['my_items', 'dashboard'], true)) {
        require_login();
        $whereSql .= ' AND i.user_id = :uid';
        $params['uid'] = (int) current_user()['user_id'];
    }
    if ($typeFilter !== '') {
        $whereSql .= ' AND i.type = :type';
        $params['type'] = $typeFilter;
    }
    if ($categoryFilter > 0) {
        $whereSql .= ' AND i.category_id = :category_id';
        $params['category_id'] = $categoryFilter;
    }

    $qTokens = search_tokens($q);
    if ($q !== '') {
        if ($qTokens) {
            foreach ($qTokens as $token) {
                $p1 = like_token($token, $params, $paramIdx);
                $p2 = like_token($token, $params, $paramIdx);
                $p3 = like_token($token, $params, $paramIdx);
                $p4 = like_token($token, $params, $paramIdx);
                $whereSql .= " AND (i.search_norm LIKE {$p1} ESCAPE '!' OR i.title_norm LIKE {$p2} ESCAPE '!' OR i.desc_norm LIKE {$p3} ESCAPE '!' OR u.full_name LIKE {$p4} ESCAPE '!')";
            }
        } else {
            $p1 = like_token(search_normalize($q), $params, $paramIdx);
            $p2 = like_token($q, $params, $paramIdx);
            $whereSql .= " AND (i.search_norm LIKE {$p1} ESCAPE '!' OR u.full_name LIKE {$p2} ESCAPE '!')";
        }
    }
    foreach ([['location', $locationFilter, 'i.location'], ['brand', $brandFilter, 'i.brand'], ['color', $colorFilter, 'i.color']] as [$fieldName, $filterValue, $column]) {
        $filterTokens = search_tokens($filterValue);
        if ($filterTokens) {
            foreach ($filterTokens as $token) {
                $p = like_token($token, $params, $paramIdx);
                $whereSql .= " AND {$column} LIKE {$p} ESCAPE '!'";
            }
        } elseif ($filterValue !== '') {
            $p = like_token($filterValue, $params, $paramIdx);
            $whereSql .= " AND {$column} LIKE {$p} ESCAPE '!'";
        }
    }
    if ($dateFrom !== '') {
        $whereSql .= ' AND i.item_date >= :date_from';
        $params['date_from'] = $dateFrom;
    }
    if ($dateTo !== '') {
        $whereSql .= ' AND i.item_date <= :date_to';
        $params['date_to'] = $dateTo;
    }
    if ($statusFilter !== '') {
        $whereSql .= ' AND i.status = :status';
        $params['status'] = $statusFilter;
    }

    $paginated = in_array($action, ['list', 'my_items'], true);
    if ($paginated) {
        $countStmt = db()->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
        $countStmt->execute($params);
        $totalRows = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($totalRows / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;
    }

    $orderSql = ' ORDER BY i.item_date DESC, i.item_id DESC';
    if ($sort === 'relevance' && $qTokens) {
        $scoreSql = '';
        foreach ($qTokens as $token) {
            $pt = like_token($token, $params, $paramIdx);
            $pd = like_token($token, $params, $paramIdx);
            $pl = like_token($token, $params, $paramIdx);
            $pb = like_token($token, $params, $paramIdx);
            $pc = like_token($token, $params, $paramIdx);
            $scoreSql .= " + (CASE WHEN i.title_norm LIKE {$pt} ESCAPE '!' THEN 8 ELSE 0 END)"
                . " + (CASE WHEN i.brand LIKE {$pb} ESCAPE '!' OR i.color LIKE {$pc} ESCAPE '!' THEN 5 ELSE 0 END)"
                . " + (CASE WHEN i.location LIKE {$pl} ESCAPE '!' THEN 4 ELSE 0 END)"
                . " + (CASE WHEN i.desc_norm LIKE {$pd} ESCAPE '!' THEN 2 ELSE 0 END)";
        }
        $orderSql = " ORDER BY (0{$scoreSql}) DESC, i.item_date DESC, i.item_id DESC";
    } elseif ($sort === 'oldest') {
        $orderSql = ' ORDER BY i.item_date ASC, i.item_id ASC';
    }

    $sql = "SELECT i.*, c.name AS category_name, u.full_name, u.email, u.avatar, u.email_verified,
            (SELECT ii.file_name FROM ITEM_IMAGES ii WHERE ii.item_id = i.item_id
             ORDER BY ii.sort_order ASC, ii.image_id ASC LIMIT 1) AS cover_image"
        . $fromSql . $whereSql . $orderSql;
    if ($action === 'home') {
        $sql .= ' LIMIT 6';
    } elseif ($paginated) {
        $sql .= ' LIMIT ' . $perPage . ' OFFSET ' . $offset;
    }
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll();
    $resultCount = $paginated ? $totalRows : count($items);
}

if ($action === 'dashboard') {
    require_login();
    $uid = (int) current_user()['user_id'];

    $stmt = db()->prepare('SELECT type, status, COUNT(*) n FROM ITEMS WHERE user_id = :uid GROUP BY type, status');
    $stmt->execute(['uid' => $uid]);
    foreach ($stmt->fetchAll() as $row) {
        $n = (int) $row['n'];
        $myCounts['total'] += $n;
        if (isset($myCounts[$row['type']])) $myCounts[$row['type']] += $n;
        if ($row['status'] === 'returned') $myCounts['returned'] += $n;
    }

    $stmt = db()->prepare('SELECT COUNT(DISTINCT m.message_id)
        FROM MESSAGES m JOIN ITEMS i ON i.item_id = m.item_id
        WHERE i.user_id = :owner OR m.sender_id = :sender');
    $stmt->execute(['owner' => $uid, 'sender' => $uid]);
    $myCounts['messages'] = (int) $stmt->fetchColumn();

    $stmt = db()->prepare("SELECT a.* FROM (
        SELECT m.created_at, 'message' AS kind, i.title AS item_title,
               m.content AS snippet, u.full_name AS person, i.item_id
        FROM MESSAGES m
        JOIN ITEMS i ON i.item_id = m.item_id
        JOIN USERS u ON u.user_id = m.sender_id
        WHERE i.user_id = :owner OR m.sender_id = :sender
        UNION ALL
        SELECT i.created_at, 'report' AS kind, i.title AS item_title,
               i.description AS snippet, u.full_name AS person, i.item_id
        FROM ITEMS i
        JOIN USERS u ON u.user_id = i.user_id
        WHERE i.user_id = :owner2
    ) a ORDER BY a.created_at DESC LIMIT 8");
    $stmt->execute(['owner' => $uid, 'sender' => $uid, 'owner2' => $uid]);
    $dashboardActivity = $stmt->fetchAll();
    $myClaims = claims_for_user($uid);
}

if ($action === 'profile') {
    require_login();
    $uid = (int) current_user()['user_id'];
    $profileUser = find_user_by_id($uid);
    $profileReputation = reputation_for_user($uid);
    $profileActivity = user_activity_for_user($uid, 12);
    if ($profileUser && empty($profileUser['email_verified']) && !empty($profileUser['verification_token'])) {
        $profileVerificationUrl = item_url('verify_email', 0, ['token' => (string) $profileUser['verification_token']]);
    }
}

if ($action === 'detail' && $item) {
    $stmt = db()->prepare('SELECT m.*, u.full_name, u.email, u.avatar, u.email_verified
        FROM MESSAGES m JOIN USERS u ON u.user_id = m.sender_id
        WHERE m.item_id = :id ORDER BY m.message_id ASC');
    $stmt->execute(['id' => $id]);
    $messages = $stmt->fetchAll();
    foreach ($messages as $msg) {
        $messageReceipts[(int) $msg['message_id']] = read_count_for_message((int) $msg['message_id']);
    }
    if (isset($_GET['sent'])) $notice = t('message_sent');
    if (is_logged_in()) {
        $uid = (int) current_user()['user_id'];
        if ((int) $item['user_id'] === $uid || (!empty($messages) && in_array($uid, array_map(static fn($m) => (int) $m['sender_id'], $messages), true))) {
            mark_messages_read_for_item($id, $uid);
            $myUnreadMessages = unread_messages_for_user($uid);
        }
    }
}

if ($action === 'detail' && $item) {
    $reporterReputation = reputation_for_user((int) $item['user_id']);
    $visualSuggestions = find_image_similarities($id);
    $matches = matches_for_item($id, 6);
    $itemImages = images_for_item($id);
    $itemClaims = claims_for_item($id);
    $statusHistory = item_status_history($id);
    if (is_logged_in()) {
        $myClaimForItem = claim_for_user_and_item($id, (int) current_user()['user_id']);
    }
}

if ($action === 'matches') {
    require_login();
    $uid = (int) current_user()['user_id'];
    $matches = matches_for_user($uid, 50);
    foreach ($matches as &$match) {
        $ownsLost = (int) ($match['lost_owner'] ?? 0) === $uid;
        $match['other_id'] = $ownsLost ? (int) $match['found_item_id'] : (int) $match['lost_item_id'];
        $match['other_title'] = $ownsLost ? $match['found_title'] : $match['lost_title'];
        $match['other_type'] = $ownsLost ? $match['found_type'] : $match['lost_type'];
        $match['other_location'] = $ownsLost ? $match['found_location'] : $match['lost_location'];
        $match['other_date'] = $ownsLost ? $match['found_date'] : $match['lost_date'];
        $match['source_id'] = $ownsLost ? (int) $match['lost_item_id'] : (int) $match['found_item_id'];
    }
    unset($match);
}

/* ---------- Interactive map data (Leaflet + OSM, no paid API) ---------- */
$mapArea = clean_input($_GET['map_area'] ?? '');
if (chars($mapArea) > 120) $mapArea = mb_substr($mapArea, 0, 120);
$mapRadius = (int) ($_GET['radius'] ?? 0);
if (!in_array($mapRadius, [0, 2, 5, 10, 25, 50], true)) $mapRadius = 0;
$mapMarkers = [];
$mapNoCoords = [];
$mapCenter = [36.8065, 10.1815];
$mapBounds = null;
$mapAreaOptions = [];

if ($action === 'map') {
    $needsLeaflet = true;
    $gazetteer = location_gazetteer();
    $mapAreaOptions = db()->query("SELECT DISTINCT location FROM ITEMS
        WHERE latitude IS NOT NULL AND longitude IS NOT NULL AND status <> 'returned'
        ORDER BY location")->fetchAll(PDO::FETCH_COLUMN);
    $mapAreaOptions = array_values(array_unique(array_merge($mapAreaOptions, array_keys($gazetteer))));
    sort($mapAreaOptions, SORT_STRING);

    $mapCenterCoords = null;
    if ($mapArea !== '') {
        $mapCenterCoords = guess_coordinates($mapArea);
        if (!$mapCenterCoords) {
            $areaStmt = db()->prepare('SELECT latitude, longitude FROM ITEMS
                WHERE location = :loc AND latitude IS NOT NULL AND longitude IS NOT NULL LIMIT 1');
            $areaStmt->execute(['loc' => $mapArea]);
            $areaRow = $areaStmt->fetch();
            if ($areaRow) $mapCenterCoords = [(float) $areaRow['latitude'], (float) $areaRow['longitude']];
        }
    }
    if ($mapCenterCoords) $mapCenter = $mapCenterCoords;

    $mapParams = [];
    $mapIdx = 0;
    $mapWhere = " WHERE i.status <> 'returned'";
    if ($typeFilter !== '') { $mapWhere .= ' AND i.type = :mtype'; $mapParams['mtype'] = $typeFilter; }
    if ($categoryFilter > 0) { $mapWhere .= ' AND i.category_id = :mcat'; $mapParams['mcat'] = $categoryFilter; }
    foreach ([['location', $locationFilter, 'i.location'], ['q', $q, 'i.search_norm']] as [$fieldName, $value, $column]) {
        $tokens = $fieldName === 'q' ? search_tokens($value) : search_tokens($value);
        if ($tokens) {
            foreach ($tokens as $token) {
                $p = like_token($token, $mapParams, $mapIdx);
                $mapWhere .= " AND {$column} LIKE {$p} ESCAPE '!'";
            }
        } elseif ($value !== '') {
            $p = like_token(search_normalize($value), $mapParams, $mapIdx);
            $mapWhere .= " AND {$column} LIKE {$p} ESCAPE '!'";
        }
    }
    if ($q !== '' && search_tokens($q)) {
        $pName = like_token($q, $mapParams, $mapIdx);
        $mapWhere .= " AND (u.full_name LIKE {$pName} ESCAPE '!' OR i.title LIKE {$pName} ESCAPE '!')";
    }

    $mapSql = 'SELECT i.*, c.name AS category_name FROM ITEMS i
        JOIN CATEGORIES c ON c.category_id = i.category_id
        JOIN USERS u ON u.user_id = i.user_id';
    $geoRows = db()->prepare($mapSql . $mapWhere . ' AND i.latitude IS NOT NULL AND i.longitude IS NOT NULL
        ORDER BY i.item_date DESC, i.item_id DESC');
    $geoRows->execute($mapParams);
    $minLat = 90.0; $maxLat = -90.0; $minLng = 180.0; $maxLng = -180.0;
    foreach ($geoRows->fetchAll() as $row) {
        $la = (float) $row['latitude'];
        $lo = (float) $row['longitude'];
        if ($mapCenterCoords && $mapRadius > 0 && haversine_km($mapCenter[0], $mapCenter[1], $la, $lo) > $mapRadius) continue;
        $minLat = min($minLat, $la); $maxLat = max($maxLat, $la);
        $minLng = min($minLng, $lo); $maxLng = max($maxLng, $lo);
        $mapMarkers[] = [
            'id' => (int) $row['item_id'],
            'title' => (string) $row['title'],
            'type' => (string) $row['type'],
            'typeLabel' => t((string) $row['type']),
            'typeShort' => t((string) $row['type'] === 'lost' ? 'pin_lost' : 'pin_found'),
            'location' => (string) $row['location'],
            'item_date' => (string) $row['item_date'],
            'status' => (string) $row['status'],
            'lat' => $la,
            'lng' => $lo,
            'url' => item_url('detail', (int) $row['item_id']),
        ];
    }
    if (!$mapCenterCoords && $mapMarkers) {
        $mapCenter = [$mapMarkers[0]['lat'], $mapMarkers[0]['lng']];
        if (count($mapMarkers) > 1) {
            $mapBounds = [[$minLat, $minLng], [$maxLat, $maxLng]];
        }
    }

    $noCoordStmt = db()->prepare($mapSql . $mapWhere . ' AND (i.latitude IS NULL OR i.longitude IS NULL)
        ORDER BY i.item_date DESC, i.item_id DESC LIMIT 30');
    $noCoordStmt->execute($mapParams);
    $mapNoCoords = $noCoordStmt->fetchAll();

    $mapConfig = [
        'markers' => $mapMarkers,
        'center' => $mapCenter,
        'bounds' => $mapBounds,
        'radiusKm' => ($mapCenterCoords ? $mapRadius : 0),
        'viewLabel' => t('view_item'),
        'geoErrorLabel' => t('map_geo_error'),
        'gazetteer' => array_combine(
            array_map(static fn($k) => search_normalize((string) $k), array_keys($gazetteer)),
            array_values($gazetteer)
        ),
    ];
}
if (in_array($action, ['create', 'edit', 'detail'], true)) {
    $needsLeaflet = true;
    $gazetteer = location_gazetteer();
    $mapConfig = [
        'center' => [36.8065, 10.1815],
        'gazetteer' => array_combine(
            array_map(static fn($k) => search_normalize((string) $k), array_keys($gazetteer)),
            array_values($gazetteer)
        ),
    ];
}

$formValues = $_POST;
if ($action === 'edit' && $item) {
    $itemImages = images_for_item((int) $item['item_id']);
}
if ($action === 'edit' && $item && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $formValues = $item;
}
if ($action === 'create' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $preset = (string) ($_GET['type'] ?? '');
    if (in_array($preset, ['lost', 'found'], true)) $formValues['type'] = $preset;
    $formValues['item_date'] = date('Y-m-d');
    $formValues['contact'] = current_user()['email'] ?? '';
}


function page_start(string $title): void
{
    global $lang, $dir, $action, $myMatchCount, $myUnreadCount, $myUnreadMessages, $needsLeaflet;
    $isDark = ($_COOKIE['theme'] ?? '') === 'dark';
    $u = current_user();
    ?>
<!doctype html>
<html lang="<?= h($lang) ?>" dir="<?= h($dir) ?>" data-theme="<?= $isDark ? 'dark' : 'light' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> - <?= h(t('app_name')) ?></title>
    <link rel="icon" type="image/png" href="assets/mybledi.png">
    <script>
      (function () {
        var saved = localStorage.getItem('theme');
        if (saved === 'dark' || saved === 'light') document.documentElement.dataset.theme = saved;
      })();
    </script>
    <link rel="stylesheet" href="assets/style.css?v=15">
    <?php if ($needsLeaflet): ?><link rel="stylesheet" href="assets/vendor/leaflet/leaflet.css">
    <?php endif; ?>
</head>
<body>
<header class="site-header">
  <div class="topbar">
    <a class="brand" href="<?= h(item_url('home')) ?>">
        <img class="brand-logo" src="assets/mybledi.png" alt="mybledi logo">
        <span class="brand-text">
            <strong><?= h(t('brand')) ?></strong>
            <small><?= h(t('slogan')) ?></small>
        </span>
    </a>

    <button class="menu-toggle" id="menuToggle" type="button" aria-label="<?= h(t('menu')) ?>" aria-controls="navWrap" aria-expanded="false">&#9776;</button>

    <div class="nav-wrap" id="navWrap">
      <nav class="main-nav" aria-label="<?= h(t('main_navigation')) ?>">
        <a href="<?= h(item_url('home')) ?>"<?= $action === 'home' ? ' class="active"' : '' ?>><?= h(t('home')) ?></a>
        <?php if ($u): ?>
          <a href="<?= h(item_url('dashboard')) ?>"<?= $action === 'dashboard' ? ' class="active"' : '' ?>><?= h(t('dashboard')) ?></a>
          <a href="<?= h(item_url('matches')) ?>"<?= $action === 'matches' ? ' class="active"' : '' ?>><?= h(t('suggested_matches')) ?><?= $myMatchCount > 0 ? ' <span class="nav-count">' . (int) $myMatchCount . '</span>' : '' ?></a>
          <a href="<?= h(item_url('messages')) ?>"<?= $action === 'messages' ? ' class="active"' : '' ?>><?= h(t('messages')) ?><?= $myUnreadMessages > 0 ? ' <span class="nav-count">' . (int) $myUnreadMessages . '</span>' : '' ?></a>
        <?php endif; ?>
        <a href="<?= h(item_url('list')) ?>"<?= $action === 'list' ? ' class="active"' : '' ?>><?= h(t('browse_items')) ?></a>
        <a href="<?= h(item_url('map')) ?>"<?= $action === 'map' ? ' class="active"' : '' ?>><?= h(t('map')) ?></a>
        <a href="<?= h(item_url('create', 0, ['type' => 'lost'])) ?>"<?= ($action === 'create' && (($_GET['type'] ?? '') === 'lost')) ? ' class="active"' : '' ?>><?= h(t('report_lost')) ?></a>
        <a href="<?= h(item_url('create', 0, ['type' => 'found'])) ?>"<?= ($action === 'create' && (($_GET['type'] ?? '') === 'found')) ? ' class="active"' : '' ?>><?= h(t('report_found')) ?></a>
        <?php if ($u): ?>
          <a href="<?= h(item_url('my_items')) ?>"<?= $action === 'my_items' ? ' class="active"' : '' ?>><?= h(t('my_items')) ?></a>
          <?php if (($u['role'] ?? '') === 'admin'): ?>
            <a href="<?= h(item_url('admin')) ?>"<?= $action === 'admin' ? ' class="active"' : '' ?>><?= h(t('backoffice')) ?></a>
          <?php endif; ?>
        <?php endif; ?>
      </nav>

      <div class="controls">
        <div class="lang-switch" aria-label="<?= h(t('language')) ?>">
            <a class="<?= $lang === 'en' ? 'active' : '' ?>" href="<?= h(lang_url('en')) ?>">EN</a>
            <a class="<?= $lang === 'fr' ? 'active' : '' ?>" href="<?= h(lang_url('fr')) ?>">FR</a>
            <a class="<?= $lang === 'ar' ? 'active' : '' ?>" href="<?= h(lang_url('ar')) ?>">&#1593;&#1585;&#1576;&#1610;</a>
        </div>
        <button type="button" class="theme-toggle" id="themeToggle" aria-pressed="<?= $isDark ? 'true' : 'false' ?>"
            data-dark="<?= h(t('dark_mode')) ?>" data-light="<?= h(t('light_mode')) ?>">
            <?= $isDark ? h(t('light_mode')) : h(t('dark_mode')) ?>
        </button>
        <?php if ($u): ?>
          <a class="notification-bell<?= $action === 'notifications' ? ' active' : '' ?>" href="<?= h(item_url('notifications')) ?>"
             aria-label="<?= h(t('notifications')) ?> <?= (int) $myUnreadCount ?>"
             title="<?= h(t('notifications')) ?>">&#128276;<?= $myUnreadCount > 0 ? ' <span class="notification-count">' . (int) $myUnreadCount . '</span>' : '' ?></a>
          <a class="user-chip<?= $action === 'profile' ? ' active' : '' ?>" href="<?= h(item_url('profile')) ?>" title="<?= h(t('profile')) ?>">
            <?= avatar_html($u, 'avatar avatar-sm') ?>
            <span><?= h($u['full_name']) ?></span>
            <?= verified_badge($u) ?>
          </a>
          <a class="btn-small btn-outline" href="<?= h(item_url('logout')) ?>"><?= h(t('logout')) ?></a>
        <?php else: ?>
          <a class="link-muted" href="<?= h(item_url('login')) ?>"><?= h(t('login')) ?></a>
          <a class="btn-small" href="<?= h(item_url('register')) ?>"><?= h(t('register')) ?></a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</header>
<main class="page-main">
<?php
}

function page_end(): void
{
    global $needsLeaflet, $mapConfig;
    ?>
</main>
<footer class="site-footer">
  <div class="footer-inner">
    <div>
      <div class="footer-brand"><?= h(t('brand')) ?></div>
      <p><?= h(t('slogan')) ?></p>
    </div>
    <div>
      <p><?= h(t('footer')) ?></p>
      <p class="muted">&copy; <?= date('Y') ?> <?= h(t('app_name')) ?></p>
    </div>
  </div>
</footer>
<div class="lightbox" id="lightbox" hidden role="dialog" aria-modal="true" aria-label="<?= h(t('view_photo')) ?>">
  <button type="button" class="lightbox-close" aria-label="<?= h(t('close')) ?>">&times;</button>
  <img class="lightbox-image" alt="">
</div>
<script src="assets/app.js?v=6"></script>
<?php if ($needsLeaflet): ?>
<script>window.MAP_CONFIG = <?= json_encode($mapConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<script src="assets/vendor/leaflet/leaflet.js"></script>
<script src="assets/map.js?v=1"></script>
<?php endif; ?>
</body>
</html>
<?php
}

function render_pagination(int $page, int $totalPages, string $action = 'list'): void
{
    if ($totalPages <= 1) return;
    $start = max(1, min($page - 2, $totalPages - 4));
    $end = min($totalPages, $start + 4);
    ?>
    <nav class="pagination" aria-label="<?= h(t('pagination')) ?>">
      <a class="page-link<?= $page <= 1 ? ' disabled' : '' ?>" href="<?= h(pagination_url(max(1, $page - 1), $action)) ?>"><?= h(t('prev_page')) ?></a>
      <?php for ($p = $start; $p <= $end; $p++): ?>
        <a class="page-link<?= $p === $page ? ' active' : '' ?>" href="<?= h(pagination_url($p, $action)) ?>" <?= $p === $page ? 'aria-current="page"' : '' ?>><?= $p ?></a>
      <?php endfor; ?>
      <a class="page-link<?= $page >= $totalPages ? ' disabled' : '' ?>" href="<?= h(pagination_url(min($totalPages, $page + 1), $action)) ?>"><?= h(t('next_page')) ?></a>
    </nav>
    <?php
}

function render_item_card(array $row, bool $showManage = false): void
{
    $u = current_user();
    $canManage = $showManage && $u && (is_admin() || (int)$u['user_id'] === (int)$row['user_id']);
    ?>
    <article class="item-card">
      <div class="card-top">
        <span class="badge <?= h($row['type']) ?>"><?= h(t($row['type'])) ?></span>
        <span class="status <?= h($row['status']) ?>"><?= h(t($row['status'])) ?></span>
      </div>
      <?php if (!empty($row['cover_image'])): ?>
        <a class="card-cover" href="<?= h(filtered_item_url('detail', (int) $row['item_id'])) ?>">
          <img src="<?= h(image_url((string) $row['cover_image'])) ?>" alt="<?= h($row['title']) ?>" loading="lazy">
        </a>
      <?php endif; ?>
      <p class="category-label"><?= h($row['category_name']) ?></p>
      <h3><a href="<?= h(filtered_item_url('detail', (int) $row['item_id'])) ?>"><?= h($row['title']) ?></a></h3>
      <p class="meta"><span>&#128205; <?= h($row['location']) ?></span> <span>&#128197; <?= h($row['item_date']) ?></span></p>
      <p class="desc"><?= h(mb_strimwidth((string) $row['description'], 0, 110, '...')) ?></p>
      <div class="card-bottom">
        <?= avatar_html($row, 'avatar avatar-sm') ?>
        <span class="contact-mini"><?= h(t('reporter')) ?>: <?= h($row['full_name']) ?> <?= verified_badge($row) ?></span>
      </div>
      <div class="actions">
        <a class="btn-small" href="<?= h(filtered_item_url('detail', (int) $row['item_id'])) ?>"><?= h(t('view')) ?></a>
        <?php if ($canManage): ?>
          <a class="link-muted" href="<?= h(item_url('edit', (int) $row['item_id'])) ?>"><?= h(t('edit')) ?></a>
          <?= post_action_form('delete', (int) $row['item_id'], 'delete', 'danger-link', [], 'confirm_delete') ?>
        <?php endif; ?>
      </div>
    </article>
    <?php
}

function render_match_card(array $match, int $sourceId): void
{
    $reasons = json_decode((string) ($match['reasons'] ?? '[]'), true);
    if (!is_array($reasons)) $reasons = [];
    $otherId = (int) ($match['other_id'] ?? 0);
    ?>
    <article class="match-card">
      <div class="card-top">
        <span class="match-score"><?= h(sprintf(t('match_score'), (int) $match['score'])) ?></span>
        <span class="rule-badge"><?= h(t('rule_based')) ?></span>
      </div>
      <p class="eyebrow"><?= h(t($match['other_type'] ?? 'item')) ?></p>
      <h3><a href="<?= h(filtered_item_url('detail', $otherId)) ?>"><?= h($match['other_title'] ?? '') ?></a></h3>
      <p class="meta">
        <span>&#128205; <?= h($match['other_location'] ?? '') ?></span>
        <span>&#128197; <?= h($match['other_date'] ?? '') ?></span>
      </p>
      <?php if ($reasons): ?>
        <ul class="match-reasons">
          <?php foreach ($reasons as $reason): ?>
            <li><?= h(tf((string) ($reason['key'] ?? ''), is_array($reason['args'] ?? null) ? $reason['args'] : [])) ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <div class="actions">
        <a class="btn-small" href="<?= h(filtered_item_url('detail', $otherId)) ?>"><?= h(t('view_item')) ?></a>
        <?php if ($sourceId > 0): ?>
          <?= post_action_form(
              'match_dismiss',
              (int) $match['match_id'],
              'not_a_match',
              'link-muted',
              ['item_id' => $sourceId],
              '',
              filter_params()
          ) ?>
        <?php endif; ?>
      </div>
    </article>
    <?php
}
?><?php
/* ---------- Views ---------- */
$flashError = flash('flash_error');
$flashNotice = flash('flash_notice');
if ($flashError && !$error) $error = $flashError;
if ($flashNotice && !$notice) $notice = $flashNotice;

if ($action === 'home') {
    page_start(t('home'));
    ?>
    <section class="hero">
      <div class="hero-inner">
        <div class="hero-copy">
          <p class="eyebrow"><?= h(t('brand')) ?> &bull; <?= h(t('slogan')) ?></p>
          <h1><?= h(t('hero_title')) ?></h1>
          <p class="hero-text"><?= h(t('hero_sub')) ?></p>
          <div class="hero-actions">
            <a class="btn" href="<?= h(item_url('create', 0, ['type' => 'lost'])) ?>"><?= h(t('report_lost')) ?></a>
            <a class="btn-secondary" href="<?= h(item_url('create', 0, ['type' => 'found'])) ?>"><?= h(t('report_found')) ?></a>
          </div>
        </div>
        <div class="hero-panel">
          <div class="hero-panel-card">
            <p class="panel-label"><?= h(t('quick_actions')) ?></p>
            <a class="panel-link" href="<?= h(item_url('list')) ?>"><span>&#128526;</span> <?= h(t('browse_items')) ?></a>
            <a class="panel-link" href="<?= h(item_url('create', 0, ['type' => 'lost'])) ?>"><span>&#128227;</span> <?= h(t('report_lost')) ?></a>
            <a class="panel-link" href="<?= h(item_url('create', 0, ['type' => 'found'])) ?>"><span>&#129053;</span> <?= h(t('report_found')) ?></a>
            <?php if (!is_logged_in()): ?>
              <a class="panel-link" href="<?= h(item_url('register')) ?>"><span>&#128100;</span> <?= h(t('register')) ?></a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>

    <section class="section">
      <?php if ($error): ?><div class="alert error" role="alert"><?= h($error) ?></div><?php endif; ?>
      <?php if ($notice): ?><div class="alert success" role="alert"><?= h($notice) ?></div><?php endif; ?>
      <div class="stats-grid">
        <div class="stat-card"><span class="stat-icon">&#128249;</span><div><strong><?= (int) $counts['total'] ?></strong><p><?= h(t('total')) ?></p></div></div>
        <div class="stat-card"><span class="stat-icon lost">!</span><div><strong><?= (int) $counts['lost'] ?></strong><p><?= h(t('total_lost')) ?></p></div></div>
        <div class="stat-card"><span class="stat-icon found">&#10003;</span><div><strong><?= (int) $counts['found'] ?></strong><p><?= h(t('total_found')) ?></p></div></div>
        <div class="stat-card"><span class="stat-icon returned">&#8634;</span><div><strong><?= (int) $counts['returned'] ?></strong><p><?= h(t('total_returned')) ?></p></div></div>
      </div>
    </section>

    <section class="section">
      <div class="section-head row-between">
        <div>
          <p class="eyebrow"><?= h(t('browse_items')) ?></p>
          <h2><?= h(t('latest_title')) ?></h2>
          <p class="muted"><?= h(t('latest_sub')) ?></p>
        </div>
        <a class="btn-secondary" href="<?= h(item_url('list')) ?>"><?= h(t('browse_items')) ?></a>
      </div>
      <form class="search-bar" method="get" action="index.php">
        <input type="hidden" name="action" value="list">
        <input type="text" name="q" value="<?= h($q) ?>" placeholder="<?= h(t('search_placeholder')) ?>">
        <select name="category_id">
          <option value="0"><?= h(t('all_categories')) ?></option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int) $cat['category_id'] ?>" <?= $categoryFilter === (int) $cat['category_id'] ? 'selected' : '' ?>><?= h($cat['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="type">
          <option value=""><?= h(t('all')) ?></option>
          <option value="lost" <?= $typeFilter === 'lost' ? 'selected' : '' ?>><?= h(t('lost')) ?></option>
          <option value="found" <?= $typeFilter === 'found' ? 'selected' : '' ?>><?= h(t('found')) ?></option>
        </select>
        <input type="text" name="brand" value="<?= h($brandFilter) ?>" placeholder="<?= h(t('item_brand')) ?>">
        <input type="text" name="color" value="<?= h($colorFilter) ?>" placeholder="<?= h(t('color')) ?>">
        <button class="btn" type="submit"><?= h(t('search')) ?></button>
      </form>
      <?php if (!$items): ?>
        <div class="empty"><p><?= h(t('no_items')) ?></p></div>
      <?php else: ?>
        <div class="cards-grid">
          <?php foreach ($items as $row) render_item_card($row); ?>
        </div>
      <?php endif; ?>
    </section>

    <section class="section">
      <div class="section-head">
        <p class="eyebrow"><?= h(t('app_name')) ?></p>
        <h2><?= h(t('how_title')) ?></h2>
      </div>
      <div class="steps-grid">
        <div class="step-card"><div class="step-num">1</div><h3><?= h(t('how_1')) ?></h3><p><?= h(t('how_1b')) ?></p></div>
        <div class="step-card"><div class="step-num">2</div><h3><?= h(t('how_2')) ?></h3><p><?= h(t('how_2b')) ?></p></div>
        <div class="step-card"><div class="step-num">3</div><h3><?= h(t('how_3')) ?></h3><p><?= h(t('how_3b')) ?></p></div>
      </div>
    </section>
    <?php
    page_end();

} elseif ($action === 'list') {
    page_start(t('browse_items'));
    ?>
    <section class="section page-intro">
      <p class="eyebrow"><?= h(t('app_name')) ?></p>
      <h1><?= h(t('browse_items')) ?></h1>
      <p class="muted"><?= h(t('latest_sub')) ?></p>
    </section>
    <section class="section">
      <?php if ($dateRangeError !== ''): ?>
        <div class="alert error" role="alert"><?= h($dateRangeError) ?></div>
      <?php endif; ?>
      <form class="search-bar extended" method="get" action="index.php">
        <input type="hidden" name="action" value="list">
        <label><span><?= h(t('search')) ?></span>
          <input type="search" name="q" value="<?= h($q) ?>" maxlength="100" placeholder="<?= h(t('search_placeholder')) ?>">
        </label>
        <label><span><?= h(t('category')) ?></span>
          <select name="category_id">
            <option value="0"><?= h(t('all_categories')) ?></option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int) $cat['category_id'] ?>" <?= $categoryFilter === (int) $cat['category_id'] ? 'selected' : '' ?>><?= h($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label><span><?= h(t('type')) ?></span>
          <select name="type">
            <option value=""><?= h(t('all')) ?></option>
            <option value="lost" <?= $typeFilter === 'lost' ? 'selected' : '' ?>><?= h(t('lost')) ?></option>
            <option value="found" <?= $typeFilter === 'found' ? 'selected' : '' ?>><?= h(t('found')) ?></option>
          </select>
        </label>
        <label><span><?= h(t('location_filter')) ?></span>
          <input type="search" name="location" value="<?= h($locationFilter) ?>" maxlength="100" placeholder="<?= h(t('location')) ?>">
        </label>
        <label><span><?= h(t('item_brand')) ?></span>
          <input type="search" name="brand" value="<?= h($brandFilter) ?>" maxlength="80" placeholder="<?= h(t('item_brand')) ?>">
        </label>
        <label><span><?= h(t('color')) ?></span>
          <input type="search" name="color" value="<?= h($colorFilter) ?>" maxlength="60" placeholder="<?= h(t('color')) ?>">
        </label>
        <label><span><?= h(t('date_from')) ?></span>
          <input type="date" name="date_from" value="<?= h($dateFromRaw) ?>">
        </label>
        <label><span><?= h(t('date_to')) ?></span>
          <input type="date" name="date_to" value="<?= h($dateToRaw) ?>">
        </label>
        <label><span><?= h(t('status_filter')) ?></span>
          <select name="status">
            <option value=""><?= h(t('all')) ?></option>
            <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>><?= h(t('active')) ?></option>
            <option value="pending_handover" <?= $statusFilter === 'pending_handover' ? 'selected' : '' ?>><?= h(t('pending_handover')) ?></option>
            <option value="returned" <?= $statusFilter === 'returned' ? 'selected' : '' ?>><?= h(t('returned')) ?></option>
          </select>
        </label>
        <label><span><?= h(t('sort')) ?></span>
          <select name="sort">
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>><?= h(t('sort_newest')) ?></option>
            <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>><?= h(t('sort_oldest')) ?></option>
            <option value="relevance" <?= $sort === 'relevance' ? 'selected' : '' ?>><?= h(t('sort_relevance')) ?></option>
          </select>
        </label>
        <div class="search-actions">
          <button class="btn" type="submit"><?= h(t('search')) ?></button>
          <a class="btn-secondary" href="<?= h(item_url('map', 0, ['q' => $q, 'type' => $typeFilter, 'category_id' => $categoryFilter, 'location' => $locationFilter])) ?>"><?= h(t('view_map')) ?></a>
          <a class="btn-secondary" href="<?= h(item_url('list')) ?>"><?= h(t('reset_filters')) ?></a>
        </div>
      </form>

      <div class="section-head results-bar">
        <span class="results-count"><?= sprintf(h(t('results_count')), $resultCount) ?></span>
        <?php if ($totalPages > 1): ?>
          <span class="muted"><?= sprintf(h(t('page_of')), $page, $totalPages) ?></span>
        <?php endif; ?>
      </div>
      <?php if (!$items): ?>
        <div class="empty"><p><?= h(t('no_items')) ?></p><a class="btn" href="<?= h(item_url('create')) ?>"><?= h(t('add_item')) ?></a></div>
      <?php else: ?>
        <div class="cards-grid">
          <?php foreach ($items as $row) render_item_card($row, true); ?>
        </div>
        <?php render_pagination($page, $totalPages, 'list'); ?>
      <?php endif; ?>
    </section>
    <?php
    page_end();

} elseif ($action === 'map') {
    page_start(t('map'));
    ?>
    <section class="section page-intro">
      <p class="eyebrow"><?= h(t('app_name')) ?> &bull; <?= h(t('brand')) ?></p>
      <h1><?= h(t('map')) ?></h1>
      <p class="muted"><?= h(t('map_sub')) ?></p>
    </section>
    <section class="section">
      <form class="search-bar extended map-filters" method="get" action="index.php">
        <input type="hidden" name="action" value="map">
        <label><span><?= h(t('search')) ?></span>
          <input type="search" name="q" value="<?= h($q) ?>" maxlength="100" placeholder="<?= h(t('search_placeholder')) ?>">
        </label>
        <label><span><?= h(t('type')) ?></span>
          <select name="type">
            <option value=""><?= h(t('all')) ?></option>
            <option value="lost" <?= $typeFilter === 'lost' ? 'selected' : '' ?>><?= h(t('lost')) ?></option>
            <option value="found" <?= $typeFilter === 'found' ? 'selected' : '' ?>><?= h(t('found')) ?></option>
          </select>
        </label>
        <label><span><?= h(t('location_filter')) ?></span>
          <input type="search" name="location" value="<?= h($locationFilter) ?>" maxlength="100" placeholder="<?= h(t('location')) ?>">
        </label>
        <label><span><?= h(t('map_area')) ?></span>
          <select name="map_area">
            <option value=""><?= h(t('all_areas')) ?></option>
            <?php foreach (array_slice($mapAreaOptions, 0, 60) as $area): ?>
              <option value="<?= h((string) $area) ?>" <?= $mapArea === (string) $area ? 'selected' : '' ?>><?= h((string) $area) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label><span><?= h(t('map_radius')) ?></span>
          <select name="radius">
            <option value="0"><?= h(t('all_distances')) ?></option>
            <?php foreach ([2, 5, 10, 25, 50] as $km): ?>
              <option value="<?= $km ?>" <?= $mapRadius === $km ? 'selected' : '' ?>><?= sprintf(h(t('km_radius')), $km) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <div class="search-actions">
          <button class="btn" type="submit"><?= h(t('search')) ?></button>
          <button class="btn-secondary" type="button" id="mapLocateBtn"><?= h(t('map_use_my_location')) ?></button>
          <a class="btn-secondary" href="<?= h(item_url('map')) ?>"><?= h(t('reset_filters')) ?></a>
        </div>
      </form>

      <div class="map-toolbar">
        <div class="map-legend" aria-label="<?= h(t('map_legend')) ?>">
          <span><i class="legend-dot lost"></i><?= h(t('lost')) ?></span>
          <span><i class="legend-dot found"></i><?= h(t('found')) ?></span>
        </div>
        <span class="results-count"><span id="mapCount"><?= count($mapMarkers) ?></span> <?= h(t('map_markers')) ?></span>
      </div>
      <div id="mapCanvas" class="map-canvas" role="application" aria-label="<?= h(t('map')) ?>"></div>
      <p class="muted map-credit"><?= h(t('map_credit')) ?></p>

      <?php if ($mapNoCoords): ?>
        <div class="map-fallback">
          <h2><?= h(t('map_no_coords')) ?></h2>
          <p class="muted"><?= h(t('map_no_coords_note')) ?></p>
          <ul class="fallback-list">
            <?php foreach ($mapNoCoords as $row): ?>
              <li>
                <span class="badge <?= h($row['type']) ?>"><?= h(t((string) $row['type'])) ?></span>
                <a href="<?= h(item_url('detail', (int) $row['item_id'])) ?>"><?= h((string) $row['title']) ?></a>
                <span class="muted"><?= h((string) $row['location']) ?> &bull; <?= h((string) $row['item_date']) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
    </section>
    <?php
    page_end();

} elseif ($action === 'create' || $action === 'edit') {
    require_login();
    if ($action === 'edit' && (!$item || !can_manage_item($item))) { $_SESSION['flash_error'] = t('owner_only'); go(item_url('home')); }
    page_start($action === 'create' ? t('new_item') : t('edit_item'));
    ?>
    <section class="section form-page">
      <div class="form-card">
        <p class="eyebrow"><?= h(t('brand')) ?> &bull; <?= h(t('app_name')) ?></p>
        <h1><?= $action === 'create' ? h(t('new_item')) : h(t('edit_item')) ?></h1>
        <p class="muted"><?= h(t('tagline')) ?></p>
        <?php if ($error): ?><div class="alert error" role="alert"><?= h($error) ?></div><?php endif; ?>
        <form method="post" enctype="multipart/form-data" class="form" data-validate data-error-required="<?= h(t('field_required')) ?>">
          <?= csrf_field() ?>
          <div class="form-grid">
            <label><?= h(t('title')) ?> *
              <input name="title" required minlength="3" maxlength="120" value="<?= e('title', $formValues) ?>" placeholder="<?= h(t('title')) ?>">
            </label>
            <label><?= h(t('type')) ?> *
              <select name="type">
                <option value="lost" <?= ($formValues['type'] ?? 'lost') === 'lost' ? 'selected' : '' ?>><?= h(t('lost')) ?></option>
                <option value="found" <?= ($formValues['type'] ?? '') === 'found' ? 'selected' : '' ?>><?= h(t('found')) ?></option>
              </select>
            </label>
          </div>
          <div class="form-grid">
            <label><?= h(t('category')) ?> *
              <select name="category_id" required>
                <option value=""><?= h(t('choose_category')) ?></option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= (int) $cat['category_id'] ?>" <?= (string) ($formValues['category_id'] ?? '') === (string) $cat['category_id'] ? 'selected' : '' ?>><?= h($cat['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label><?= h(t('location')) ?> *
              <input name="location" required minlength="2" maxlength="120" value="<?= e('location', $formValues) ?>" placeholder="<?= h(t('location')) ?>">
            </label>
          </div>
          <div class="form-grid coord-fields">
            <label><?= h(t('latitude')) ?>
              <input id="latInput" type="number" name="latitude" step="0.000001" min="-90" max="90" value="<?= h((string) ($formValues['latitude'] ?? '')) ?>" placeholder="36.806500">
            </label>
            <label><?= h(t('longitude')) ?>
              <input id="lngInput" type="number" name="longitude" step="0.000001" min="-180" max="180" value="<?= h((string) ($formValues['longitude'] ?? '')) ?>" placeholder="10.181500">
            </label>
          </div>
          <p class="muted coord-hint"><?= h(t('coords_help')) ?></p>
          <div id="coordPicker" class="coord-picker" aria-label="<?= h(t('coords_help')) ?>"></div>
          <button type="button" class="link-muted" id="coordClearBtn"><?= h(t('clear_coords')) ?></button>
          <div class="form-grid">
            <label><?= h(t('date')) ?> *
              <input type="date" name="item_date" required max="<?= date('Y-m-d') ?>" value="<?= e('item_date', $formValues) ?>">
            </label>
            <label><?= h(t('contact')) ?> *
              <input name="contact" required minlength="3" maxlength="120" value="<?= e('contact', $formValues) ?>" placeholder="<?= h(t('contact')) ?>">
            </label>
          </div>
          <label><?= h(t('description')) ?>
            <textarea name="description" rows="4" maxlength="1000" placeholder="<?= h(t('description')) ?>"><?= e('description', $formValues) ?></textarea>
          </label>
          <div class="form-grid">
            <label><?= h(t('item_brand')) ?>
              <input name="brand" maxlength="100" value="<?= e('brand', $formValues) ?>" placeholder="<?= h(t('item_brand')) ?>">
            </label>
            <label><?= h(t('color')) ?>
              <input name="color" maxlength="60" value="<?= e('color', $formValues) ?>" placeholder="<?= h(t('color')) ?>">
            </label>
          </div>
          <label><?= h(t('marks')) ?>
            <textarea name="marks" rows="2" maxlength="300" placeholder="<?= h(t('marks')) ?>"><?= e('marks', $formValues) ?></textarea>
          </label>
          <?php if ($action === 'edit' && $item): ?>
            <p class="muted"><?= sprintf(h(t('status_managed_by_workflow')), h(t((string) $item['status']))) ?></p>
          <?php endif; ?>
          <label><?= h(t('item_images')) ?>
            <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/gif,image/webp">
            <small class="muted"><?= h(sprintf(t('images_help'), MAX_ITEM_IMAGES)) ?></small>
          </label>
          <?php if ($itemImages): ?>
            <div class="image-grid edit-gallery">
              <?php foreach ($itemImages as $img): ?>
                <div class="edit-image">
                  <img class="gallery-image" src="<?= h(image_url((string) $img['file_name'])) ?>" alt="<?= h(t('item_images')) ?>" loading="lazy">
                  <?= post_action_button('del-img-' . (int) $img['image_id'], 'remove_image', 'link-muted danger-link') ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <div class="actions">
            <button class="btn" type="submit"><?= h(t('save')) ?></button>
            <a class="btn-secondary" href="<?= h(item_url($action === 'edit' && $item ? 'detail' : 'list', $action === 'edit' && $item ? (int)$item['item_id'] : 0)) ?>"><?= h(t('cancel')) ?></a>
          </div>
        </form>
        <?php foreach ($itemImages as $img): ?>
          <form id="del-img-<?= (int) $img['image_id'] ?>" method="post" action="<?= h(item_url('image_delete', (int) $item['item_id'])) ?>" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="image_id" value="<?= (int) $img['image_id'] ?>">
          </form>
        <?php endforeach; ?>
      </div>
    </section>
    <?php
    page_end();

} elseif (in_array($action, ['detail', 'message'], true) && $item) {
    page_start(t('details'));
    $canManage = is_logged_in() && can_manage_item($item);
    ?>
    <section class="section page-intro">
      <a class="back-link" href="<?= h(filtered_item_url('list')) ?>"><?= h(t('back')) ?></a>
    </section>
    <section class="section detail-layout">
      <div class="detail-card">
        <div class="card-top">
          <span class="badge <?= h($item['type']) ?>"><?= h(t($item['type'])) ?></span>
          <span class="status <?= h($item['status']) ?>"><?= h(t($item['status'])) ?></span>
        </div>
        <p class="eyebrow"><?= h($item['category_name']) ?></p>
        <h1><?= h($item['title']) ?></h1>
        <?php if ($notice): ?><div class="alert success" role="alert"><?= h($notice) ?></div><?php endif; ?>
        <div class="info-grid">
          <div class="info-box"><span><?= h(t('location')) ?></span><strong><?= h($item['location']) ?></strong></div>
          <div class="info-box"><span><?= h(t('date')) ?></span><strong><?= h($item['item_date']) ?></strong></div>
          <div class="info-box"><span><?= h(t('reporter')) ?></span><strong><?= h($item['full_name']) ?> <?= verified_badge($item) ?></strong></div>
          <div class="info-box"><span><?= h(t('contact')) ?></span><strong><?= h($item['contact']) ?></strong></div>
          <?php if (!empty($item['brand'])): ?>
            <div class="info-box"><span><?= h(t('item_brand')) ?></span><strong><?= h($item['brand']) ?></strong></div>
          <?php endif; ?>
          <?php if (!empty($item['color'])): ?>
            <div class="info-box"><span><?= h(t('color')) ?></span><strong><?= h($item['color']) ?></strong></div>
          <?php endif; ?>
          <?php if (!empty($item['marks'])): ?>
            <div class="info-box"><span><?= h(t('marks')) ?></span><strong><?= h($item['marks']) ?></strong></div>
          <?php endif; ?>
        </div>
        <div class="reporter-trust">
          <?= avatar_html($item, 'avatar') ?>
          <div>
            <strong><?= h($item['full_name']) ?> <?= verified_badge($item) ?></strong>
            <span class="muted">
              <?= h(t('reputation_tier_' . ($reporterReputation['tier'] ?? 'new'))) ?> &bull;
              <?= sprintf(h(t('returned_count_label')), (int) ($reporterReputation['items_returned'] ?? 0)) ?> &bull;
              <?= sprintf(h(t('reputation_score_label')), (int) ($reporterReputation['score'] ?? 50)) ?>
            </span>
          </div>
        </div>
        <div class="description-box">
          <span class="label"><?= h(t('description')) ?></span>
          <p><?= nl2br(h((string) ($item['description'] ?: '-'))) ?></p>
        </div>
        <?php if ($itemImages): ?>
          <div class="item-gallery">
            <?php foreach ($itemImages as $img): ?>
              <button type="button" class="gallery-trigger" data-lightbox-src="<?= h(image_url((string) $img['file_name'])) ?>" aria-label="<?= h(t('view_photo')) ?>">
                <img class="gallery-image" src="<?= h(image_url((string) $img['file_name'])) ?>" alt="<?= h($item['title']) ?>">
              </button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <?php if (!empty($item['latitude']) && !empty($item['longitude'])): ?>
          <div class="detail-map-block">
            <div class="section-head row-between">
              <h3><?= h(t('map')) ?></h3>
              <a class="link-muted" href="<?= h(item_url('map', 0, ['location' => $item['location']])) ?>"><?= h(t('view_map')) ?></a>
            </div>
            <div id="detailMap" class="detail-map"
              data-lat="<?= h((string) $item['latitude']) ?>" data-lng="<?= h((string) $item['longitude']) ?>"
              data-type="<?= h((string) $item['type']) ?>"
              data-type-short="<?= h(t((string) $item['type'] === 'lost' ? 'pin_lost' : 'pin_found')) ?>"
              data-title="<?= h((string) $item['title']) ?>" data-location="<?= h((string) $item['location']) ?>"></div>
          </div>
        <?php endif; ?>
        <div class="actions">
          <?php if ($canManage): ?>
            <a class="btn" href="<?= h(item_url('edit', (int) $item['item_id'])) ?>"><?= h(t('edit')) ?></a>
            <?= post_action_form('delete', (int) $item['item_id'], 'delete', 'danger-link', [], 'confirm_delete') ?>
          <?php endif; ?>
        </div>
      </div>

      <div class="message-card chat-panel" id="messages">
        <div class="chat-head">
          <div>
            <p class="eyebrow"><?= h(t('chat')) ?></p>
            <h2><?= h(t('send_message_title')) ?></h2>
          </div>
          <a class="link-muted" href="<?= h(item_url('messages')) ?>"><?= h(t('all_conversations')) ?></a>
        </div>
        <?php if ($error): ?><div class="alert error" role="alert"><?= h($error) ?></div><?php endif; ?>
        <?php if (!$messages): ?>
          <p class="muted chat-empty"><?= h(t('no_messages')) ?></p>
        <?php else: ?>
          <div class="messages chat-log" id="chatLog">
            <?php
              $meId = is_logged_in() ? (int) current_user()['user_id'] : 0;
              foreach ($messages as $msg):
                $mine = $meId === (int) $msg['sender_id'];
                $seen = ($messageReceipts[(int) $msg['message_id']] ?? 0) > 0;
            ?>
              <div class="message chat-bubble-row<?= $mine ? ' own' : ' other' ?>">
                <?php if (!$mine): ?>
                  <?= avatar_html($msg, 'avatar avatar-sm') ?>
                <?php endif; ?>
                <div class="chat-bubble">
                  <div class="message-head">
                    <strong><?= h($msg['full_name']) ?></strong>
                    <?= verified_badge($msg) ?>
                    <time datetime="<?= h((string) $msg['created_at']) ?>"><?= h((string) $msg['created_at']) ?></time>
                  </div>
                  <?php if ($msg['content'] !== '' && $msg['content'] !== null): ?>
                    <p><?= nl2br(h((string) $msg['content'])) ?></p>
                  <?php endif; ?>
                  <?php if (!empty($msg['image_name'])): ?>
                    <button type="button" class="chat-attachment" data-lightbox-src="<?= h(image_url((string) $msg['image_name'])) ?>" aria-label="<?= h(t('view_photo')) ?>">
                      <img src="<?= h(image_url((string) $msg['image_name'])) ?>" alt="<?= h(t('message_photo')) ?>" loading="lazy">
                    </button>
                  <?php endif; ?>
                  <?php if ($mine): ?>
                    <span class="chat-receipt"><?= h($seen ? t('seen') : t('sent_receipt')) ?></span>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if (is_logged_in()): ?>
          <form method="post" enctype="multipart/form-data" action="<?= h(filtered_item_url('message', (int) $item['item_id'])) ?>" class="form message-form chat-composer" data-validate data-error-required="<?= h(t('field_required')) ?>">
            <?= csrf_field() ?>
            <label class="composer-text"><?= h(t('message')) ?>
              <textarea name="content" rows="3" maxlength="1000" placeholder="<?= h(t('message_placeholder')) ?>"></textarea>
            </label>
            <div class="composer-actions">
              <label class="attach-btn"><?= h(t('attach_photo')) ?>
                <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp">
              </label>
              <button class="btn" type="submit"><?= h(t('send_message')) ?></button>
            </div>
            <small class="muted"><?= h(t('message_hint')) ?></small>
          </form>
        <?php else: ?>
          <div class="alert" role="alert">
            <a href="<?= h(item_url('login')) ?>"><?= h(t('login')) ?></a> <?= h(t('login_required')) ?>
          </div>
        <?php endif; ?>
      </div>
    </section>
    <section class="section matches-section">
      <div class="match-card" id="matches">
        <p class="eyebrow"><?= h(t('rule_based')) ?></p>
        <h2><?= h(t('suggested_matches')) ?></h2>
        <p class="muted"><?= h(t('rule_based_note')) ?></p>
        <?php if (!$imageMatchStatus['available']): ?>
          <p class="muted mt-sm"><?= h(t('image_matching_unavailable')) ?></p>
        <?php elseif ($visualSuggestions): ?>
          <p class="muted mt-sm"><?= h(t('visual_similarity_hint')) ?></p>
          <ul class="visual-hints">
            <?php foreach ($visualSuggestions as $otherId => $pct): ?>
              <li><a href="<?= h(item_url('detail', (int) $otherId)) ?>">#<?= (int) $otherId ?></a>: <?= (float) $pct ?>%</li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <?php if (!$matches): ?>
          <p class="muted mt-md"><?= h(t('no_matches')) ?></p>
        <?php else: ?>
          <div class="matches-grid detail-matches">
            <?php foreach ($matches as $match) render_match_card($match, (int) $item['item_id']); ?>
          </div>
        <?php endif; ?>
      </div>
    </section>
    <section class="section matches-section">
      <div class="match-card" id="trust">
        <p class="eyebrow"><?= h(t('trust_safety')) ?></p>
        <h2><?= h(t('claim_or_report')) ?></h2>
        <p class="muted"><?= h(t('trust_note')) ?></p>
        <?php if (!is_logged_in()): ?>
          <p class="mt-md"><a class="link-muted" href="<?= h(item_url('login')) ?>"><?= h(t('login')) ?></a> <?= h(t('login_required')) ?></p>
        <?php else: ?>
          <div class="trust-grid">
            <?php if ((int) $item['user_id'] !== (int) current_user()['user_id']): ?>
              <?php if ($item['status'] === 'active'): ?>
                <div class="trust-box">
                  <h3><?= h(t('claim_item')) ?></h3>
                  <?php if ($myClaimForItem): ?>
                    <p class="muted"><?= sprintf(h(t('claim_status_label')), h(t('claim_' . $myClaimForItem['status']))) ?></p>
                    <?php if ($myClaimForItem['status'] === 'pending'): ?>
                      <p class="muted"><?= h(t('claim_pending_note')) ?></p>
                    <?php endif; ?>
                  <?php else: ?>
                    <form method="post" action="<?= h(filtered_item_url('claim_item', (int) $item['item_id'])) ?>" class="form" data-validate data-error-required="<?= h(t('field_required')) ?>">
                      <?= csrf_field() ?>
                      <label><?= h(t('proof')) ?> *
                        <textarea name="proof" required minlength="10" maxlength="1000" rows="3" placeholder="<?= h(t('proof_placeholder')) ?>"></textarea>
                      </label>
                      <button class="btn-small" type="submit"><?= h(t('submit_claim')) ?></button>
                    </form>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
              <div class="trust-box">
                <h3><?= h(t('report_item')) ?></h3>
                <form method="post" action="<?= h(filtered_item_url('report_item', (int) $item['item_id'])) ?>" class="form">
                  <?= csrf_field() ?>
                  <label><?= h(t('reason')) ?>
                    <select name="reason">
                      <?php foreach (report_reasons() as $reason): ?>
                        <option value="<?= h($reason) ?>"><?= h(t('reason_' . $reason)) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </label>
                  <label><?= h(t('report_details')) ?>
                    <textarea name="details" rows="2" maxlength="500" placeholder="<?= h(t('report_details_placeholder')) ?>"></textarea>
                  </label>
                  <button class="btn-small btn-outline" type="submit"><?= h(t('send_report')) ?></button>
                </form>
              </div>
            <?php else: ?>
              <p class="muted"><?= h(t('own_item_trust')) ?></p>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>
    <section class="section matches-section" id="workflow">
      <div class="match-card">
        <p class="eyebrow"><?= h(t('return_workflow')) ?></p>
        <h2><?= h(t('ownership_handover')) ?></h2>
        <p class="muted"><?= h(t('workflow_note')) ?></p>
        <?php
          $approvedClaim = null;
          foreach ($itemClaims as $c) {
              if (($c['status'] ?? '') === 'approved') { $approvedClaim = $c; break; }
          }
          $uidNow = is_logged_in() ? (int) current_user()['user_id'] : 0;
        ?>
        <?php if ($canManage && $itemClaims): ?>
          <div class="workflow-list mt-md">
            <?php foreach ($itemClaims as $c): ?>
              <div class="workflow-row">
                <div>
                  <strong><?= h($c['claimant_name']) ?></strong>
                  <span class="status <?= h($c['status'] === 'approved' ? 'pending_handover' : ($c['status'] === 'handed_over' ? 'returned' : $c['status'])) ?>"><?= h(t('claim_' . $c['status'])) ?></span>
                  <p class="muted"><?= nl2br(h(mb_strimwidth((string) $c['proof'], 0, 240, '...'))) ?></p>
                  <small class="muted"><?= h((string) $c['created_at']) ?></small>
                </div>
                <?php if ($c['status'] === 'pending' && $item['status'] === 'active'): ?>
                  <div class="actions">
                    <?= post_action_form('claim_review', (int) $c['claim_id'], 'approve_claim', 'btn-small', ['item_id' => $item['item_id'], 'decision' => 'approved'], 'confirm_approve_claim') ?>
                    <?= post_action_form('claim_review', (int) $c['claim_id'], 'reject_claim', 'btn-small btn-outline', ['item_id' => $item['item_id'], 'decision' => 'rejected']) ?>
                  </div>
                <?php endif; ?>
                <?php if ($c['status'] === 'approved' && $item['status'] === 'pending_handover'): ?>
                  <div class="handover-code">
                    <span><?= h(t('handover_code_label')) ?></span>
                    <strong><?= h((string) $c['handover_code']) ?></strong>
                  </div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if ($item['status'] === 'pending_handover' && $approvedClaim): ?>
          <div class="workflow-actions mt-md">
            <?php if ($canManage): ?>
              <?= post_action_form('handover_confirm', (int) $item['item_id'], 'confirm_handover', 'btn', [], 'confirm_handover_confirm') ?>
            <?php endif; ?>
            <?php if ($uidNow > 0 && (int) $approvedClaim['claimant_id'] === $uidNow && !$canManage): ?>
              <form method="post" action="<?= h(filtered_item_url('handover_confirm', (int) $item['item_id'])) ?>" class="form inline-handover" data-validate data-error-required="<?= h(t('field_required')) ?>">
                <?= csrf_field() ?>
                <label><?= h(t('handover_code_label')) ?> *
                  <input name="handover_code" required maxlength="12" placeholder="ABC123" autocomplete="off">
                </label>
                <button class="btn" type="submit"><?= h(t('confirm_handover')) ?></button>
              </form>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <?php if ($statusHistory): ?>
          <div class="history-list mt-md">
            <h3><?= h(t('status_history')) ?></h3>
            <?php foreach ($statusHistory as $hRow): ?>
              <div class="history-item">
                <strong><?= h(t('status_' . $hRow['new_status'])) ?></strong>
                <span class="muted"><?= h($hRow['actor_name'] ?? t('system')) ?> &bull; <?= h((string) $hRow['created_at']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>
    <?php
    page_end();

} elseif ($action === 'profile') {
    require_login();
    page_start(t('profile'));
    $rep = $profileReputation;
    $uRow = $profileUser ?: current_user();
    ?>
    <section class="section page-intro">
      <p class="eyebrow"><?= h(t('brand')) ?> &bull; <?= h(t('app_name')) ?></p>
      <h1><?= h(t('profile')) ?></h1>
      <p class="muted"><?= h(t('profile_sub')) ?></p>
    </section>
    <section class="section profile-layout">
      <div class="profile-card">
        <?php if ($error): ?><div class="alert error" role="alert"><?= h($error) ?></div><?php endif; ?>
        <?php if ($notice): ?><div class="alert success" role="alert"><?= h($notice) ?></div><?php endif; ?>
        <div class="profile-identity">
          <?= avatar_html($uRow, 'avatar avatar-lg') ?>
          <div>
            <h2><?= h((string) $uRow['full_name']) ?> <?= verified_badge($uRow) ?></h2>
            <p class="muted"><?= h((string) $uRow['email']) ?></p>
            <span class="reputation-pill tier-<?= h((string) ($rep['tier'] ?? 'new')) ?>">
              <?= h(t('reputation_tier_' . ($rep['tier'] ?? 'new'))) ?> &bull;
              <?= h(sprintf(t('reputation_score_label'), (int) ($rep['score'] ?? 0))) ?>
            </span>
          </div>
        </div>

        <div class="stats-grid dashboard-stats mt-md">
          <div class="stat-card"><div><strong><?= (int) ($rep['items_reported'] ?? 0) ?></strong><p><?= h(t('items_reported_label')) ?></p></div></div>
          <div class="stat-card"><div><strong><?= (int) ($rep['items_returned'] ?? 0) ?></strong><p><?= h(t('items_returned_label')) ?></p></div></div>
          <div class="stat-card"><div><strong><?= (int) ($rep['successful_claims'] ?? 0) ?></strong><p><?= h(t('successful_claims_label')) ?></p></div></div>
          <div class="stat-card"><div><strong><?= (int) ($rep['messages_sent'] ?? 0) ?></strong><p><?= h(t('messages')) ?></p></div></div>
        </div>
        <p class="muted mt-sm"><?= h(t('reputation_explain')) ?></p>

        <div class="profile-section">
          <h3><?= h(t('avatar')) ?></h3>
          <form method="post" enctype="multipart/form-data" action="<?= h(item_url('profile_avatar')) ?>" class="form inline-form">
            <?= csrf_field() ?>
            <label><?= h(t('choose_photo')) ?>
              <input type="file" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp">
            </label>
            <button class="btn" type="submit"><?= h(t('upload_avatar')) ?></button>
          </form>
          <?php if (!empty($uRow['avatar'])): ?>
            <form method="post" action="<?= h(item_url('profile_avatar')) ?>" class="inline-form">
              <?= csrf_field() ?>
              <input type="hidden" name="remove_avatar" value="1">
              <button class="btn-small btn-outline" type="submit"><?= h(t('remove_avatar')) ?></button>
            </form>
          <?php endif; ?>
        </div>

        <div class="profile-section">
          <h3><?= h(t('email_verification')) ?></h3>
          <?php if (!empty($rep['verified'])): ?>
            <p class="verified-line">&#10003; <?= h(t('email_verified_badge')) ?>
              <?php if (!empty($profileUser['verified_at'])): ?>
                <span class="muted">&bull; <?= h((string) $profileUser['verified_at']) ?></span>
              <?php endif; ?>
            </p>
          <?php else: ?>
            <p class="muted"><?= h(t('email_verify_help')) ?></p>
            <?php if ($profileVerificationUrl !== ''): ?>
              <p class="verify-link-box">
                <a class="btn-small" href="<?= h($profileVerificationUrl) ?>"><?= h(t('verify_email_now')) ?></a>
                <small class="muted"><?= h(t('verification_local_note')) ?></small>
              </p>
            <?php endif; ?>
            <form method="post" action="<?= h(item_url('verification_link')) ?>" class="inline-form">
              <?= csrf_field() ?>
              <button class="btn-small btn-outline" type="submit"><?= h(t('new_verification_link')) ?></button>
            </form>
          <?php endif; ?>
        </div>
      </div>

      <div class="panel-block">
        <div class="section-head"><h2><?= h(t('profile_activity')) ?></h2></div>
        <?php if (!$profileActivity): ?>
          <p class="muted"><?= h(t('no_activity')) ?></p>
        <?php else: ?>
          <ul class="activity-list">
            <?php foreach ($profileActivity as $act): ?>
              <li>
                <span class="badge <?= h((string) $act['kind']) ?>"><?= h(t('activity_' . $act['kind'])) ?></span>
                <div>
                  <a href="<?= h(item_url('detail', (int) $act['item_id'])) ?>"><?= h((string) $act['label']) ?></a>
                  <span class="muted"><?= h(mb_strimwidth((string) ($act['detail'] ?? ''), 0, 100, '...')) ?></span>
                  <small class="muted"><?= h((string) $act['created_at']) ?></small>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </section>
    <?php
    page_end();

} elseif ($action === 'login') {
    if (is_logged_in()) go(item_url('home'));
    page_start(t('login'));
    ?>
    <section class="section form-page auth-page">
      <div class="form-card auth-card">
        <p class="eyebrow"><?= h(t('brand')) ?></p>
        <h1><?= h(t('login_title')) ?></h1>
        <p class="muted"><?= h(t('login_sub')) ?></p>
        <?php if ($error): ?><div class="alert error" role="alert"><?= h($error) ?></div><?php endif; ?>
        <?php if ($notice): ?><div class="alert success" role="alert"><?= h($notice) ?></div><?php endif; ?>
        <form method="post" class="form" data-validate data-error-required="<?= h(t('field_required')) ?>">
          <?= csrf_field() ?>
          <label><?= h(t('your_email')) ?> *
            <input type="email" name="email" required maxlength="120" autocomplete="email" value="<?= e('email', $_POST) ?>" placeholder="name@example.com">
          </label>
          <label><?= h(t('password')) ?> *
            <input type="password" name="password" required minlength="6" maxlength="72" autocomplete="current-password" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;">
          </label>
          <button class="btn btn-block" type="submit"><?= h(t('login')) ?></button>
        </form>
        <p class="auth-alt"><?= h(t('no_account')) ?> <a href="<?= h(item_url('register')) ?>"><?= h(t('register')) ?></a></p>
        <div class="demo-box">
          <strong><?= h(t('demo_account')) ?></strong>
          <span>admin@mybledi.tn / admin123</span>
        </div>
      </div>
    </section>
    <?php
    page_end();

} elseif ($action === 'register') {
    if (is_logged_in()) go(item_url('home'));
    page_start(t('register'));
    ?>
    <section class="section form-page auth-page">
      <div class="form-card auth-card">
        <p class="eyebrow"><?= h(t('brand')) ?></p>
        <h1><?= h(t('register_title')) ?></h1>
        <p class="muted"><?= h(t('register_sub')) ?></p>
        <?php if ($error): ?><div class="alert error" role="alert"><?= h($error) ?></div><?php endif; ?>
        <form method="post" class="form" data-validate data-error-required="<?= h(t('field_required')) ?>" data-mismatch="<?= h(t('password_mismatch')) ?>">
          <?= csrf_field() ?>
          <label><?= h(t('your_name')) ?> *
            <input name="full_name" required minlength="2" maxlength="80" autocomplete="name" value="<?= e('full_name', $_POST) ?>" placeholder="<?= h(t('your_name')) ?>">
          </label>
          <label><?= h(t('your_email')) ?> *
            <input type="email" name="email" required maxlength="120" autocomplete="email" value="<?= e('email', $_POST) ?>" placeholder="name@example.com">
          </label>
          <label><?= h(t('password')) ?> *
            <input type="password" name="password" required minlength="6" maxlength="72" autocomplete="new-password" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;">
          </label>
          <label><?= h(t('confirm_password')) ?> *
            <input type="password" name="confirm_password" required minlength="6" maxlength="72" autocomplete="new-password" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;">
          </label>
          <button class="btn btn-block" type="submit"><?= h(t('register')) ?></button>
        </form>
        <p class="auth-alt"><?= h(t('have_account')) ?> <a href="<?= h(item_url('login')) ?>"><?= h(t('login')) ?></a></p>
      </div>
    </section>
    <?php
    page_end();

} elseif ($action === 'my_items') {
    require_login();
    page_start(t('my_items'));
    ?>
    <section class="section page-intro">
      <p class="eyebrow"><?= h(t('profile')) ?></p>
      <h1><?= h(t('my_items')) ?></h1>
      <p class="muted"><?= h(t('my_items_sub')) ?></p>
    </section>
    <section class="section">
      <?php if (!$items): ?>
        <div class="empty"><p><?= h(t('no_my_items')) ?></p><a class="btn" href="<?= h(item_url('create')) ?>"><?= h(t('add_item')) ?></a></div>
      <?php else: ?>
        <div class="cards-grid">
          <?php foreach ($items as $row) render_item_card($row, true); ?>
        </div>
        <?php render_pagination($page, $totalPages, 'my_items'); ?>
      <?php endif; ?>
    </section>
    <?php
    page_end();



} elseif ($action === 'messages') {
    require_login();
    page_start(t('messages'));
    ?>
    <section class="section page-intro">
      <p class="eyebrow"><?= h(t('stay_connected')) ?></p>
      <h1><?= h(t('messages')) ?></h1>
      <p class="muted"><?= h(t('conversations_sub')) ?></p>
    </section>
    <section class="section">
      <div class="section-head results-bar">
        <span class="results-count"><?= sprintf(h(t('conversations_count')), count($conversations)) ?></span>
        <?php if ($myUnreadMessages > 0): ?>
          <span class="badge unread-pill"><?= sprintf(h(t('unread_messages')), (int) $myUnreadMessages) ?></span>
        <?php endif; ?>
      </div>
      <?php if (!$conversations): ?>
        <div class="empty"><p><?= h(t('no_conversations')) ?></p><a class="btn" href="<?= h(item_url('list')) ?>"><?= h(t('browse_items')) ?></a></div>
      <?php else: ?>
        <div class="conversation-list">
          <?php foreach ($conversations as $conv):
            $convHref = filtered_item_url('detail', (int) $conv['item_id']) . '#messages';
            $other = ['full_name' => (string) $conv['other_name'], 'avatar' => (string) ($conv['other_avatar'] ?? ''), 'email_verified' => (int) ($conv['other_verified'] ?? 0)];
            $snippet = trim((string) ($conv['last_content'] ?? ''));
            if ($snippet === '' && !empty($conv['last_image'])) $snippet = t('message_photo');
          ?>
            <div class="conversation-link<?= (int) $conv['unread'] > 0 ? ' has-unread' : '' ?>">
              <a class="conversation-main" href="<?= h($convHref) ?>">
                <?= avatar_html($other, 'avatar') ?>
                <div class="conversation-copy">
                  <div class="conversation-title">
                    <strong><?= h($conv['title']) ?></strong>
                    <span class="badge <?= h((string) $conv['type']) ?>"><?= h(t((string) $conv['type'])) ?></span>
                    <?= verified_badge($other) ?>
                  </div>
                  <span class="muted"><?= h($conv['other_name']) ?> &bull; <?= h(mb_strimwidth($snippet, 0, 110, '...')) ?></span>
                  <small class="muted"><?= h((string) $conv['last_at']) ?></small>
                </div>
              </a>
              <div class="actions">
                <?php if ((int) $conv['unread'] > 0): ?>
                  <span class="badge unread-pill"><?= (int) $conv['unread'] ?></span>
                  <?= post_action_form('message_read', (int) $conv['item_id'], 'mark_read', 'btn-small btn-outline') ?>
                <?php endif; ?>
                <a class="btn-small" href="<?= h($convHref) ?>"><?= h(t('open_chat')) ?></a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
    <?php
    page_end();

} elseif ($action === 'notifications') {
    require_login();
    page_start(t('notifications'));
    ?>
    <section class="section page-intro">
      <p class="eyebrow"><?= h(t('stay_connected')) ?></p>
      <h1><?= h(t('notifications')) ?></h1>
      <p class="muted"><?= sprintf(h(t('unread_count')), (int) $myUnreadCount) ?></p>
    </section>
    <section class="section">
      <?php if ($notice): ?><div class="alert success" role="alert"><?= h($notice) ?></div><?php endif; ?>
      <div class="section-head results-bar">
        <span class="results-count"><?= sprintf(h(t('notifications_count')), count($notifications)) ?></span>
        <?php if ($myUnreadCount > 0): ?>
          <?= post_action_form('notification_read_all', 0, 'mark_all_read', 'btn-small btn-outline') ?>
        <?php endif; ?>
      </div>
      <?php if (!$notifications): ?>
        <div class="empty"><p><?= h(t('no_notifications')) ?></p><a class="btn" href="<?= h(item_url('list')) ?>"><?= h(t('browse_items')) ?></a></div>
      <?php else: ?>
        <div class="notification-list">
          <?php foreach ($notifications as $notif):
            $nArgs = json_decode((string) ($notif['message_args'] ?? '[]'), true);
            if (!is_array($nArgs)) $nArgs = [];
            $nText = tf((string) $notif['message_key'], $nArgs);
            $nItemId = (int) ($notif['item_id'] ?? 0);
            $nHref = $nItemId > 0 ? filtered_item_url('detail', $nItemId) : item_url('home');
            if (($notif['type'] ?? '') === 'match' && $nItemId > 0) $nHref .= '#matches';
          ?>
            <article class="notification-item<?= (int) $notif['is_read'] === 0 ? ' unread' : '' ?>">
              <div class="notif-main">
                <div class="card-top">
                  <span class="badge notif-<?= h((string) $notif['type']) ?>"><?= h(t('notif_type_' . $notif['type'])) ?></span>
                  <span class="muted notif-time"><?= h((string) $notif['created_at']) ?></span>
                </div>
                <p><?= h($nText) ?></p>
                <?php if ($nItemId > 0): ?>
                  <a class="link-muted" href="<?= h($nHref) ?>"><?= h(t('view_item')) ?></a>
                <?php endif; ?>
              </div>
              <?php if ((int) $notif['is_read'] === 0): ?>
                <?= post_action_form('notification_read', (int) $notif['notification_id'], 'mark_read', 'btn-small btn-outline') ?>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
    <?php
    page_end();

} elseif ($action === 'matches') {
    require_login();
    page_start(t('suggested_matches'));
    ?>
    <section class="section page-intro">
      <p class="eyebrow"><?= h(t('rule_based')) ?></p>
      <h1><?= h(t('suggested_matches')) ?></h1>
      <p class="muted"><?= h(t('matches_sub')) ?></p>
      <p class="muted mt-sm"><?= h(t('rule_based_note')) ?></p>
      <?php if (!$imageMatchStatus['available']): ?>
        <div class="alert" role="status"><?= h(t('image_matching_unavailable')) ?></div>
      <?php endif; ?>
    </section>
    <section class="section">
      <?php if ($notice): ?><div class="alert success" role="alert"><?= h($notice) ?></div><?php endif; ?>
      <?php if (!$matches): ?>
        <div class="empty"><p><?= h(t('no_matches')) ?></p><a class="btn-secondary" href="<?= h(item_url('list')) ?>"><?= h(t('browse_items')) ?></a></div>
      <?php else: ?>
        <div class="matches-grid">
          <?php foreach ($matches as $match) render_match_card($match, (int) ($match['source_id'] ?? 0)); ?>
        </div>
      <?php endif; ?>
    </section>
    <?php
    page_end();

} elseif ($action === 'dashboard') {
    require_login();
    page_start(t('dashboard'));
    ?>
    <section class="section page-intro">
      <p class="eyebrow"><?= h(t('welcome')) ?>, <?= h(current_user()['full_name']) ?></p>
      <h1><?= h(t('dashboard')) ?></h1>
      <p class="muted"><?= h(t('dashboard_sub')) ?></p>
    </section>
    <section class="section dashboard-layout">
      <div>
        <div class="stats-grid dashboard-stats">
          <div class="stat-card"><span class="stat-icon">&#128203;</span><div><strong><?= (int) $myCounts['total'] ?></strong><p><?= h(t('items')) ?></p></div></div>
          <div class="stat-card"><span class="stat-icon lost">!</span><div><strong><?= (int) $myCounts['lost'] ?></strong><p><?= h(t('total_lost')) ?></p></div></div>
          <div class="stat-card"><span class="stat-icon found">&#10003;</span><div><strong><?= (int) $myCounts['found'] ?></strong><p><?= h(t('total_found')) ?></p></div></div>
          <div class="stat-card"><span class="stat-icon returned">&#8634;</span><div><strong><?= (int) $myCounts['returned'] ?></strong><p><?= h(t('total_returned')) ?></p></div></div>
        </div>

        <div class="panel-block dashboard-reports">
          <div class="section-head row-between">
            <div>
              <h2><?= h(t('my_reports')) ?></h2>
              <p class="muted"><?= h(t('my_items_sub')) ?></p>
            </div>
            <a class="btn-secondary" href="<?= h(item_url('my_items')) ?>"><?= h(t('my_items')) ?></a>
          </div>
          <?php if (!$items): ?>
            <div class="empty"><p><?= h(t('no_my_items')) ?></p><a class="btn" href="<?= h(item_url('create')) ?>"><?= h(t('add_item')) ?></a></div>
          <?php else: ?>
            <div class="cards-grid dashboard-cards">
              <?php foreach (array_slice($items, 0, 4) as $row) render_item_card($row, true); ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="panel-block dashboard-activity">
        <div class="section-head">
          <h2><?= h(t('recent_activity')) ?></h2>
          <p class="muted"><?= h(t('messages')) ?>: <strong><?= (int) $myCounts['messages'] ?></strong> &bull; <?= h(t('suggested_matches')) ?>: <strong><?= (int) $myMatchCount ?></strong></p>
        </div>
        <?php if (!$dashboardActivity): ?>
          <p class="muted"><?= h(t('no_activity')) ?></p>
        <?php else: ?>
          <div class="activity-list">
            <?php foreach ($dashboardActivity as $activity): ?>
              <?php $isMessage = ($activity['kind'] ?? '') === 'message'; ?>
              <div class="activity-item">
                <span class="activity-icon <?= $isMessage ? 'message' : 'report' ?>"><?= $isMessage ? '&#9993;' : '&#128203;' ?></span>
                <div>
                  <strong><?= h(t($isMessage ? 'activity_message' : 'activity_report')) ?></strong>
                  <p><a href="<?= h(item_url('detail', (int) $activity['item_id'])) ?>"><?= h($activity['item_title']) ?></a></p>
                  <?php if ((string) ($activity['snippet'] ?? '') !== ''): ?>
                    <p class="muted"><?= h(mb_strimwidth((string) $activity['snippet'], 0, 120, '...')) ?></p>
                  <?php endif; ?>
                  <span class="activity-meta"><?= h($activity['person']) ?> &bull; <?= h((string) $activity['created_at']) ?></span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <?php if ($myClaims): ?>
          <div class="panel-block mt-md">
            <div class="section-head"><h2><?= h(t('my_claims')) ?></h2></div>
            <div class="activity-list">
              <?php foreach ($myClaims as $claim): ?>
                <div class="activity-item">
                  <span class="activity-icon report">&#9878;</span>
                  <div>
                    <strong><a href="<?= h(item_url('detail', (int) $claim['item_id'])) ?>"><?= h($claim['item_title']) ?></a></strong>
                    <p class="muted"><?= h(t('claim_' . $claim['status'])) ?> &bull; <?= h((string) $claim['created_at']) ?></p>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </section>
    <?php
    page_end();

} elseif ($action === 'admin') {
    require_admin();
    $section = (string) ($_GET['section'] ?? 'dashboard');
    if (!in_array($section, ['dashboard','stats','items','users','messages','reports','claims'], true)) $section = 'dashboard';
    $allUsers = db()->query('SELECT user_id, full_name, email, role, created_at FROM USERS ORDER BY user_id DESC')->fetchAll();
    $allMessages = db()->query('SELECT m.message_id, m.content, m.created_at, m.item_id, i.title AS item_title, u.full_name AS sender_name, u.email AS sender_email
        FROM MESSAGES m JOIN USERS u ON u.user_id = m.sender_id JOIN ITEMS i ON i.item_id = m.item_id ORDER BY m.message_id DESC')->fetchAll();
    $adminReports = reports_for_admin();
    $adminClaims = claims_for_admin();
    $adminStats = admin_stats([
        'date_from' => $dateFrom,
        'date_to' => $dateTo,
        'category_id' => $categoryFilter,
    ]);
    $catRows = array_map(static fn($r) => ['label' => (string) $r['name'], 'value' => (int) $r['n']], $adminStats['by_category']);
    $monthRows = array_map(static fn($r) => ['label' => (string) $r['ym'], 'value' => (int) $r['n']], $adminStats['by_month']);
    $locRows = array_map(static fn($r) => ['label' => (string) $r['location'], 'value' => (int) $r['n']], $adminStats['by_location']);
    $statusRows = array_map(static fn($r) => ['label' => t((string) $r['status']), 'value' => (int) $r['n']], $adminStats['by_status']);
    $isDark = ($_COOKIE['theme'] ?? '') === 'dark';
    ?>
<!doctype html>
<html lang="<?= h($lang) ?>" dir="<?= h($dir) ?>" data-theme="<?= $isDark ? 'dark' : 'light' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h(t('backoffice')) ?> - <?= h(t('app_name')) ?></title>
    <link rel="icon" type="image/png" href="assets/mybledi.png">
    <script>
      (function () {
        var saved = localStorage.getItem('theme');
        if (saved === 'dark' || saved === 'light') document.documentElement.dataset.theme = saved;
      })();
    </script>
    <link rel="stylesheet" href="assets/style.css?v=15">
    <?php if ($needsLeaflet): ?><link rel="stylesheet" href="assets/vendor/leaflet/leaflet.css">
    <?php endif; ?>
</head>
<body class="admin-body">
<div class="admin-shell">
  <aside class="admin-sidebar" id="adminSidebar">
    <div class="admin-sidebar-brand">
      <img class="brand-logo" src="assets/mybledi.png" alt="mybledi logo">
      <div>
        <strong><?= h(t('brand')) ?></strong>
        <span><?= h(t('backoffice')) ?></span>
      </div>
    </div>

    <nav class="admin-side-nav">
      <a class="<?= $section==='dashboard'?'active':'' ?>" href="<?= h(item_url('admin',0,['section'=>'dashboard'])) ?>"><span class="nav-ic">&#9635;</span> <?= h(t('dashboard')) ?></a>
      <a class="<?= $section==='stats'?'active':'' ?>" href="<?= h(item_url('admin',0,['section'=>'stats'])) ?>"><span class="nav-ic">&#128202;</span> <?= h(t('statistics')) ?></a>
      <a class="<?= $section==='items'?'active':'' ?>" href="<?= h(item_url('admin',0,['section'=>'items'])) ?>"><span class="nav-ic">&#9643;</span> <?= h(t('manage_items')) ?></a>
      <a class="<?= $section==='users'?'active':'' ?>" href="<?= h(item_url('admin',0,['section'=>'users'])) ?>"><span class="nav-ic">&#9641;</span> <?= h(t('manage_users')) ?></a>
      <a class="<?= $section==='messages'?'active':'' ?>" href="<?= h(item_url('admin',0,['section'=>'messages'])) ?>"><span class="nav-ic">&#9993;</span> <?= h(t('manage_messages')) ?></a>
      <a class="<?= $section==='reports'?'active':'' ?>" href="<?= h(item_url('admin',0,['section'=>'reports'])) ?>"><span class="nav-ic">&#9888;</span> <?= h(t('reports')) ?><?= open_report_count() > 0 ? ' <span class="nav-count">' . open_report_count() . '</span>' : '' ?></a>
      <a class="<?= $section==='claims'?'active':'' ?>" href="<?= h(item_url('admin',0,['section'=>'claims'])) ?>"><span class="nav-ic">&#9878;</span> <?= h(t('claims')) ?><?= pending_claim_count() > 0 ? ' <span class="nav-count">' . pending_claim_count() . '</span>' : '' ?></a>
      <a href="<?= h(item_url('home')) ?>"><span class="nav-ic">&#8599;</span> <?= h(t('home')) ?></a>
    </nav>

    <div class="admin-side-footer">
      <div class="admin-side-user">
        <span class="muted"><?= h(t('welcome')) ?></span>
        <strong><?= h(current_user()['full_name']) ?></strong>
        <small><?= h(current_user()['email']) ?></small>
      </div>
      <a class="admin-logout" href="<?= h(item_url('logout')) ?>"><?= h(t('logout')) ?></a>
    </div>
  </aside>

  <div class="admin-main">
    <header class="admin-topbar">
      <div>
        <button class="menu-toggle admin-menu-toggle" id="adminMenuToggle" type="button" aria-label="<?= h(t('menu')) ?>" aria-controls="adminSidebar" aria-expanded="false">&#9776;</button>
        <p class="eyebrow"><?= h(t('today')) ?> &bull; <?= date('d/m/Y') ?></p>
        <h1><?= h(t('backoffice')) ?></h1>
        <p class="muted">
          <?php if ($section==='dashboard') echo h(t('dashboard'));
          elseif ($section==='stats') echo h(t('statistics'));
          elseif ($section==='items') echo h(t('manage_items'));
          elseif ($section==='users') echo h(t('manage_users'));
          elseif ($section==='messages') echo h(t('manage_messages'));
          elseif ($section==='reports') echo h(t('manage_reports'));
          else echo h(t('manage_claims')); ?>
        </p>
      </div>
      <div class="admin-topbar-actions">
        <div class="lang-switch" aria-label="<?= h(t('language')) ?>">
            <a class="<?= $lang === 'en' ? 'active' : '' ?>" href="<?= h(lang_url('en')) ?>">EN</a>
            <a class="<?= $lang === 'fr' ? 'active' : '' ?>" href="<?= h(lang_url('fr')) ?>">FR</a>
            <a class="<?= $lang === 'ar' ? 'active' : '' ?>" href="<?= h(lang_url('ar')) ?>">&#1593;&#1585;&#1576;&#1610;</a>
        </div>
        <button type="button" class="theme-toggle" id="themeToggle" aria-pressed="<?= $isDark ? 'true' : 'false' ?>"
            data-dark="<?= h(t('dark_mode')) ?>" data-light="<?= h(t('light_mode')) ?>">
            <?= $isDark ? h(t('light_mode')) : h(t('dark_mode')) ?>
        </button>
      </div>
    </header>

    <main class="admin-content">
      <?php if ($error): ?><div class="alert error" role="alert"><?= h($error) ?></div><?php endif; ?>
      <?php if ($notice): ?><div class="alert success" role="alert"><?= h($notice) ?></div><?php endif; ?>

      <div class="stats-grid admin-stats">
        <div class="stat-card"><span class="stat-icon">&#128203;</span><div><strong><?= (int)$counts['total'] ?></strong><p><?= h(t('items')) ?></p></div></div>
        <div class="stat-card"><span class="stat-icon lost">!</span><div><strong><?= (int)$counts['lost'] ?></strong><p><?= h(t('total_lost')) ?></p></div></div>
        <div class="stat-card"><span class="stat-icon found">&#10003;</span><div><strong><?= (int)$counts['found'] ?></strong><p><?= h(t('total_found')) ?></p></div></div>
        <div class="stat-card"><span class="stat-icon returned">&#128100;</span><div><strong><?= (int)$counts['users'] ?></strong><p><?= h(t('users')) ?></p></div></div>
        <div class="stat-card"><span class="stat-icon returned">&#8634;</span><div><strong><?= (int)$adminStats['return_rate'] ?>%</strong><p><?= h(t('return_rate')) ?></p></div></div>
        <div class="stat-card"><span class="stat-icon">&#129504;</span><div><strong><?= (int)$adminStats['matches_suggested'] ?></strong><p><?= h(t('suggested_matches')) ?></p></div></div>
        <div class="stat-card"><span class="stat-icon lost">&#9888;</span><div><strong><?= (int)$adminStats['reports_open'] ?></strong><p><?= h(t('open_reports_short')) ?></p></div></div>
        <div class="stat-card"><span class="stat-icon found">&#9878;</span><div><strong><?= (int)$adminStats['claims_pending'] ?></strong><p><?= h(t('pending_claims_short')) ?></p></div></div>
        <div class="stat-card"><span class="stat-icon returned">&#127942;</span><div><strong><?= (int)$adminStats['matching_success_rate'] ?>%</strong><p><?= h(t('matching_success')) ?></p></div></div>
      </div>

      <form method="get" action="index.php" class="search-bar extended admin-filters">
        <input type="hidden" name="action" value="admin">
        <input type="hidden" name="section" value="<?= h($section) ?>">
        <label><span><?= h(t('date_from')) ?></span>
          <input type="date" name="date_from" value="<?= h($dateFrom) ?>" max="<?= date('Y-m-d') ?>">
        </label>
        <label><span><?= h(t('date_to')) ?></span>
          <input type="date" name="date_to" value="<?= h($dateTo) ?>" max="<?= date('Y-m-d') ?>">
        </label>
        <label><span><?= h(t('category')) ?></span>
          <select name="category_id">
            <option value="0"><?= h(t('all')) ?></option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int) $cat['category_id'] ?>" <?= $categoryFilter === (int) $cat['category_id'] ? 'selected' : '' ?>><?= h((string) $cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <div class="search-actions">
          <button class="btn" type="submit"><?= h(t('apply_filters')) ?></button>
          <a class="btn-secondary" href="<?= h(item_url('admin', 0, ['section' => $section])) ?>"><?= h(t('reset_filters')) ?></a>
        </div>
      </form>
      <?php if ($dateRangeError !== ''): ?><div class="alert error" role="alert"><?= h($dateRangeError) ?></div><?php endif; ?>
      <?php if (($dateFrom !== '' || $dateTo !== '' || $categoryFilter > 0) && $section === 'dashboard'): ?>
        <p class="muted"><?= sprintf(h(t('admin_filtered_summary')), (int) $adminStats['items_total']) ?></p>
      <?php endif; ?>

      <?php if ($section === 'dashboard'): ?>
        <div class="chart-grid mt-md">
          <?php render_bar_chart('items_by_category', $catRows, max(1, (int) $adminStats['items_total'])); ?>
          <?php render_bar_chart('monthly_activity', array_reverse($monthRows), max(1, ...array_map(static fn($r) => $r['value'], $monthRows))); ?>
        </div>
        <div class="panel-block">
          <div class="section-head row-between">
            <div>
              <h2><?= h(t('stats')) ?></h2>
              <p class="muted"><?= h(t('total_returned')) ?>: <strong><?= (int)$counts['returned'] ?></strong> &nbsp;|&nbsp; <?= h(t('messages')) ?>: <strong><?= (int)$counts['messages'] ?></strong></p>
            </div>
          </div>
          <div class="table-wrap">
            <table class="admin-table">
              <thead><tr><th>ID</th><th><?= h(t('title')) ?></th><th><?= h(t('type')) ?></th><th><?= h(t('status')) ?></th><th><?= h(t('reporter')) ?></th><th><?= h(t('date')) ?></th><th><?= h(t('actions')) ?></th></tr></thead>
              <tbody>
              <?php foreach (array_slice($items, 0, 8) as $row): ?>
                <tr>
                  <td><?= (int)$row['item_id'] ?></td>
                  <td><?= h($row['title']) ?></td>
                  <td><span class="badge <?= h($row['type']) ?>"><?= h(t($row['type'])) ?></span></td>
                  <td><span class="status <?= h($row['status']) ?>"><?= h(t($row['status'])) ?></span></td>
                  <td><?= h($row['full_name']) ?></td>
                  <td><?= h($row['item_date']) ?></td>
                  <td class="table-actions">
                    <a href="<?= h(item_url('detail',(int)$row['item_id'])) ?>"><?= h(t('view')) ?></a>
                    <a href="<?= h(item_url('edit',(int)$row['item_id'])) ?>"><?= h(t('edit')) ?></a>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$items): ?><tr><td colspan="7" class="muted"><?= h(t('no_items')) ?></td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
        <div class="panel-block mt-md">
          <div class="section-head"><h2><?= h(t('recent_activity')) ?></h2></div>
          <?php if (!$adminStats['recent_activity']): ?>
            <p class="muted"><?= h(t('no_activity')) ?></p>
          <?php else: ?>
            <ul class="activity-list">
              <?php foreach ($adminStats['recent_activity'] as $act): ?>
                <li>
                  <span class="badge <?= h((string) $act['kind']) ?>"><?= h(t('activity_' . $act['kind'])) ?></span>
                  <div>
                    <a href="<?= h(item_url('detail', (int) $act['item_id'])) ?>"><?= h((string) $act['label']) ?></a>
                    <span class="muted"><?= h((string) $act['actor']) ?></span>
                    <small class="muted"><?= h((string) $act['created_at']) ?></small>
                  </div>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>

      <?php elseif ($section === 'stats'): ?>
        <div class="panel-block">
          <div class="section-head row-between">
            <div>
              <h2><?= h(t('statistics')) ?></h2>
              <p class="muted"><?= sprintf(h(t('stats_overview_sub')), (int) $adminStats['items_total'], (int) $adminStats['messages_total'], (int) $adminStats['photos_total']) ?></p>
            </div>
          </div>
          <div class="chart-grid">
            <?php render_bar_chart('items_by_category', $catRows, max(1, (int) $adminStats['items_total'])); ?>
            <?php render_bar_chart('monthly_activity', array_reverse($monthRows), max(1, ...array_map(static fn($r) => $r['value'], $monthRows))); ?>
            <?php render_bar_chart('top_locations', $locRows, max(1, ...array_map(static fn($r) => $r['value'], $locRows))); ?>
            <?php render_bar_chart('items_by_status', $statusRows, max(1, (int) $adminStats['items_total'])); ?>
          </div>
        </div>
        <div class="chart-grid mt-md">
          <div class="panel-block">
            <div class="section-head"><h2><?= h(t('top_contributors')) ?></h2></div>
            <div class="table-wrap">
              <table class="admin-table">
                <thead><tr><th><?= h(t('your_name')) ?></th><th><?= h(t('your_email')) ?></th><th><?= h(t('items')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($adminStats['top_contributors'] as $c): ?>
                  <tr><td><?= h($c['full_name']) ?></td><td><?= h($c['email']) ?></td><td><?= (int) $c['n'] ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$adminStats['top_contributors']): ?><tr><td colspan="3" class="muted"><?= h(t('no_users')) ?></td></tr><?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
          <div class="panel-block">
            <div class="section-head"><h2><?= h(t('top_rule_matches')) ?></h2></div>
            <div class="table-wrap">
              <table class="admin-table">
                <thead><tr><th><?= h(t('lost')) ?></th><th><?= h(t('found')) ?></th><th><?= h(t('match_score_short')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($adminStats['top_matches'] as $m): ?>
                  <tr>
                    <td><a href="<?= h(item_url('detail', (int) $m['lost_id'])) ?>"><?= h($m['lost_title']) ?></a></td>
                    <td><a href="<?= h(item_url('detail', (int) $m['found_id'])) ?>"><?= h($m['found_title']) ?></a></td>
                    <td><span class="match-score small-score"><?= (int) $m['score'] ?>%</span></td>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$adminStats['top_matches']): ?><tr><td colspan="3" class="muted"><?= h(t('no_matches')) ?></td></tr><?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <div class="panel-block mt-md">
          <div class="section-head"><h2><?= h(t('trust_overview')) ?></h2></div>
          <div class="stats-grid dashboard-stats">
            <div class="stat-card"><span class="stat-icon lost">&#9888;</span><div><strong><?= (int) $adminStats['reports_open'] ?></strong><p><?= h(t('open_reports_short')) ?></p></div></div>
            <div class="stat-card"><span class="stat-icon found">&#9878;</span><div><strong><?= (int) $adminStats['claims_pending'] ?></strong><p><?= h(t('pending_claims_short')) ?></p></div></div>
            <div class="stat-card"><span class="stat-icon returned">&#10003;</span><div><strong><?= (int) $adminStats['claims_approved'] ?></strong><p><?= h(t('approved_claims')) ?></p></div></div>
            <div class="stat-card"><span class="stat-icon">&#129504;</span><div><strong><?= (int) $adminStats['matches_avg_score'] ?>%</strong><p><?= h(t('avg_match_score')) ?></p></div></div>
          </div>
        </div>

      <?php elseif ($section === 'items'): ?>
        <div class="panel-block">
          <div class="section-head row-between">
            <div><h2><?= h(t('manage_items')) ?></h2><p class="muted"><?= h(t('published')) ?></p></div>
          </div>
          <div class="table-wrap">
            <table class="admin-table">
              <thead><tr><th>ID</th><th><?= h(t('title')) ?></th><th><?= h(t('category')) ?></th><th><?= h(t('type')) ?></th><th><?= h(t('status')) ?></th><th><?= h(t('reporter')) ?></th><th><?= h(t('date')) ?></th><th><?= h(t('actions')) ?></th></tr></thead>
              <tbody>
              <?php foreach ($items as $row): ?>
                <tr>
                  <td><?= (int)$row['item_id'] ?></td>
                  <td><?= h($row['title']) ?></td>
                  <td><?= h($row['category_name']) ?></td>
                  <td><span class="badge <?= h($row['type']) ?>"><?= h(t($row['type'])) ?></span></td>
                  <td><span class="status <?= h($row['status']) ?>"><?= h(t($row['status'])) ?></span></td>
                  <td><?= h($row['full_name']) ?></td>
                  <td><?= h($row['item_date']) ?></td>
                  <td class="table-actions">
                    <a href="<?= h(item_url('detail',(int)$row['item_id'])) ?>"><?= h(t('view')) ?></a>
                    <a href="<?= h(item_url('edit',(int)$row['item_id'])) ?>"><?= h(t('edit')) ?></a>
                    <?= post_action_form('delete', (int) $row['item_id'], 'delete', 'danger-link', [], 'confirm_delete') ?>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$items): ?><tr><td colspan="8" class="muted"><?= h(t('no_items')) ?></td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($section === 'users'): ?>
        <div class="panel-block">
          <div class="section-head row-between">
            <div><h2><?= h(t('manage_users')) ?></h2><p class="muted"><?= h(t('users')) ?></p></div>
          </div>
          <div class="table-wrap">
            <table class="admin-table">
              <thead><tr><th>ID</th><th><?= h(t('your_name')) ?></th><th><?= h(t('your_email')) ?></th><th><?= h(t('role')) ?></th><th><?= h(t('created_at')) ?></th><th><?= h(t('actions')) ?></th></tr></thead>
              <tbody>
              <?php foreach ($allUsers as $u): ?>
                <tr>
                  <td><?= (int)$u['user_id'] ?></td>
                  <td><?= h($u['full_name']) ?></td>
                  <td><?= h($u['email']) ?></td>
                  <td><span class="status <?= $u['role']==='admin'?'active':'returned' ?>"><?= h($u['role']==='admin' ? 'admin' : 'user') ?></span></td>
                  <td><?= h((string)$u['created_at']) ?></td>
                  <td class="table-actions">
                    <?php if ((int)$u['user_id'] !== (int)current_user()['user_id']): ?>
                      <?php if ($u['role'] === 'admin'): ?>
                        <?= post_action_form('admin_set_role', (int)$u['user_id'], 'make_user', 'link-muted', ['role' => 'user']) ?>
                      <?php else: ?>
                        <?= post_action_form('admin_set_role', (int)$u['user_id'], 'make_admin', 'link-muted', ['role' => 'admin']) ?>
                      <?php endif; ?>
                      <?= post_action_form('admin_delete_user', (int)$u['user_id'], 'delete', 'danger-link', [], 'confirm_delete_user') ?>
                    <?php else: ?>
                      <span class="muted">&mdash;</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($section === 'messages'): ?>
        <div class="panel-block">
          <div class="section-head row-between">
            <div><h2><?= h(t('manage_messages')) ?></h2><p class="muted"><?= h(t('messages')) ?></p></div>
          </div>
          <div class="table-wrap">
            <table class="admin-table">
              <thead><tr><th>ID</th><th><?= h(t('item')) ?></th><th><?= h(t('sender')) ?></th><th><?= h(t('message')) ?></th><th><?= h(t('created_at')) ?></th><th><?= h(t('actions')) ?></th></tr></thead>
              <tbody>
              <?php foreach ($allMessages as $m): ?>
                <tr>
                  <td><?= (int)$m['message_id'] ?></td>
                  <td><a href="<?= h(item_url('detail',(int)$m['item_id'])) ?>"><?= h($m['item_title']) ?></a></td>
                  <td><?= h($m['sender_name']) ?><br><span class="muted"><?= h($m['sender_email']) ?></span></td>
                  <td><?= h(mb_strimwidth((string)$m['content'],0,80,'...')) ?></td>
                  <td><?= h((string)$m['created_at']) ?></td>
                  <td class="table-actions">
                    <?= post_action_form('admin_delete_message', (int)$m['message_id'], 'delete', 'danger-link', [], 'confirm_delete') ?>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$allMessages): ?><tr><td colspan="6" class="muted"><?= h(t('no_messages')) ?></td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($section === 'reports'): ?>
        <div class="panel-block">
          <div class="section-head row-between">
            <div><h2><?= h(t('manage_reports')) ?></h2><p class="muted"><?= sprintf(h(t('open_reports')), open_report_count()) ?></p></div>
          </div>
          <div class="table-wrap">
            <table class="admin-table">
              <thead><tr><th>ID</th><th><?= h(t('item')) ?></th><th><?= h(t('reporter')) ?></th><th><?= h(t('reason')) ?></th><th><?= h(t('status')) ?></th><th><?= h(t('created_at')) ?></th><th><?= h(t('actions')) ?></th></tr></thead>
              <tbody>
              <?php foreach ($adminReports as $r): ?>
                <tr>
                  <td><?= (int) $r['report_id'] ?></td>
                  <td><a href="<?= h(item_url('detail', (int) $r['item_id'])) ?>"><?= h($r['item_title']) ?></a></td>
                  <td><?= h($r['reporter_name']) ?><br><span class="muted"><?= h($r['reporter_email']) ?></span></td>
                  <td><span class="badge reason-badge"><?= h(t('reason_' . $r['reason'])) ?></span>
                    <?php if ($r['details']): ?><br><span class="muted"><?= h(mb_strimwidth((string) $r['details'], 0, 120, '...')) ?></span><?php endif; ?></td>
                  <td><span class="status <?= h($r['status']) ?>"><?= h(t($r['status'])) ?></span></td>
                  <td><?= h((string) $r['created_at']) ?></td>
                  <td class="table-actions">
                    <?php if ($r['status'] !== 'reviewed'): ?>
                      <?= post_action_form('admin_report_status', (int) $r['report_id'], 'mark_reviewed', 'link-muted', ['status' => 'reviewed']) ?>
                    <?php endif; ?>
                    <?php if ($r['status'] !== 'dismissed'): ?>
                      <?= post_action_form('admin_report_status', (int) $r['report_id'], 'mark_dismissed', 'danger-link', ['status' => 'dismissed']) ?>
                    <?php endif; ?>
                    <?php if ($r['status'] !== 'open'): ?>
                      <?= post_action_form('admin_report_status', (int) $r['report_id'], 'reopen', 'link-muted', ['status' => 'open']) ?>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$adminReports): ?><tr><td colspan="7" class="muted"><?= h(t('no_reports')) ?></td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($section === 'claims'): ?>
        <div class="panel-block">
          <div class="section-head row-between">
            <div><h2><?= h(t('manage_claims')) ?></h2><p class="muted"><?= sprintf(h(t('pending_claims')), pending_claim_count()) ?></p></div>
          </div>
          <div class="table-wrap">
            <table class="admin-table">
              <thead><tr><th>ID</th><th><?= h(t('item')) ?></th><th><?= h(t('claimant')) ?></th><th><?= h(t('proof')) ?></th><th><?= h(t('status')) ?></th><th><?= h(t('created_at')) ?></th><th><?= h(t('actions')) ?></th></tr></thead>
              <tbody>
              <?php foreach ($adminClaims as $c): ?>
                <tr>
                  <td><?= (int) $c['claim_id'] ?></td>
                  <td><a href="<?= h(item_url('detail', (int) $c['item_id'])) ?>"><?= h($c['item_title']) ?></a></td>
                  <td><?= h($c['claimant_name']) ?><br><span class="muted"><?= h($c['claimant_email']) ?></span></td>
                  <td><?= nl2br(h(mb_strimwidth((string) $c['proof'], 0, 180, '...'))) ?></td>
                  <td><span class="status <?= h($c['status']) ?>"><?= h(t($c['status'])) ?></span></td>
                  <td><?= h((string) $c['created_at']) ?></td>
                  <td class="table-actions">
                    <?php if ($c['status'] === 'pending'): ?>
                      <?= post_action_form('admin_claim_status', (int) $c['claim_id'], 'approve_claim', 'link-muted', ['status' => 'approved'], 'confirm_approve_claim') ?>
                      <?= post_action_form('admin_claim_status', (int) $c['claim_id'], 'reject_claim', 'danger-link', ['status' => 'rejected']) ?>
                    <?php else: ?>
                      <span class="muted"><?= h(t('claim_' . $c['status'])) ?></span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$adminClaims): ?><tr><td colspan="7" class="muted"><?= h(t('no_claims')) ?></td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>
    </main>
  </div>
</div>
<script src="assets/app.js?v=6"></script>
<?php if ($needsLeaflet): ?>
<script>window.MAP_CONFIG = <?= json_encode($mapConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<script src="assets/vendor/leaflet/leaflet.js"></script>
<script src="assets/map.js?v=1"></script>
<?php endif; ?>
</body>
</html>
<?php

} else {
    go(item_url('home'));
}
