
<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    echo "<h3>Upload Test Result</h3>";

    echo "File Name: " . htmlspecialchars($_FILES['test_image']['name']) . "<br>";
    echo "Upload Error Code: " . $_FILES['test_image']['error'] . "<br>";
    echo "File Size: " . $_FILES['test_image']['size'] . " bytes<br>";

    if ($_FILES['test_image']['error'] === UPLOAD_ERR_OK) {

        $destination = __DIR__ . '/uploads/cars/test_upload_' . basename($_FILES['test_image']['name']);

        if (move_uploaded_file($_FILES['test_image']['tmp_name'], $destination)) {
            echo "<b style='color:green'>Image Upload Successful!</b>";
        } else {
            echo "<b style='color:red'>Image Could Not Be Saved!</b>";
        }

    } else {
        echo "<b style='color:red'>Upload Failed!</b>";
    }

} else {
?>

<form method="post" enctype="multipart/form-data">
    Select an image:
    <input type="file" name="test_image" accept="image/*" required>
    <button type="submit">Test Upload</button>
</form>

<?php } ?>
