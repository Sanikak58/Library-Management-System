<?php

if (isset($_POST['submit']) && isset($_FILES['my_image'])) {
	include "db_conn.php";

	$img_name = $_FILES['my_image']['name'];
	$img_size = $_FILES['my_image']['size'];
	$tmp_name = $_FILES['my_image']['tmp_name'];
	$error = $_FILES['my_image']['error'];

	if ($error === 0) {
		if ($img_size > 125000) {
			$em = "Sorry, your file is too large.";
		    header("Location: index.php?error=$em");
		}else {
			$img_ex = pathinfo($img_name, PATHINFO_EXTENSION);
			$img_ex_lc = strtolower($img_ex);

			$allowed_exs = array("jpg", "jpeg", "png"); 

			if (in_array($img_ex_lc, $allowed_exs)) {
				$new_img_name = bin2hex(random_bytes(16)).'.'.$img_ex_lc;
				$img_upload_path = 'uploads/'.$new_img_name;
				if (!move_uploaded_file($tmp_name, $img_upload_path)) {
					http_response_code(500);
					exit('Unable to save the uploaded image.');
				}

				// Insert into Database
				$stmt = mysqli_prepare($conn, "INSERT INTO images (image_url, hello) VALUES (?, '')");
				if (!$stmt) {
					unlink($img_upload_path);
					http_response_code(500);
					exit('Unable to save the uploaded image.');
				}
				mysqli_stmt_bind_param($stmt, "s", $new_img_name);
				if (!mysqli_stmt_execute($stmt)) {
					unlink($img_upload_path);
					http_response_code(500);
					exit('Unable to save the uploaded image.');
				}
				header("Location: view.php", true, 303);
				exit;
			}else {
				$em = "You can't upload files of this type";
		        header("Location: index.php?error=$em");
			}
		}
	}else {
		$em = "unknown error occurred!";
		header("Location: index.php?error=$em");
	}

}else {
	header("Location: index.php");
}