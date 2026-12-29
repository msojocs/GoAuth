<?php
http_response_code(410);
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
echo '旧版 GoAuth 回调演示已停用。请使用 GoAuth v2。';
