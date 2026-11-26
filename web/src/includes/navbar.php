<?php

function RenderMainNavbar(string $activePage = ""): void {
	$currentUserRole = (string)($_SESSION["user_role"] ?? "");
	$username = (string)($_SESSION["username"] ?? "User");
	$roleName = $currentUserRole !== "" ? $currentUserRole : "user";
	$isPrivileged = in_array($currentUserRole, ["owner", "admin"], true);

	$navItems = [
		["label" => "Home", "href" => "index.php", "key" => "home"],
		["label" => "Profile", "href" => "profile.php", "key" => "profile"],
		["label" => "Settings", "href" => "settings.php", "key" => "settings"],
		["label" => "Logs", "href" => "logs.php", "key" => "logs"],
	];

	if ($isPrivileged) {
		$navItems[] = ["label" => "Admin", "href" => "admin.php", "key" => "admin"];
	}

	$dropdownItems = [
		["label" => "Profile", "href" => "profile.php"],
		["label" => "Settings", "href" => "settings.php"],
		["label" => "Logs", "href" => "logs.php"],
	];

	if ($isPrivileged) {
		$dropdownItems[] = ["label" => "Admin", "href" => "admin.php"];
	}

	?>
	<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
		<div class="container">
			<a class="navbar-brand fw-semibold" href="index.php">Cloudflare DDNS</a>
			<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
				<span class="navbar-toggler-icon"></span>
			</button>

			<div class="collapse navbar-collapse" id="mainNavbar">
				<ul class="navbar-nav me-auto mb-2 mb-lg-0">
					<?php foreach ($navItems as $item): ?>
						<li class="nav-item">
							<a class="nav-link <?= $activePage === $item["key"] ? "active" : "" ?>" href="<?= htmlspecialchars($item["href"]) ?>"><?= htmlspecialchars($item["label"]) ?></a>
						</li>
					<?php endforeach; ?>
				</ul>

				<div class="dropdown">
					<button class="btn btn-outline-light dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
						<?= htmlspecialchars($username) ?> <span class="text-secondary">/</span> <?= htmlspecialchars($roleName) ?>
					</button>
					<ul class="dropdown-menu dropdown-menu-end">
						<li class="dropdown-header">
							<div class="fw-semibold"><?= htmlspecialchars($username) ?></div>
							<div class="small text-secondary text-uppercase"><?= htmlspecialchars($roleName) ?></div>
						</li>
						<li><hr class="dropdown-divider"></li>
						<li>
							<button type="button" class="dropdown-item" id="theme-toggle-btn">Mode: Light</button>
						</li>
						<li><hr class="dropdown-divider"></li>
						<?php foreach ($dropdownItems as $item): ?>
							<li><a class="dropdown-item" href="<?= htmlspecialchars($item["href"]) ?>"><?= htmlspecialchars($item["label"]) ?></a></li>
						<?php endforeach; ?>
						<li><hr class="dropdown-divider"></li>
						<li><a class="dropdown-item text-danger" href="logout.php">Logout</a></li>
					</ul>
				</div>
			</div>
		</div>
	</nav>
	<script src="assets/js/darkmode.js"></script>
	<?php
}

