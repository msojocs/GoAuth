<?php
header('Content-Type: application/json');
header('Cache-Control: no-store');

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$routes = array('/v2/qrcode', '/v2/site', '/v2/authorize', '/v2/result');

if (in_array($path, array('/qrcode', '/verify', '/getreferer', '/login', '/goauth'), true)) {
    http_response_code(410);
    echo json_encode(array('code' => 410, 'msg' => '旧版扫码协议已停用'));
    exit;
}

if (!in_array($path, $routes, true)) {
    http_response_code(404);
    echo json_encode(array('code' => 404));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(array('code' => 405));
    exit;
}

if (!function_exists('apcu_enabled') || !apcu_enabled()) {
    http_response_code(503);
    echo json_encode(array('code' => 503, 'msg' => 'GoAuth requires APCu'));
    exit;
}

require_once __DIR__ . '/goauth_server/load.php';
require_once __DIR__ . '/goauth_server/flow.php';

$scene = $_POST['scene'] ?? null;
switch ($path) {
    case '/v2/qrcode':
        $result = goauth_issue($_POST['site'] ?? null);
        break;
    case '/v2/site':
        $result = goauth_site($scene);
        break;
    case '/v2/authorize':
        $result = goauth_authorize($scene, $_POST['code'] ?? null);
        break;
    case '/v2/result':
        $result = goauth_result($scene, $_POST['poll'] ?? null, ($_POST['claim'] ?? '') === '1');
        break;
}
echo json_encode($result);
