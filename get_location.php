<?php
header('Content-Type: application/json');

$ip = $_SERVER['REMOTE_ADDR'];

$response = @file_get_contents("https://ipapi.co/{$ip}/json/");

if ($response === false) {
    $response = @file_get_contents("http://ip-api.com/json/{$ip}");
}

if ($response !== false) {
    $data = json_decode($response, true);
    
    if (isset($data['latitude']) && isset($data['longitude'])) {
        echo json_encode([
            'success' => true,
            'lat' => $data['latitude'],
            'lng' => $data['longitude'],
            'city' => $data['city'] ?? 'Unknown',
            'country' => $data['country_name'] ?? 'Unknown'
        ]);
    } elseif (isset($data['lat']) && isset($data['lon'])) {
        echo json_encode([
            'success' => true,
            'lat' => $data['lat'],
            'lng' => $data['lon'],
            'city' => $data['city'] ?? 'Unknown',
            'country' => $data['country'] ?? 'Unknown'
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid response']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Could not fetch location']);
}
?>