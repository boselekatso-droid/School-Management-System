<?php
session_start();
if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

include "DB_connection.php"; // Adjust path if needed

$role = $_SESSION['role']; // Admin, Teacher, Student
$canEdit = ($role == 'Admin'); // Only Admin can add/edit
$canView = in_array($role, ['Admin','Teacher','Student']); // All can view

if (!$canView) {
    echo "<div class='alert alert-danger mt-5'>You do not have permission to view this page.</div>";
    exit;
}

// Fetch timetable with readable names
function getSchedule($conn){
    $stmt = $conn->prepare("
        SELECT t.*,
               c.class AS class_name,
               tea.fname AS teacher_fname, tea.lname AS teacher_lname,
               sub.subject_name
        FROM timetables t
        LEFT JOIN class c ON t.class_id = c.id
        LEFT JOIN teachers tea ON t.teacher_id = tea.teacher_id
        LEFT JOIN subjects sub ON t.subject_id = sub.subject_id
        ORDER BY FIELD(t.day,'Monday','Tuesday','Wednesday','Thursday','Friday'), t.time ASC
    ");
    $stmt->execute();
    $timetables = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $schedule = [];
    foreach($timetables as $row){
        $timeKey = substr($row['time'],0,5);
        $schedule[$row['day']][$timeKey] = "Class: {$row['class_name']}<br>
                                            Teacher: {$row['teacher_fname']} {$row['teacher_lname']}<br>
                                            Subject: {$row['subject_name']}<br>
                                            Room: {$row['room']}";
    }
    return $schedule;
}

$schedule = getSchedule($conn);
$timeslots = ["08:00","09:00","10:00","11:00","12:00","13:00","14:00","15:00"];
$days = ["Monday","Tuesday","Wednesday","Thursday","Friday"];

include "inc/navbar.php"; // Make sure navbar exists here
?>

<div class="container mt-5">
    <h2>Weekly Timetable</h2>
    <div id="msg-container"></div>

    <?php if($canEdit): ?>
    <!-- Admin: Add Timetable Form -->
    <form id="timetable-form" class="mt-3 n-table">
        <div class="row g-3">
            <div class="col-md-2">
                <input type="number" name="class_id" class="form-control" placeholder="Class ID" required>
            </div>
            <div class="col-md-2">
                <input type="number" name="teacher_id" class="form-control" placeholder="Teacher ID" required>
            </div>
            <div class="col-md-2">
                <input type="number" name="subject_id" class="form-control" placeholder="Subject ID" required>
            </div>
            <div class="col-md-2">
                <select name="day" class="form-select" required>
                    <?php foreach($days as $d) echo "<option>$d</option>"; ?>
                </select>
            </div>
            <div class="col-md-2">
                <input type="time" name="time" class="form-control" required>
            </div>
            <div class="col-md-2">
                <input type="text" name="room" class="form-control" placeholder="Room" required>
            </div>
        </div>
        <button type="submit" class="btn btn-dark mt-3">Add Timetable</button>
    </form>
    <?php endif; ?>

    <!-- Timetable Grid -->
    <div class="table-responsive mt-5" id="weekly-grid">
        <table class="table table-bordered text-center">
            <thead class="table-dark">
                <tr>
                    <th>Time</th>
                    <?php foreach($days as $day) echo "<th>$day</th>"; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach($timeslots as $time): ?>
                <tr>
                    <th><?=$time?></th>
                    <?php foreach($days as $day):
                        if(isset($schedule[$day][$time])){
                            echo "<td class='bg-danger text-white'>{$schedule[$day][$time]}</td>";
                        } else {
                            echo "<td class='bg-success text-white'>Available</td>";
                        }
                    endforeach; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script>
$(document).ready(function(){
    $("#navLinks li a").removeClass('active');
    $("#navLinks li a[href='timetable.php']").addClass('active');

    <?php if($canEdit): ?>
    // AJAX for Admin timetable
    $("#timetable-form").submit(function(e){
        e.preventDefault();
        $.ajax({
            url: 'timetable-add-ajax.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response){
                if(response.status === 'success'){
                    $("#msg-container").html('<div class="alert alert-success mt-3">'+response.message+'</div>');
                    $("#weekly-grid").html(response.grid);
                    $("#timetable-form")[0].reset();
                } else {
                    $("#msg-container").html('<div class="alert alert-danger mt-3">'+response.message+'</div>');
                }
            },
            error: function(){
                $("#msg-container").html('<div class="alert alert-danger mt-3">AJAX request failed.</div>');
            }
        });
    });
    <?php endif; ?>
});
</script>

