<?php
require_once(__DIR__ . '/../includes/db.php');
require_once(__DIR__ . '/../includes/navbar.php');
require_once(__DIR__ . '/../includes/auth.php');

RequireLogin();

?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CloudFalre DDNS Panel - Logs</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/index.css">
</head>

<body>
    <?php RenderMainNavbar("logs"); ?>
    <main class="container py-4">
        <h1 class="h3 mb-3">Logs</h1>
        <p class="text-secondary mb-0">This page is ready for your activity and audit log list. The navigation and profile menu now come from a shared component include.</p>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>

</html>