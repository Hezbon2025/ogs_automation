<?php
// helpers/recommend_writer.php

function recommend_writer(PDO $pdo, string $department)
{
    $sql = "
        SELECT 
            u.id,
            u.full_name,
            COUNT(c.id) AS active_tasks
        FROM users u
        LEFT JOIN content c 
            ON c.author_id = u.id 
            AND c.status IN ('draft','editor_changes','with_editor')
        WHERE 
            u.role IN ('writer','script_writer')
            AND u.active = 1
            AND u.department = :dept
        GROUP BY u.id
        ORDER BY active_tasks ASC, u.full_name ASC
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['dept' => $department]);

    return $stmt->fetch();
}
