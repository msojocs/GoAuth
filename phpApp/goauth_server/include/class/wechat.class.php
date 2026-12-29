<?php
class WeChat_MiNi {
    public function getOpenId($code) {
        $response = $this->request('https://api.weixin.qq.com/sns/jscode2session', array(
            'appid' => APP_ID,
            'secret' => APP_SECRET,
            'js_code' => $code,
            'grant_type' => 'authorization_code',
        ));
        $identity = $response !== null ? json_decode($response, true) : null;
        if (!is_array($identity) || !empty($identity['errcode'])) {
            return null;
        }
        return $identity['openid'] ?? null;
    }

    public function codeGetUnlimited($scene) {
        $response = $this->request('https://api.weixin.qq.com/cgi-bin/token', array(
            'appid' => APP_ID,
            'secret' => APP_SECRET,
            'grant_type' => 'client_credential',
        ));
        $token = $response !== null ? json_decode($response, true) : null;
        if (empty($token['access_token']) || !is_string($token['access_token'])) {
            return null;
        }

        $image = $this->request('https://api.weixin.qq.com/wxa/getwxacodeunlimit', array(
            'access_token' => $token['access_token'],
        ), json_encode(array('scene' => $scene)));
        if ($image === null || strlen($image) > 1048576) {
            return null;
        }
        if (strncmp($image, "\x89PNG\r\n\x1a\n", 8) === 0) {
            $mime = 'image/png';
        } elseif (strncmp($image, "\xff\xd8\xff", 3) === 0) {
            $mime = 'image/jpeg';
        } else {
            return null;
        }
        return 'data:' . $mime . ';base64,' . base64_encode($image);
    }

    private function request($url, $query, $body = null) {
        if (APP_ID === '' || APP_SECRET === '') {
            return null;
        }
        $handle = curl_init($url . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986));
        curl_setopt_array($handle, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 6,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false,
        ));
        if ($body !== null) {
            curl_setopt($handle, CURLOPT_POST, true);
            curl_setopt($handle, CURLOPT_POSTFIELDS, $body);
            curl_setopt($handle, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
        }
        $response = curl_exec($handle);
        $status = curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);
        return $status === 200 && is_string($response) ? $response : null;
    }
}
