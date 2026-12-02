<?php
require('dbconn.php');

if (isset($_POST['signin'])) {
	$rollno = is_string($_POST['RollNo'] ?? null) ? trim($_POST['RollNo']) : '';
	$password = is_string($_POST['Password'] ?? null) ? $_POST['Password'] : '';

	$stmt = $conn->prepare("SELECT Password, Type, Category FROM LMS.user WHERE RollNo = ? LIMIT 1");
	$stmt->bind_param('s', $rollno);
	$stmt->execute();
	$result = $stmt->get_result();
	$user = $result->fetch_assoc();
	$stmt->close();

	if ($user !== null && hash_equals((string) $user['Password'], $password) && $rollno !== '' && $password !== '') {
		session_regenerate_id(true);
		$_SESSION['RollNo'] = $rollno;
		$type = strtolower(trim((string) $user['Type']));
		$category = strtolower(trim((string) $user['Category']));

		if ($type === 'student' && $category === 'staff') {
			$type = 'staff';
		} elseif ($type === 'student' && $category === 'faculty') {
			$type = 'librarian';
		}

		if ($type !== strtolower(trim((string) $user['Type']))) {
			$updateType = $conn->prepare("UPDATE LMS.user SET Type = ? WHERE RollNo = ?");
			$updateType->bind_param('ss', $type, $rollno);
			$updateType->execute();
			$updateType->close();
		}

		if ($type === 'admin') {
			$destination = 'admin/index.php';
		} elseif ($type === 'librarian') {
			$destination = 'librarian/index.php';
		} elseif ($type === 'student') {
			$destination = 'student/index.php';
		} elseif ($type === 'staff') {
			$destination = 'staff/index.php';
		} else {
			$destination = '';
		}

		if ($destination !== '') {
			header('Location: ' . $destination);
			exit;
		}
	}

	echo "<script type='text/javascript'>alert('Failed to Login! Incorrect ID Number or Password')</script>";
}

if (isset($_POST['signup'])) {
	$name = is_string($_POST['Name'] ?? null) ? trim($_POST['Name']) : '';
	$email = is_string($_POST['Email'] ?? null) ? trim($_POST['Email']) : '';
	$password = is_string($_POST['Password'] ?? null) ? $_POST['Password'] : '';
	$mobno = is_string($_POST['PhoneNumber'] ?? null) ? trim($_POST['PhoneNumber']) : '';
	$rollno = is_string($_POST['RollNo'] ?? null) ? trim($_POST['RollNo']) : '';
	$category = is_string($_POST['Category'] ?? null) ? trim($_POST['Category']) : '';
	$department = is_string($_POST['Department'] ?? null) ? trim($_POST['Department']) : '';
	$categoryRole = [
		'student' => 'Student',
		'staff' => 'staff',
		'faculty' => 'librarian',
	];
	$type = $categoryRole[strtolower($category)] ?? '';

	if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '' || $mobno === '' || $rollno === '' || $type === '' || $department === '') {
		echo "<script type='text/javascript'>alert('Please complete all registration fields')</script>";
	} else {
		$stmt = $conn->prepare("INSERT INTO LMS.user (Name,Type,Category,Department,RollNo,EmailId,MobNo,Password) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
		$stmt->bind_param('ssssssss', $name, $type, $category, $department, $rollno, $email, $mobno, $password);

		try {
			$registered = $stmt->execute();
			if (!$registered) {
				throw new mysqli_sql_exception($stmt->error, $stmt->errno);
			}
			echo "<script type='text/javascript'>alert('Registration Successful')</script>";
		} catch (mysqli_sql_exception $exception) {
			if ((int) $exception->getCode() !== 1062) {
				throw $exception;
			}
			echo "<script type='text/javascript'>alert('An account with this email or ID already exists. Please use another email and ID.')</script>";
		} finally {
			$stmt->close();
		}
	}
}
?>

<!DOCTYPE html>
<html>

<!-- Head -->
<head>

	<title>Library Management </title>

	<!-- Meta-Tags -->
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<meta name="keywords" content="Library Member Login Form Widget Responsive, Login Form Web Template, Flat Pricing Tables, Flat Drop-Downs, Sign-Up Web Templates, Flat Web Templates, Login Sign-up Responsive Web Template, Smartphone Compatible Web Template, Free Web Designs for Nokia, Samsung, LG, Sony Ericsson, Motorola Web Design" />
		<script type="application/x-javascript"> addEventListener("load", function() { setTimeout(hideURLbar, 0); }, false); function hideURLbar(){ window.scrollTo(0,1); } </script>
	<!-- //Meta-Tags -->

	<!-- Style --> <link rel="stylesheet" href="css/style.css" type="text/css" media="all">

	<!-- Fonts -->
		<link href="//fonts.googleapis.com/css?family=Roboto:100,300,400,500,700,900" rel="stylesheet">
	<!-- //Fonts -->

</head>
<!-- //Head -->

<!-- Body -->
<body>

	<h1>LIBRARY MANAGEMENT </h1>

	<div class="container">

		<div class="login">
			<h2>Sign In</h2>
			<form action="index.php" method="post">
				<input type="text" Name="RollNo" placeholder="ID number" required="">
				<input type="password" Name="Password" placeholder="Password" required="">
			
			
			<div class="send-button">
				<!--<form>-->
					<input type="submit" name="signin" value="Sign In">
				</form>
			</div>
			
			<div class="clear"></div>
		</div>

		<div class="register">
			<h2>Sign Up</h2>
			<form action="index.php" method="post">
				<input type="text" Name="Name" placeholder="Name" required>
				<input type="email" Name="Email" placeholder="Email" maxlength="50" autocomplete="email" required>
				<input type="password" Name="Password" placeholder="Password" maxlength="50" autocomplete="new-password" required>
				<input type="text" Name="PhoneNumber" placeholder="Phone Number" required>
				<input type="text" Name="RollNo" placeholder="ID Number" required="">
				
				<label for="Category">Account category</label>
				<select name="Category" id="Category" required>
					<option value="Student">Student portal</option>
					<option value="Faculty">Faculty - Librarian portal</option>
					<option value="Staff">Staff portal</option>
					
				</select>
				<label for="Department">Department</label>
				<select name="Department" id="Department" required>
					<option value="Compstud">Compstud</option>
					<option value="Education">Education</option>
					<option value="Agriculture">Agriculture</option>
					 <option value="Jr.HighSchool">Jr.HighSchool</option>
           <option value="Sr.HighSchool">Sr.HighSchool</option>
					
				</select>
				<br>
			
			
			<br>
			<div class="send-button">
			    <input type="submit" name="signup" value="Sign Up">
			    </form>
			</div>
			<p>By creating an account, you agree to our <a class="underline" href="terms1.html">Terms</a></p>
			<div class="clear"></div>
		</div>

		<div class="clear"></div>

	</div>

	<div class="footer w3layouts agileits">
		<p> &copy; Online Library Management System, 2024 </a></p>
		
	</div>

</body>
<!-- //Body -->

</html>
<?php 
// }
// else {
//     echo "<script type='text/javascript'>alert('System Expired')</script>";
// } 


?>