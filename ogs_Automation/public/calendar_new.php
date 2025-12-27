<?php
require_once __DIR__ . '/../helpers/auth.php';
require_login();
require_role(['ict','dept_admin','editor','spokesperson']);
?>
<!DOCTYPE html>
<html>
<head>
  <title>Add Calendar Event</title>
  <link rel="stylesheet" href="/style.css">
</head>
<body>

<div class="container">
<h2>Add Calendar Event</h2>

<form method="post" action="/calendar_save.php">
  <label>Title</label>
  <input name="title" required>

  <label>Type</label>
  <select name="event_type">
    <option value="internal">Internal Event</option>
    <option value="editorial">Editorial Deadline</option>
  </select>

  <label>Description</label>
  <textarea name="description"></textarea>

  <label>Linked Content (optional)</label>
  <input name="content_id" placeholder="Content ID">

  <label>Department</label>
  <input name="department" value="<?= htmlspecialchars(current_user()['department']) ?>">

  <label>Start</label>
  <input type="datetime-local" name="start_datetime" required>

  <label>End</label>
  <input type="datetime-local" name="end_datetime">

  <button class="btn-primary">Save Event</button>
</form>
</div>

</body>
</html>
