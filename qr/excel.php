<?php
include_once("connection.php");
$con = connection();
$output = '';
if(isset($_POST["export_excel"]))
{
    $dateFilter = is_string($_POST['datepick'] ?? null) ? trim($_POST['datepick']) : '';
    $stmt = $con->prepare("SELECT * FROM attendance LEFT JOIN student ON attendance.STUDENTID=student.STUDENTID WHERE LOGDATE LIKE CONCAT('%', ?, '%')");
    $stmt->bind_param('s', $dateFilter);
    $stmt->execute();
    $result = $stmt->get_result();
$output .='
<table class = "table" bordered = "2">
								 <thead>
                                    <tr>
                                      <tr>
            
            <td>USERS ID</td>
            <td>NAME</td>
            <td>CATEGORY</td>
            <td>DEPARTMENT</td>
            <td>TIME IN</td>
            <td>TIME OUT</td>
            <td>LOGDATE</td>
                        </tr>
                                  </thead>

';

while ($row = mysqli_fetch_array($result)) {
	$output .='
									 <tr>
                                      <td>'.$row["STUDENTID"].'</td>
                                      <td>'.$row["FIRSTNAME"].'</td>
                                        <td>'.$row["CATEGORY"].'</td>
                                        <td>'.$row["DEPARTMENT"].'</td>
                                        <td>'.$row["TIMEIN"].'</td>
                                      <td>'.$row["TIMEOUT"].'</td>
                                        <td>'.$row["LOGDATE"].'</td>
                                  			  </tr>

	';
}
$stmt->close();
$output .='</table>';
header("Content-Type: Books");
header("Content-Disposition:attachment; filename=LibraryVisits.xls");
echo $output;

}



?>