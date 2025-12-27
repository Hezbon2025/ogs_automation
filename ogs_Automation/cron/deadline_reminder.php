$stmt = $pdo->query("
    SELECT c.title, u.email
    FROM content c
    JOIN users u ON u.id = c.author_id
    WHERE c.deadline BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 24 HOUR)
");

foreach ($stmt as $row) {
    sendEmail(
        $row['email'],
        'Upcoming Deadline Reminder',
        'Your task "' . $row['title'] . '" is due within 24 hours.'
    );
}
