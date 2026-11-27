<?php
// Author: Ignacy Aleksander Setlak

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['id'])) {
    return;
}

require __DIR__ . '/../includes/connect_db.php';

if (!isset($connection) || !$connection) {
    throw new Exception('Nie ma połączenia z bazą danych!');
}

function getStreakData($connection, $id)
{
    $query = $connection->prepare('SELECT streak, last_streak_day FROM users WHERE user_id = ?');
    $query->bind_param('i', $id);
    $query->execute();
    $result = $query->get_result();
    $row = $result->fetch_assoc();
    $query->close();

    if (!$row) {
        throw new Exception('Nie znaleziono użytkownika.');
    }

    return [$row['last_streak_day'], (int)$row['streak']];
}

function getNowUTC(): DateTimeImmutable
{
    return new DateTimeImmutable('now', new DateTimeZone('UTC'));
}

function getDayDifferenceUTC(?string $lastStreakDayRaw, DateTimeImmutable $nowUTC): ?int
{
    if ($lastStreakDayRaw === null || $lastStreakDayRaw === '') {
        return null;
    }

    $last = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $lastStreakDayRaw, new DateTimeZone('UTC'));
    if (!$last) {
        return null;
    }

    $lastDate = $last->setTime(0, 0, 0);
    $todayDate = $nowUTC->setTime(0, 0, 0);

    return (int)$lastDate->diff($todayDate)->format('%r%a');
}

function updateStreak($connection, $id)
{
    [$lastStreakDayRaw, $currentStreak] = getStreakData($connection, $id);
    $nowUTC = getNowUTC();
    $diffDays = getDayDifferenceUTC($lastStreakDayRaw, $nowUTC);

    if ($diffDays === null) {
        $newStreak = 1;
    } elseif ($diffDays === 0) {
        return $currentStreak;
    } elseif ($diffDays === 1) {
        $newStreak = $currentStreak + 1;
    } elseif ($diffDays > 1) {
        $newStreak = 1;
    } else {
        // Data z przyszłości - nic nie zmieniamy, żeby nie psuć streaka.
        return $currentStreak;
    }

    $nowStringUTC = $nowUTC->format('Y-m-d H:i:s');

    $query = $connection->prepare('UPDATE users SET streak = ?, last_streak_day = ? WHERE user_id = ?');
    $query->bind_param('isi', $newStreak, $nowStringUTC, $id);
    $query->execute();
    $query->close();

    return $newStreak;
}

updateStreak($connection, (int)$_SESSION['id']);