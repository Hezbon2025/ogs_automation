<?php
require_once __DIR__ . '/../helpers/auth.php';
require_login();
$user = current_user();
?>
<!DOCTYPE html>
<html>
<head>
  <title>OGS Calendar</title>
  <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css" rel="stylesheet">
  <link rel="stylesheet" href="/style.css">

</head>
<body>

<header class="dashboard-header">
  <div class="header-left">
    <h1>OGS Calendar</h1>
    <small>Internal Events & Editorial Deadlines</small>
  </div>
  <a href="/dashboard.php" class="btn-outline">Back to Dashboard</a>
</header>

<div class="container">
  <div id="calendar"></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const calendarEl = document.getElementById('calendar');

  const calendar = new FullCalendar.Calendar(calendarEl, {
    initialView: 'dayGridMonth',
    height: 'auto',
    headerToolbar: {
      left: 'prev,next today',
      center: 'title',
      right: 'dayGridMonth,timeGridWeek,listWeek'
    },
    events: '/calendar_fetch.php',
    selectable: true,
    select: function(info) {
      <?php if (in_array($user['role'], ['ict','dept_admin','editor','spokesperson'])): ?>
        window.location.href = '/calendar_new.php?start=' + info.startStr;
      <?php endif; ?>
    }
  });

  calendar.render();
});
</script>

</body>
</html>
