<?php
require_once(__DIR__ . '/../includes/db.php');
require_once(__DIR__ . '/../includes/navbar.php');
require_once(__DIR__ . '/../includes/auth.php');

RequireLogin();
$currentUserId = (int)($_SESSION["user_id"] ?? 0);

$err = "";
$ok = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = (string)($_POST["action"] ?? "");

    // hozzáadjuk az aktív figyelt dnssekhez
    if ($action === "set_record_active") {
        $recordId = (int)($_POST["record_id"] ?? 0);
        $nextState = (int)($_POST["next_state"] ?? 0);

        if ($recordId <= 0) {
            $err = "Invalid DNS record.";
        } else {

            $query = $conn->prepare(
                "UPDATE dns_records dr
                INNER JOIN zones z ON z.id = dr.zone_id
                SET dr.is_active = ?
                WHERE dr.id = ?
                AND z.user_id = ?"
            );

            $query->bind_param("iii", $nextState, $recordId, $currentUserId);

            if ($query->execute()) {
                $ok = $nextState === 1 ? "DNS record enabled for updater." : "DNS record disabled for updater.";
            } else {
                $err = "Failed to update DNS record state.";
            }
        }
    }
}

// alap recordok betöltése amit a worker loadolt be az adazbazisba
$records = [];

$query = $conn->prepare(
    "SELECT
            dr.id,
            dr.record_name,
            dr.cf_record_id,
            dr.is_active,
            dr.last_known_ip,
            dr.is_proxied,
            z.domain_name,
            z.cf_zone_id,
            dt.type_name
         FROM dns_records dr
         INNER JOIN zones z ON z.id = dr.zone_id
         INNER JOIN dns_types dt ON dt.id = dr.type_id
         WHERE z.user_id = ?
         ORDER BY dr.is_active DESC, z.domain_name ASC, dr.record_name ASC"
);


$query->bind_param("i", $currentUserId);

if (!$query->execute()) {
    $err = "Failed to load DNS records.";
}

$result = $query->get_result();
while ($row = $result->fetch_assoc()) {
    $records[] = $row; // ez a tömb feltöltés megöl why php why
}

$updaterRecords = [];
$cloudflareOnlyRecords = [];

