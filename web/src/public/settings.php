<?php
require_once(__DIR__ . '/../includes/db.php');
require_once(__DIR__ . '/../includes/navbar.php');
require_once(__DIR__ . '/../includes/auth.php');

RequireLogin();
$currentUserId = (int)($_SESSION["user_id"] ?? 0);

$err = "";
$ok = "";

$currentApiToken = "";
$tokenQuery = $conn->prepare("SELECT cf_api_token FROM users WHERE id = ? LIMIT 1");
if ($tokenQuery) {
	$tokenQuery->bind_param("i", $currentUserId);
	if ($tokenQuery->execute()) {
		$tokenResult = $tokenQuery->get_result();
		$tokenRow = $tokenResult->fetch_assoc();
		$currentApiToken = (string)($tokenRow["cf_api_token"] ?? "");
	}
}

$zones = [];
$zonesQuery = $conn->prepare("SELECT id, domain_name, cf_zone_id FROM zones WHERE user_id = ? ORDER BY id ASC");
if ($zonesQuery) {
	$zonesQuery->bind_param("i", $currentUserId);
	if ($zonesQuery->execute()) {
		$zonesResult = $zonesQuery->get_result();
		while ($row = $zonesResult->fetch_assoc()) {
			$zones[] = $row;
		}
	}
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
	$action = (string)($_POST["action"] ?? "");

	if ($action === "update_password") {
		$oldPassword = (string)($_POST["old_password"] ?? "");
		$newPassword = (string)($_POST["new_password"] ?? "");
		$newPasswordConfirm = (string)($_POST["new_password_confirm"] ?? "");

		if ($oldPassword === "" || $newPassword === "" || $newPasswordConfirm === "") {
			$err = "All password fields are required";
		} elseif ($newPassword !== $newPasswordConfirm) {
			$err = "New passwords do not match";
		} elseif (strlen($newPassword) > 255) {
			$err = "New password is too long";
		} else {

			$passwordQuery = $conn->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");

			if (!$passwordQuery) {
				$err = "Failed to prepare password check";
			} else {

				$passwordQuery->bind_param("i", $currentUserId);

				if (!$passwordQuery->execute()) {
					$err = "Failed to verify current password";
				} else {
					$passwordResult = $passwordQuery->get_result();
					$passwordRow = $passwordResult->fetch_assoc();

					$currentPasswordHash = (string)($passwordRow["password"] ?? "");

					if ($currentPasswordHash === "" || !password_verify($oldPassword, $currentPasswordHash)) {
						$err = "Current password is incorrect";

					} else {
						$newPasswordHash = password_hash($newPassword, PASSWORD_ARGON2ID);
						$updatePasswordQuery = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");

						if (!$updatePasswordQuery) {
							$err = "Failed to prepare password update";

						} else {
							$updatePasswordQuery->bind_param("si", $newPasswordHash, $currentUserId);
							if ($updatePasswordQuery->execute()) {
								$ok = "Password updated successfully";
							} else {
								$err = "Failed to update password";
							}
						}
					}
				}
			}
		}
	}

	if ($action === "update_api_token") {
		$newApiToken = trim((string)($_POST["cf_api_token"] ?? ""));

		if ($newApiToken === "") {
			$err = "API token is required";
		} elseif (strlen($newApiToken) > 255) {
			$err = "API token is too long";
		} else {

			$updateTokenQuery = $conn->prepare("UPDATE users SET cf_api_token = ? WHERE id = ?");
			if ($updateTokenQuery) {
				$updateTokenQuery->bind_param("si", $newApiToken, $currentUserId);

				if ($updateTokenQuery->execute()) {
					$ok = "API token saved successfully";
					$currentApiToken = $newApiToken;
				} else {
					$err = "Failed to save API token";
				}
			} else {
				$err = "Failed to prepare API token update";
			}
		}
	}
}

// cenzurazott api token a placeholderhez
$echoApiToken = substr($currentApiToken, 0, 4) . 
	str_repeat("*", max(0, strlen($currentApiToken) - 8)) . 
	substr($currentApiToken, -4);
?>

<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>CloudFalre DDNS Panel - Settings</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
	<link rel="stylesheet" href="assets/css/index.css">
</head>

<body>
	<?php RenderMainNavbar("settings"); ?>
	<main class="container py-4">
		<h1 class="h3 mb-3">Settings</h1>
		<?php if ($err !== ""): ?>
			<div class="alert alert-danger" role="alert"><?= htmlspecialchars($err) ?></div>
		<?php endif; ?>

		<?php if ($ok !== ""): ?>
			<div class="alert alert-success" role="alert"><?= htmlspecialchars($ok) ?></div>
		<?php endif; ?>

		<div class="row g-3 mb-3">
			<div class="col-12 col-lg-6">
				<div class="card h-100">
					<div class="card-body">
						<h2 class="h5 mb-3">Password update</h2>
						<form method="post" class="d-grid gap-3">
							<input type="hidden" name="action" value="update_password">

							<div>
								<label for="old_password" class="form-label">Current Password</label>
								<input
									type="password"
									class="form-control"
									id="old_password"
									name="old_password"
									autocomplete="current-password"
									required>
							</div>

							<div>
								<label for="new_password" class="form-label">New Password</label>
								<input
									type="password"
									class="form-control"
									id="new_password"
									name="new_password"
									autocomplete="new-password"
									required>
							</div>

							<div>
								<label for="new_password_confirm" class="form-label">Confirm New Password</label>
								<input
									type="password"
									class="form-control"
									id="new_password_confirm"
									name="new_password_confirm"
									autocomplete="new-password"
									required>
							</div>

							<button type="submit" class="btn btn-primary">Update Password</button>
						</form>
					</div>
				</div>
			</div>

			<div class="col-12 col-lg-6">
				<div class="card h-100">
					<div class="card-body">
						<h2 class="h5 mb-3">Cloudflare API token</h2>
						<p class="small text-secondary mb-3">
							This token is used to automatically sync all domains that belong to this user.
						</p>
						<form method="post" class="d-grid gap-3">
							<input type="hidden" name="action" value="update_api_token">

							<div>
								<label for="cf_api_token" class="form-label">API Token</label>
								<input
									type="password"
									class="form-control"
									id="cf_api_token"
									name="cf_api_token"
									maxlength="255"
									placeholder="<?= htmlspecialchars($echoApiToken) ?>"
									required>
							</div>

							<button type="submit" class="btn btn-primary">Save Token</button>
						</form>
					</div>
				</div>
			</div>
		</div>

		<div class="card mb-3">
			<div class="card-body">
				<div class="d-flex flex-column flex-md-row justify-content-between gap-2 align-items-md-center mb-3">
					<div>
						<h2 class="h5 mb-1">Domains</h2>
						<p class="small text-secondary mb-0">Domains and Zone IDs are synced automatically from Cloudflare.</p>
					</div>
					<span class="badge text-bg-secondary"><?= count($zones) ?> domain(s)</span>
				</div>

				<?php if (count($zones) === 0): ?>
					<div class="alert alert-info mb-0" role="alert">No domains synced yet for this user.</div>
				<?php else: ?>
					<div class="table-responsive">
						<table class="table table-striped align-middle mb-0">
							<thead>
								<tr>
									<th>Domain</th>
									<th>Cloudflare Zone ID</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($zones as $zone): ?>
									<tr>
										<td><?= htmlspecialchars((string)($zone["domain_name"] ?? "")) ?></td>
										<td><code><?= htmlspecialchars((string)($zone["cf_zone_id"] ?? "")) ?></code></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</main>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>

</html>
