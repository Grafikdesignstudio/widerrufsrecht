<?php
/**
 * Test Form Submission
 */

require_once __DIR__ . '/wp-load.php';

// Log all requests
error_log('TEST FORM: Request received - METHOD: ' . $_SERVER['REQUEST_METHOD']);

if (!empty($_POST)) {
    error_log('TEST FORM: POST data received: ' . print_r($_POST, true));
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Form Submission</title>
</head>
<body>
    <h1>Test Form Submission</h1>
    
    <?php if (isset($_POST['test_submit'])): ?>
        <div style="background: #d4edda; padding: 10px; margin: 10px 0; border: 1px solid #c3e6cb;">
            Form submitted successfully! Check debug.log for details.
        </div>
    <?php endif; ?>
    
    <form method="post" action="">
        <p>
            <label>Test Field:</label><br>
            <input type="text" name="test_field" value="Test Value">
        </p>
        <p>
            <button type="submit" name="test_submit">Submit Test Form</button>
        </p>
    </form>
    
    <hr>
    
    <h2>Debug Info:</h2>
    <pre>
REQUEST_METHOD: <?php echo $_SERVER['REQUEST_METHOD']; ?>

POST Data: <?php print_r($_POST); ?>

URL: <?php echo $_SERVER['REQUEST_URI']; ?>
    </pre>
</body>
</html>