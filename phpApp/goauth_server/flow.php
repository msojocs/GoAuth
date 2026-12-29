<?php
const GOAUTH_PENDING = 0;
const GOAUTH_APPROVING = 1;
const GOAUTH_APPROVED = 2;
const GOAUTH_CLAIMED = 3;

function goauth_valid_token($value, $length) {
    return is_string($value) && strlen($value) === $length && preg_match('/\A[0-9a-f]+\z/', $value);
}

function goauth_scene($scene) {
    if (!goauth_valid_token($scene, 32)) {
        return null;
    }
    $record = apcu_fetch('goauth:v2:scene:' . $scene);
    if (!is_array($record) || $record['expires'] <= time()) {
        return null;
    }
    return $record;
}

function goauth_issue($site) {
    if (!is_string($site) || !filter_var($site, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
        return array('code' => 233);
    }

    $scene = bin2hex(random_bytes(16));
    $poll = bin2hex(random_bytes(32));
    $qrcode = (new WeChat_MiNi())->codeGetUnlimited($scene);
    if ($qrcode === null) {
        return array('code' => 201);
    }

    $lifetime = 120;
    $record = array('site' => $site, 'poll_hash' => hash('sha256', $poll), 'expires' => time() + $lifetime);
    if (!apcu_add('goauth:v2:scene:' . $scene, $record, $lifetime) ||
        !apcu_add('goauth:v2:state:' . $scene, GOAUTH_PENDING, $lifetime)) {
        return array('code' => 201);
    }
    return array('code' => 200, 'qrcode' => $qrcode, 'scene' => $scene, 'poll' => $poll);
}

function goauth_site($scene) {
    $record = goauth_scene($scene);
    if (!$record || apcu_fetch('goauth:v2:state:' . $scene) !== GOAUTH_PENDING) {
        return array('code' => 410);
    }
    return array('code' => 200, 'site' => $record['site']);
}

function goauth_authorize($scene, $code) {
    if (!is_string($code) || $code === '' || strlen($code) > 256) {
        return array('code' => 233);
    }

    $record = goauth_scene($scene);
    if (!$record || apcu_fetch('goauth:v2:state:' . $scene) !== GOAUTH_PENDING) {
        return array('code' => 410);
    }

    $openid = (new WeChat_MiNi())->getOpenId($code);
    if (!is_string($openid) || !preg_match('/\A[A-Za-z0-9_-]{1,64}\z/', $openid)) {
        return array('code' => 222);
    }

    $remaining = $record['expires'] - time();
    $state = 'goauth:v2:state:' . $scene;
    if ($remaining <= 0 || !apcu_cas($state, GOAUTH_PENDING, GOAUTH_APPROVING)) {
        return array('code' => 410);
    }
    if (!apcu_add('goauth:v2:identity:' . $scene, $openid, $remaining) || !apcu_cas($state, GOAUTH_APPROVING, GOAUTH_APPROVED)) {
        return array('code' => 201);
    }
    return array('code' => 200);
}

function goauth_result($scene, $poll, $claim) {
    $record = goauth_scene($scene);
    if (!$record || !goauth_valid_token($poll, 64) || !hash_equals($record['poll_hash'], hash('sha256', $poll))) {
        return array('code' => 410);
    }

    $state = 'goauth:v2:state:' . $scene;
    $status = apcu_fetch($state);
    if ($status === GOAUTH_PENDING || $status === GOAUTH_APPROVING) {
        return array('code' => 202);
    }
    $openid = $status === GOAUTH_APPROVED ? apcu_fetch('goauth:v2:identity:' . $scene) : false;
    if (!is_string($openid) || $record['expires'] <= time()) {
        return array('code' => 410);
    }
    if (!$claim) {
        return array('code' => 200);
    }
    if (!apcu_cas($state, GOAUTH_APPROVED, GOAUTH_CLAIMED)) {
        return array('code' => 410);
    }
    apcu_delete('goauth:v2:identity:' . $scene);
    return array('code' => 200, 'app_id' => APP_ID, 'openid' => $openid);
}
