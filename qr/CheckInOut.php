<?php
    session_start();

    $server = "localhost";
    $username="root";
    $password="";
    $dbname="qrcodedb";

    $conn = new mysqli($server,$username,$password,$dbname);

    if($conn->connect_error){
        die("Connection failed" .$conn->connect_error);
    }

    if(isset($_POST['studentID'])){
        $studentID = is_string($_POST['studentID']) ? trim($_POST['studentID']) : '';
        date_default_timezone_set('Asia/Manila');
        $date = date('Y-m-d');
        $time = date('h:i:sa');

        $studentStmt = $conn->prepare('SELECT STUDENTID, FIRSTNAME FROM student WHERE STUDENTID = ? LIMIT 1');
        $studentStmt->bind_param('s', $studentID);
        $studentStmt->execute();
        $student = $studentStmt->get_result()->fetch_assoc();
        $studentStmt->close();

        if ($student === null) {
            $_SESSION['error'] = 'Cannot find QRCode number ' . $studentID;
        } else {
            $attendanceStmt = $conn->prepare("SELECT ID FROM attendance WHERE STUDENTID = ? AND LOGDATE = ? AND STATUS = '0' LIMIT 1");
            $attendanceStmt->bind_param('ss', $studentID, $date);
            $attendanceStmt->execute();
            $hasOpenVisit = $attendanceStmt->get_result()->num_rows > 0;
            $attendanceStmt->close();

            if ($hasOpenVisit) {
                $updateStmt = $conn->prepare("UPDATE attendance SET TIMEOUT = ?, STATUS = '1' WHERE STUDENTID = ? AND LOGDATE = ? AND STATUS = '0'");
                $updateStmt->bind_param('sss', $time, $studentID, $date);
                $updateStmt->execute();
                $updateStmt->close();
                $_SESSION['success'] = 'Successfully Time Out: ' . $student['FIRSTNAME'];
            } else {
                $insertStmt = $conn->prepare("INSERT INTO attendance (STUDENTID, TIMEIN, TIMEOUT, LOGDATE, STATUS) VALUES (?, ?, '', ?, '0')");
                $insertStmt->bind_param('sss', $studentID, $time, $date);
                $insertStmt->execute();
                $insertStmt->close();
                $_SESSION['success'] = 'Successfully Time In: ' . $student['FIRSTNAME'];
            }
        }

	}else{
		$_SESSION['error'] = 'Please scan your QR Code number';
}
header("Location: index.php");
$conn->close();
exit;
	   
$conn->close();
?>