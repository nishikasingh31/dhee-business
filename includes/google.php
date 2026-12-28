<?php
require_once __DIR__ . '/config.php';

function gcal_enabled(): bool
{
    return GOOGLE_CALENDAR_ID !== '' && GOOGLE_KEY_FILE !== '' && is_readable(GOOGLE_KEY_FILE);
}

function gcal_http(string $method, string $url, array $headers, ?string $body = null): array
{
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
    if ($body !== null) curl_setopt($c, CURLOPT_POSTFIELDS, $body);
    $res  = curl_exec($c);
    $code = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
    if ($res === false || $code >= 300) throw new RuntimeException("Google Calendar request failed (HTTP $code)");
    return json_decode($res, true) ?? [];
}

function gcal_token(): string
{
    $key = json_decode(file_get_contents(GOOGLE_KEY_FILE), true);
    $b64 = fn($s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    $t = time();
    $jwt = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])) . '.' . $b64(json_encode([
        'iss' => $key['client_email'], 'scope' => 'https://www.googleapis.com/auth/calendar.events',
        'aud' => 'https://oauth2.googleapis.com/token', 'iat' => $t, 'exp' => $t + 3600]));
    if (!openssl_sign($jwt, $sig, $key['private_key'], OPENSSL_ALGO_SHA256))
        throw new RuntimeException('Could not sign with the Google key');
    return gcal_http('POST', 'https://oauth2.googleapis.com/token',
        ['Content-Type: application/x-www-form-urlencoded'],
        http_build_query(['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                          'assertion' => $jwt . '.' . $b64($sig)]))['access_token'];
}

function gcal_url(string $path = ''): string
{
    return 'https://www.googleapis.com/calendar/v3/calendars/' . rawurlencode(GOOGLE_CALENDAR_ID) . '/events' . $path;
}

/** Creates the event and returns its id. */
function gcal_add(array $b): string
{
    $start = new DateTime($b['slot_date'] . ' ' . $b['slot_time']);
    $end   = (clone $start)->modify('+' . SLOT_MINUTES . ' minutes');
    $online = $b['mode'] === 'online';
    return gcal_http('POST', gcal_url(),
        ['Authorization: Bearer ' . gcal_token(), 'Content-Type: application/json'],
        json_encode([
            'summary'     => ($online ? 'Online' : 'Office') . " meeting: {$b['name']} ({$b['company']})",
            'description' => "Phone: {$b['phone']}\nEmail: " . ($b['email'] ?? '') . ($online && MEETING_LINK ? "\nJoin: " . MEETING_LINK : '')
                             . (!$online && OFFICE_ADDRESS ? "\nOffice address: " . OFFICE_ADDRESS : ''),
            'location'    => $online ? MEETING_LINK : OFFICE_ADDRESS,
            'start' => ['dateTime' => $start->format('c'), 'timeZone' => TIMEZONE],
            'end'   => ['dateTime' => $end->format('c'),   'timeZone' => TIMEZONE],
        ]))['id'];
}

function gcal_delete(string $eventId): void
{
    gcal_http('DELETE', gcal_url('/' . rawurlencode($eventId)), ['Authorization: Bearer ' . gcal_token()]);
}

/** "Add to Google Calendar" link. Works without any setup. */
function gcal_link(array $b, bool $invite = false): string
{
    $start = new DateTime($b['slot_date'] . ' ' . $b['slot_time']);
    $end   = (clone $start)->modify('+' . SLOT_MINUTES . ' minutes');
    // "add" puts the client in the guest list when you create the event.
    $guest = $invite && !empty($b['email']) ? ['add' => $b['email']] : [];
    $details = $b['mode'] === 'online'
        ? (MEETING_LINK ? 'Join here: ' . MEETING_LINK : '')
        : (OFFICE_ADDRESS ? 'Office visit. Our address: ' . OFFICE_ADDRESS : '');
    return 'https://calendar.google.com/calendar/render?' . http_build_query($guest + [
        'action' => 'TEMPLATE',
        'text'   => 'Meeting with Dhee Business Development',
        'dates'  => $start->format('Ymd\THis') . '/' . $end->format('Ymd\THis'),
        'ctz'    => TIMEZONE,
        'details' => $details,
        'location' => $b['mode'] === 'online' ? MEETING_LINK : OFFICE_ADDRESS,
    ]);
}
