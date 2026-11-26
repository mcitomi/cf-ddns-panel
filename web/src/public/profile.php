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
	<title>CloudFalre DDNS Panel - Profile</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
	<link rel="stylesheet" href="assets/css/index.css">
</head>

<body>
	<?php RenderMainNavbar("profile"); ?>
	<main class="container py-4">
		<h1 class="h3 mb-3">Profile</h1>
		<div class="card">
			<div class="card-body">
				<p class="mb-2"><strong>Username:</strong> <?= htmlspecialchars((string)($_SESSION["username"] ?? "")) ?></p>
				<p class="mb-2"><strong>Role:</strong> <?= htmlspecialchars((string)($_SESSION["user_role"] ?? "")) ?></p>
				<p class="mb-2"><strong>Status:</strong> <?= htmlspecialchars((string)($_SESSION["user_status"] ?? "")) ?></p>
				<p class="mb-2"><strong>Created at:</strong> <?= htmlspecialchars((string)($_SESSION["user_created_at"] ?? "")) ?></p>
				<p class="mb-0"><strong>Expires at:</strong> <?= htmlspecialchars((string)($_SESSION["user_expires_at"] ?? "Never")) ?></p>
			</div>
		</div>
	</main>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>

</html>
