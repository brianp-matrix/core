<?php
/*
Gibbon: the flexible, open school platform
Founded by Ross Parker at ICHK Secondary. Built by Ross Parker, Sandra Kuipers and the Gibbon community (https://gibbonedu.org/about/)
Copyright © 2010, Gibbon Foundation
Gibbon™, Gibbon Education Ltd. (Hong Kong)

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program. If not, see <http://www.gnu.org/licenses/>.
*/

/*
Keycloak User Sync Script
--------------------------
Syncs active Gibbon users to Keycloak via the Admin REST API.

- Creates new Keycloak users for active Gibbon users that don't yet exist
- Disables Keycloak users whose Gibbon status is no longer active
- New users are prompted to set a password on first Keycloak login

Configuration:
  Set the following environment variables (or edit the defaults below):
    KEYCLOAK_URL        - Base URL of Keycloak (default: https://keycloak.ddev.site)
    KEYCLOAK_REALM      - Target realm (default: gibbon)
    KEYCLOAK_ADMIN_USER - Admin username (default: admin)
    KEYCLOAK_ADMIN_PASS - Admin password (default: admin)
    KEYCLOAK_CLIENT_ID  - Admin CLI client ID (default: admin-cli)

Usage:
  cd /path/to/gibbon && php cli/keycloak_syncUsers.php
  Or via cron with remoteCLIKey:
  curl "https://gibbon.ddev.site/cli/keycloak_syncUsers.php?remoteCLIKey=YOUR_KEY"
*/

use Gibbon\Domain\System\SettingGateway;

require getcwd().'/../gibbon.php';

// Check for CLI, so this cannot be run through browser
$remoteCLIKey = $container->get(SettingGateway::class)->getSettingByScope('System Admin', 'remoteCLIKey');
$remoteCLIKeyInput = $_GET['remoteCLIKey'] ?? null;
if (!(isCommandLineInterface() || ($remoteCLIKey != '' && $remoteCLIKey == $remoteCLIKeyInput))) {
    echo __('This script cannot be run from a browser, only via CLI.');
    exit(1);
}

// Keycloak configuration
$keycloakUrl      = getenv('KEYCLOAK_URL') ?: 'http://ddev-gibbon-keycloak:8080';
$keycloakRealm    = getenv('KEYCLOAK_REALM') ?: 'greenshift';
$keycloakAdmin    = getenv('KEYCLOAK_ADMIN_USER') ?: 'admin';
$keycloakPassword = getenv('KEYCLOAK_ADMIN_PASS') ?: 'admin';
$keycloakClientId = getenv('KEYCLOAK_CLIENT_ID') ?: 'admin-cli';

// --- Helper functions ---

function keycloakGetAdminToken(string $url, string $clientId, string $username, string $password): ?string
{
    $tokenUrl = "{$url}/realms/master/protocol/openid-connect/token";
    $response = keycloakRequest('POST', $tokenUrl, null, http_build_query([
        'client_id'  => $clientId,
        'username'   => $username,
        'password'   => $password,
        'grant_type' => 'password',
    ]), 'application/x-www-form-urlencoded');

    return $response['access_token'] ?? null;
}

function keycloakGetUsers(string $url, string $realm, string $token): array
{
    $users = [];
    $first = 0;
    $max = 100;

    // Paginate through all Keycloak users
    while (true) {
        $endpoint = "{$url}/admin/realms/{$realm}/users?first={$first}&max={$max}";
        $batch = keycloakRequest('GET', $endpoint, $token);

        if (!is_array($batch) || empty($batch)) {
            break;
        }

        foreach ($batch as $user) {
            if (is_array($user) && isset($user['username'])) {
                $users[] = $user;
            }
        }

        if (count($batch) < $max) {
            break;
        }

        $first += $max;
    }

    return $users;
}

function keycloakCreateUser(string $url, string $realm, string $token, array $userData): bool
{
    $endpoint = "{$url}/admin/realms/{$realm}/users";
    $payload = json_encode($userData);
    $result = keycloakRequest('POST', $endpoint, $token, $payload, 'application/json', true);

    if ($result !== 201) {
        // Fetch the error body for diagnostics
        $errorBody = keycloakRequest('POST', $endpoint, $token, $payload);
        if (is_array($errorBody) && isset($errorBody['errorMessage'])) {
            echo "    Keycloak: {$errorBody['errorMessage']}\n";
        } elseif (is_array($errorBody) && isset($errorBody['error'])) {
            echo "    Keycloak: {$errorBody['error']}\n";
        }
    }

    return $result === 201;
}

function keycloakUpdateUser(string $url, string $realm, string $token, string $userId, array $userData): bool
{
    $endpoint = "{$url}/admin/realms/{$realm}/users/{$userId}";
    $payload = json_encode($userData);
    $result = keycloakRequest('PUT', $endpoint, $token, $payload, 'application/json', true);

    return $result === 204;
}

function keycloakRequest(string $method, string $url, ?string $token, ?string $body = null, string $contentType = 'application/json', bool $returnHttpCode = false)
{
    $ch = curl_init($url);

    $headers = [];
    if ($token) {
        $headers[] = "Authorization: Bearer {$token}";
    }
    if ($body !== null) {
        $headers[] = "Content-Type: {$contentType}";
    }

    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => false, // ddev uses self-signed certs
    ]);

    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        echo "  cURL error: {$error}\n";
        return $returnHttpCode ? 0 : null;
    }

    if ($returnHttpCode) {
        return $httpCode;
    }

    return json_decode($response, true);
}

