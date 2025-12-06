<?php
session_start();

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'coordinator' || !isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'DBconfig.php';

$coordinator_id = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Bulk delete selected announcements
    if ($action === 'bulk_delete' && !empty($_POST['announcement_ids']) && is_array($_POST['announcement_ids'])) {
        foreach ($_POST['announcement_ids'] as $id) {
            $announcement_id = (int)$id;
            if ($announcement_id <= 0) continue;
            // Determine if coordinator is sender of this announcement
            $sender_stmt = $conn->prepare('SELECT sender_id FROM announcements WHERE id = ?');
            if ($sender_stmt) {
                $sender_stmt->bind_param('i', $announcement_id);
                $sender_stmt->execute();
                $sender_res = $sender_stmt->get_result();
                $sender_id = 0;
                if ($sender_res && $row = $sender_res->fetch_assoc()) {
                    $sender_id = (int)$row['sender_id'];
                }
                $sender_stmt->close();

                if ($sender_id === $coordinator_id) {
                    // Coordinator is sender: delete all recipients then the announcement itself
                    $del_rec = $conn->prepare('DELETE FROM announcement_recipients WHERE announcement_id = ?');
                    if ($del_rec) {
                        $del_rec->bind_param('i', $announcement_id);
                        $del_rec->execute();
                        $del_rec->close();
                    }

                    $del_ann = $conn->prepare('DELETE FROM announcements WHERE id = ? AND sender_id = ?');
                    if ($del_ann) {
                        $del_ann->bind_param('ii', $announcement_id, $coordinator_id);
                        $del_ann->execute();
                        $del_ann->close();
                    }
                } else {
                    // Coordinator is only a recipient: delete just their recipient row
                    $stmt = $conn->prepare('DELETE FROM announcement_recipients WHERE announcement_id = ? AND recipient_id = ?');
                    if ($stmt) {
                        $stmt->bind_param('ii', $announcement_id, $coordinator_id);
                        $stmt->execute();
                        $stmt->close();
                    }
                }
            }
        }
    } else {
        // Single announcement actions: mark_read or delete
        $announcement_id = isset($_POST['announcement_id']) ? (int)$_POST['announcement_id'] : 0;

        if ($announcement_id <= 0 || ($action !== 'mark_read' && $action !== 'delete')) {
            header('Location: coordinator_announcement.php');
            exit;
        }

        // Operate only on rows where this coordinator is a recipient
        if ($action === 'mark_read') {
            $stmt = $conn->prepare('UPDATE announcement_recipients SET is_read = 1 WHERE announcement_id = ? AND recipient_id = ?');
            if ($stmt) {
                $stmt->bind_param('ii', $announcement_id, $coordinator_id);
                $stmt->execute();
                $stmt->close();
            }
        } elseif ($action === 'delete') {
            // Check if coordinator is the sender of this announcement
            $sender_stmt = $conn->prepare('SELECT sender_id FROM announcements WHERE id = ?');
            if ($sender_stmt) {
                $sender_stmt->bind_param('i', $announcement_id);
                $sender_stmt->execute();
                $sender_res = $sender_stmt->get_result();
                $sender_id = 0;
                if ($sender_res && $row = $sender_res->fetch_assoc()) {
                    $sender_id = (int)$row['sender_id'];
                }
                $sender_stmt->close();

                if ($sender_id === $coordinator_id) {
                    // Coordinator is sender: delete all recipients then the announcement itself
                    $del_rec = $conn->prepare('DELETE FROM announcement_recipients WHERE announcement_id = ?');
                    if ($del_rec) {
                        $del_rec->bind_param('i', $announcement_id);
                        $del_rec->execute();
                        $del_rec->close();
                    }

                    $del_ann = $conn->prepare('DELETE FROM announcements WHERE id = ? AND sender_id = ?');
                    if ($del_ann) {
                        $del_ann->bind_param('ii', $announcement_id, $coordinator_id);
                        $del_ann->execute();
                        $del_ann->close();
                    }
                } else {
                    // Coordinator is only a recipient: delete just their recipient row
                    $stmt = $conn->prepare('DELETE FROM announcement_recipients WHERE announcement_id = ? AND recipient_id = ?');
                    if ($stmt) {
                        $stmt->bind_param('ii', $announcement_id, $coordinator_id);
                        $stmt->execute();
                        $stmt->close();
                    }
                }
            }
        }
    }
}

header('Location: coordinator_announcement.php');
exit;