// a két külön tábla itt jön létre.
foreach ($records as $record) {
    if ((int)($record["is_active"] ?? 0) === 1) {
        $updaterRecords[] = $record;
    } else {
        $cloudflareOnlyRecords[] = $record;
    }
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CloudFalre DDNS Panel - Home</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/index.css">
</head>

<body>
    <?php RenderMainNavbar("home"); ?>

    <main class="container py-4">
        <div class="p-4 p-md-5 mb-4 bg-body border rounded-3">
            <h1 class="display-6">DNS Records</h1>
            <p class="lead mb-0">All DNS records synced from Cloudflare for <?= htmlspecialchars((string)($currentUser["username"] ?? "User")) ?>.</p>
        </div>

        <?php if ($err !== ""): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($err) ?></div>
        <?php endif; ?>

        <?php if ($ok !== ""): ?>
            <div class="alert alert-success" role="alert"><?= htmlspecialchars($ok) ?></div>
        <?php endif; ?>

        <div class="row g-3 mb-3">

            <div class="card h-100 border-success-subtle">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Updater Enabled</h2>
                        <span class="badge text-bg-success"><?= count($updaterRecords) ?></span>
                    </div>

                    <?php if (count($updaterRecords) === 0): ?>
                        <p class="text-secondary mb-0">No records are enabled for updater.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Action</th>
                                        <th class="dns-record-col">Record</th>
                                        <th>Type</th>
                                        <th>Domain</th>
                                        <th>Last IP</th>
                                        <th>Proxy</th>

                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($updaterRecords as $record): ?>
                                        <tr>
                                            <td>
                                                <form method="post" class="m-0">
                                                    <input type="hidden" name="action" value="set_record_active">
                                                    <input type="hidden" name="record_id" value="<?= (int)$record["id"] ?>">
                                                    <input type="hidden" name="next_state" value="0">
                                                    <button type="submit" class="btn btn-sm btn-outline-warning">Disable</button>
                                                </form>
                                            </td>
                                            <td class="dns-record-col"><?= htmlspecialchars((string)($record["record_name"] ?? "")) ?></td>
                                            <td><span class="badge text-bg-secondary"><?= htmlspecialchars((string)($record["type_name"] ?? "")) ?></span></td>
                                            <td><?= htmlspecialchars((string)($record["domain_name"] ?? "")) ?></td>
                                            <td><?= htmlspecialchars((string)($record["last_known_ip"] ?? "-")) ?></td>
                                            <td>
                                                <?php if ((int)($record["is_proxied"] ?? 0) === 1): ?>
                                                    <img class="cf-proxy-img" src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxMDQgMzkuNSI+PGRlZnM+PHN0eWxlPi5jbHMtMXtmaWxsOiM5OTk7fS5jbHMtMntmaWxsOiNmNjhhMWQ7fS5jbHMtM3tmaWxsOiNmZmY7fTwvc3R5bGU+PC9kZWZzPjx0aXRsZT5Bc3NldCAxPC90aXRsZT48ZyBpZD0iTGF5ZXJfMiIgZGF0YS1uYW1lPSJMYXllciAyIj48ZyBpZD0iTGF5ZXJfMS0yIiBkYXRhLW5hbWU9IkxheWVyIDEiPjxwb2x5Z29uIGNsYXNzPSJjbHMtMSIgcG9pbnRzPSIxMDQgMjAuMTIgOTQgMTAuNjIgOTQgMTYuMTIgMCAxNi4xMiAwIDI0LjEyIDk0IDI0LjEyIDk0IDI5LjYyIDEwNCAyMC4xMiIvPjxwYXRoIGNsYXNzPSJjbHMtMiIgZD0iTTc0LjUsMzljLTIuMDgsMC0xNS40My0uMTMtMjguMzQtLjI1LTEyLjYyLS4xMi0yNS42OC0uMjUtMjcuNjYtLjI1YTgsOCwwLDAsMS0xLTE1LjkzYzAtLjE5LDAtLjM4LDAtLjU3YTkuNDksOS40OSwwLDAsMSwxNC45LTcuODEsMTkuNDgsMTkuNDgsMCwwLDEsMzguMDUsNC42M0ExMC41LDEwLjUsMCwxLDEsNzQuNSwzOVoiLz48cGF0aCBjbGFzcz0iY2xzLTMiIGQ9Ik01MSwxQTE5LDE5LDAsMCwxLDcwLDE5LjU5LDEwLDEwLDAsMSwxLDc0LjUsMzguNWMtNC4xMSwwLTUyLS41LTU2LS41YTcuNSw3LjUsMCwwLDEtLjQ0LTE1QTguNDcsOC40NywwLDAsMSwxOCwyMmE5LDksMCwwLDEsMTQuNjgtN0ExOSwxOSwwLDAsMSw1MSwxbTAtMUEyMCwyMCwwLDAsMCwzMi4xMywxMy40MiwxMCwxMCwwLDAsMCwxNywyMnYuMTRBOC41LDguNSwwLDAsMCwxOC41LDM5YzIsMCwxNSwuMTMsMjcuNjYuMjUsMTIuOTEuMTIsMjYuMjYuMjUsMjguMzQuMjVhMTEsMTEsMCwxLDAtMy42MS0yMS4zOUEyMC4xLDIwLjEsMCwwLDAsNTEsMFoiLz48L2c+PC9nPjwvc3ZnPg==" alt="Proxied">
                                                <?php else: ?>
                                                    <img class="cf-proxy-img" src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCA5MC41IDU5Ij48ZGVmcz48c3R5bGU+LmNscy0xe2ZpbGw6IzkyOTc5Yjt9PC9zdHlsZT48L2RlZnM+PHRpdGxlPkFzc2V0IDI8L3RpdGxlPjxnIGlkPSJMYXllcl8yIiBkYXRhLW5hbWU9IkxheWVyIDIiPjxnIGlkPSJMYXllcl8xLTIiIGRhdGEtbmFtZT0iTGF5ZXIgMSI+PHBhdGggY2xhc3M9ImNscy0xIiBkPSJNNDksMTMuNVYxOUw1OSw5LjUsNDksMFY1LjVINDAuNzhhMTIuNDMsMTIuNDMsMCwwLDAtOS41LDQuNDJMMTcuNjUsMjcuMTZhOC44Myw4LjgzLDAsMCwxLTYuOTEsMy4zNEg1bC01LDhIMTMuMzlhMTEuMjcsMTEuMjcsMCwwLDAsOS00LjQ4TDM1LjA1LDE3LjE4YTkuODEsOS44MSwwLDAsMSw3LjY2LTMuNjhaIi8+PHBhdGggY2xhc3M9ImNscy0xIiBkPSJNODAuNSwzOUExMCwxMCwwLDAsMCw3Niw0MC4wOWExOSwxOSwwLDAsMC0zNy4zLTQuNTdBOSw5LDAsMCwwLDI0LDQyLjVhOC40Nyw4LjQ3LDAsMCwwLC4wNiwxLDcuNSw3LjUsMCwwLDAsLjQ0LDE1YzQsMCw1MS44OS41LDU2LC41YTEwLDEwLDAsMCwwLDAtMjBaIi8+PC9nPjwvZz48L3N2Zz4=" alt="Non proxied">
                                                <?php endif; ?>
                                            </td>

                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>



            <div class="card h-100 border-secondary-subtle">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Cloudflare Only</h2>
                        <span class="badge text-bg-secondary"><?= count($cloudflareOnlyRecords) ?></span>
                    </div>

                    <?php if (count($cloudflareOnlyRecords) === 0): ?>
                        <p class="text-secondary mb-0">All synced records are enabled for updater.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Action</th>
                                        <th class="dns-record-col">Record</th>
                                        <th>Type</th>
                                        <th>Domain</th>
                                        <th>IP</th>
                                        <th>Proxy</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cloudflareOnlyRecords as $record): ?>
                                        <tr>
                                            <td>
                                                <form method="post" class="m-0">
                                                    <input type="hidden" name="action" value="set_record_active">
                                                    <input type="hidden" name="record_id" value="<?= (int)$record["id"] ?>">
                                                    <input type="hidden" name="next_state" value="1">
                                                    <button type="submit" class="btn btn-sm btn-outline-success">Enable</button>
                                                </form>
                                            </td>
                                            <td class="dns-record-col"><?= htmlspecialchars((string)($record["record_name"] ?? "")) ?></td>
                                            <td><span class="badge text-bg-secondary"><?= htmlspecialchars((string)($record["type_name"] ?? "")) ?></span></td>
                                            <td><?= htmlspecialchars((string)($record["domain_name"] ?? "")) ?></td>
                                            <td><?= htmlspecialchars((string)($record["last_known_ip"] ?? "- - - -")) ?></td>
                                            <td>
                                                <?php if ((int)($record["is_proxied"] ?? 0) === 1): ?>
                                                    <!-- Cloudflare panelről szedett data imagek okosba -->
                                                    <img class="cf-proxy-img" src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxMDQgMzkuNSI+PGRlZnM+PHN0eWxlPi5jbHMtMXtmaWxsOiM5OTk7fS5jbHMtMntmaWxsOiNmNjhhMWQ7fS5jbHMtM3tmaWxsOiNmZmY7fTwvc3R5bGU+PC9kZWZzPjx0aXRsZT5Bc3NldCAxPC90aXRsZT48ZyBpZD0iTGF5ZXJfMiIgZGF0YS1uYW1lPSJMYXllciAyIj48ZyBpZD0iTGF5ZXJfMS0yIiBkYXRhLW5hbWU9IkxheWVyIDEiPjxwb2x5Z29uIGNsYXNzPSJjbHMtMSIgcG9pbnRzPSIxMDQgMjAuMTIgOTQgMTAuNjIgOTQgMTYuMTIgMCAxNi4xMiAwIDI0LjEyIDk0IDI0LjEyIDk0IDI5LjYyIDEwNCAyMC4xMiIvPjxwYXRoIGNsYXNzPSJjbHMtMiIgZD0iTTc0LjUsMzljLTIuMDgsMC0xNS40My0uMTMtMjguMzQtLjI1LTEyLjYyLS4xMi0yNS42OC0uMjUtMjcuNjYtLjI1YTgsOCwwLDAsMS0xLTE1LjkzYzAtLjE5LDAtLjM4LDAtLjU3YTkuNDksOS40OSwwLDAsMSwxNC45LTcuODEsMTkuNDgsMTkuNDgsMCwwLDEsMzguMDUsNC42M0ExMC41LDEwLjUsMCwxLDEsNzQuNSwzOVoiLz48cGF0aCBjbGFzcz0iY2xzLTMiIGQ9Ik01MSwxQTE5LDE5LDAsMCwxLDcwLDE5LjU5LDEwLDEwLDAsMSwxLDc0LjUsMzguNWMtNC4xMSwwLTUyLS41LTU2LS41YTcuNSw3LjUsMCwwLDEtLjQ0LTE1QTguNDcsOC40NywwLDAsMSwxOCwyMmE5LDksMCwwLDEsMTQuNjgtN0ExOSwxOSwwLDAsMSw1MSwxbTAtMUEyMCwyMCwwLDAsMCwzMi4xMywxMy40MiwxMCwxMCwwLDAsMCwxNywyMnYuMTRBOC41LDguNSwwLDAsMCwxOC41LDM5YzIsMCwxNSwuMTMsMjcuNjYuMjUsMTIuOTEuMTIsMjYuMjYuMjUsMjguMzQuMjVhMTEsMTEsMCwxLDAtMy42MS0yMS4zOUEyMC4xLDIwLjEsMCwwLDAsNTEsMFoiLz48L2c+PC9nPjwvc3ZnPg==" alt="Proxied">
                                                <?php else: ?>
                                                    <img class="cf-proxy-img" src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCA5MC41IDU5Ij48ZGVmcz48c3R5bGU+LmNscy0xe2ZpbGw6IzkyOTc5Yjt9PC9zdHlsZT48L2RlZnM+PHRpdGxlPkFzc2V0IDI8L3RpdGxlPjxnIGlkPSJMYXllcl8yIiBkYXRhLW5hbWU9IkxheWVyIDIiPjxnIGlkPSJMYXllcl8xLTIiIGRhdGEtbmFtZT0iTGF5ZXIgMSI+PHBhdGggY2xhc3M9ImNscy0xIiBkPSJNNDksMTMuNVYxOUw1OSw5LjUsNDksMFY1LjVINDAuNzhhMTIuNDMsMTIuNDMsMCwwLDAtOS41LDQuNDJMMTcuNjUsMjcuMTZhOC44Myw4LjgzLDAsMCwxLTYuOTEsMy4zNEg1bC01LDhIMTMuMzlhMTEuMjcsMTEuMjcsMCwwLDAsOS00LjQ4TDM1LjA1LDE3LjE4YTkuODEsOS44MSwwLDAsMSw3LjY2LTMuNjhaIi8+PHBhdGggY2xhc3M9ImNscy0xIiBkPSJNODAuNSwzOUExMCwxMCwwLDAsMCw3Niw0MC4wOWExOSwxOSwwLDAsMC0zNy4zLTQuNTdBOSw5LDAsMCwwLDI0LDQyLjVhOC40Nyw4LjQ3LDAsMCwwLC4wNiwxLDcuNSw3LjUsMCwwLDAsLjQ0LDE1YzQsMCw1MS44OS41LDU2LC41YTEwLDEwLDAsMCwwLDAtMjBaIi8+PC9nPjwvZz48L3N2Zz4=" alt="Non proxied">
                                                <?php endif; ?>
                                            </td>

                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>

</html>