// --- Main sync logic ---

echo "Keycloak User Sync\n";
echo str_repeat('-', 40)."\n";

// 1. Get admin token
echo "Authenticating with Keycloak... ";
$token = keycloakGetAdminToken($keycloakUrl, $keycloakClientId, $keycloakAdmin, $keycloakPassword);
if (!$token) {
    echo "FAILED\n";
    echo "Could not obtain Keycloak admin token. Check credentials and URL.\n";
    exit(1);
}
echo "OK\n";

// 2. Fetch all active Gibbon users who can log in
echo "Fetching Gibbon users... ";
$sql = "SELECT gibbonPersonID, username, firstName, surname, email, status, canLogin
        FROM gibbonPerson
        WHERE username IS NOT NULL AND username != ''
        ORDER BY gibbonPersonID";
$result = $pdo->select($sql);
$gibbonUsers = $result->fetchAll();
echo count($gibbonUsers)." found\n";

// 3. Fetch all existing Keycloak users in the realm
echo "Fetching Keycloak users... ";
$keycloakUsers = keycloakGetUsers($keycloakUrl, $keycloakRealm, $token);
echo count($keycloakUsers)." found\n";

// Index Keycloak users by username for fast lookup
$keycloakByUsername = [];
foreach ($keycloakUsers as $kcUser) {
    $keycloakByUsername[strtolower($kcUser['username'])] = $kcUser;
}

// 4. Sync
$created = 0;
$updated = 0;
$disabled = 0;
$enabled = 0;
$skipped = 0;
$errors = 0;

echo "\nSyncing...\n";

foreach ($gibbonUsers as $gibbonUser) {
    $username = strtolower($gibbonUser['username']);
    $isActive = ($gibbonUser['status'] === 'Full' || $gibbonUser['status'] === 'Expected')
                && $gibbonUser['canLogin'] === 'Y';

    if (isset($keycloakByUsername[$username])) {
        // User exists in Keycloak — check if enabled state needs updating
        $kcUser = $keycloakByUsername[$username];

        // Check if profile fields need updating
        $updates = [];
        if (($gibbonUser['email'] ?: null) !== ($kcUser['email'] ?? null)) {
            $updates['email'] = $gibbonUser['email'] ?: null;
        }
        if ($gibbonUser['firstName'] !== ($kcUser['firstName'] ?? '')) {
            $updates['firstName'] = $gibbonUser['firstName'];
        }
        if ($gibbonUser['surname'] !== ($kcUser['lastName'] ?? '')) {
            $updates['lastName'] = $gibbonUser['surname'];
        }

        if ($isActive && !$kcUser['enabled']) {
            $updates['enabled'] = true;
            if (keycloakUpdateUser($keycloakUrl, $keycloakRealm, $token, $kcUser['id'], $updates)) {
                echo "  ENABLED:  {$username}\n";
                $enabled++;
            } else {
                echo "  ERROR enabling: {$username}\n";
                $errors++;
            }
        } elseif (!$isActive && $kcUser['enabled']) {
            $updates['enabled'] = false;
            if (keycloakUpdateUser($keycloakUrl, $keycloakRealm, $token, $kcUser['id'], $updates)) {
                echo "  DISABLED: {$username}\n";
                $disabled++;
            } else {
                echo "  ERROR disabling: {$username}\n";
                $errors++;
            }
        } elseif (!empty($updates)) {
            if (keycloakUpdateUser($keycloakUrl, $keycloakRealm, $token, $kcUser['id'], $updates)) {
                echo "  UPDATED:  {$username} (".implode(', ', array_keys($updates)).")\n";
                $updated++;
            } else {
                echo "  ERROR updating: {$username}\n";
                $errors++;
            }
        } else {
            $skipped++;
        }

        // Remove from index so we can detect orphaned Keycloak users later
        unset($keycloakByUsername[$username]);
    } elseif ($isActive) {
        // Active user not in Keycloak — create them
        $userData = [
            'username'        => $gibbonUser['username'],
            'email'           => $gibbonUser['email'] ?: null,
            'firstName'       => $gibbonUser['firstName'],
            'lastName'        => $gibbonUser['surname'],
            'enabled'         => true,
            'requiredActions' => ['UPDATE_PASSWORD'],
        ];

        if (keycloakCreateUser($keycloakUrl, $keycloakRealm, $token, $userData)) {
            echo "  CREATED:  {$username}\n";
            $created++;
        } else {
            echo "  ERROR creating: {$username}\n";
            $errors++;
        }
    } else {
        // Inactive user not in Keycloak — nothing to do
        $skipped++;
    }
}

// 5. Report orphaned Keycloak users (exist in KC but not in Gibbon)
$orphaned = count($keycloakByUsername);

echo "\n".str_repeat('-', 40)."\n";
echo "Sync complete:\n";
echo "  Created:  {$created}\n";
echo "  Updated:  {$updated}\n";
echo "  Enabled:  {$enabled}\n";
echo "  Disabled: {$disabled}\n";
echo "  Skipped:  {$skipped} (already in sync)\n";
echo "  Errors:   {$errors}\n";

if ($orphaned > 0) {
    echo "\n  Orphaned Keycloak users (not in Gibbon): {$orphaned}\n";
    foreach ($keycloakByUsername as $kcUser) {
        echo "    - {$kcUser['username']}\n";
    }
}
