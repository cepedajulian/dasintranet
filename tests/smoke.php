<?php
// Ejecutar con la aplicación ya iniciada: php tests/smoke.php [base URL]
declare(strict_types=1);
$base = $argv[1] ?? 'http://127.0.0.1:8080';
$cookie = '';
function call(string $path, string $method = 'GET', ?array $form = null, array $extra = []): array {
    global $base, $cookie;
    $headers = ['Accept: text/html', ...$extra];
    if ($cookie !== '') { $headers[] = 'Cookie: ' . $cookie; }
    if ($form !== null) { $headers[] = 'Content-Type: application/x-www-form-urlencoded'; }
    $context = stream_context_create(['http' => ['method' => $method, 'header' => implode("\r\n", $headers), 'content' => $form === null ? '' : http_build_query($form), 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 5]]);
    $body = file_get_contents($base . $path, false, $context);
    $response = $http_response_header ?? [];
    foreach ($response as $header) {
        if (preg_match('/^Set-Cookie: (DASDEMO=[^;]*)/i', $header, $m)) { $cookie = $m[1]; }
    }
    preg_match('/\s(\d{3})\s/', $response[0] ?? '', $m);
    return [(int) ($m[1] ?? 0), (string) $body, $response];
}
$count = 0;
function check(bool $ok, string $name): void { global $count; if (!$ok) { throw new RuntimeException('FAIL ' . $name); } $count++; echo "OK $name\n"; }
foreach (['/','/helloRender','/helloExtend','/demo/routing','/demo/item/42','/demo/item/new','/demo/controller','/demo/views','/demo/print','/demo/request','/demo/response','/demo/loader','/demo/errors','/api/status','/api/v1/status','/playground'] as $p) { check(call($p)[0]===200, $p); }
check(str_contains(call('/?lang=en')[1], 'A lightweight'), 'English');
check(call('/missing')[0]===404, '404');
check(call('/demo/error/500')[0]===500, '500');
check(call('/api/status','POST')[0]===405, '405');
check(call('/api/status','HEAD')[1]==='', 'HEAD');
check(call('/demo/empty')[0]===204, '204');
check(call('/users')[0]===302, 'protected redirect');
check(call('/api/users')[0]===401, 'API unauthorized');
check(call('/api/v1/profile')[0]===401, 'Bearer required');
check(call('/login','POST',['username'=>'demo','password'=>'demo-local-only'])[0]===403, 'CSRF denied');
function login(string $user): void { $r=call('/login'); preg_match('/name="_token" value="([a-f0-9]+)"/', $r[1], $m); check(isset($m[1]),'CSRF issued'); check(call('/login','POST',['username'=>$user,'password'=>'demo-local-only','_token'=>$m[1]])[0]===303,'login '.$user); }
login('viewer');
check(call('/profile')[0]===200, 'viewer profile');
check(call('/users')[0]===403, 'viewer denied admin');
check(call('/api/users')[0]===403, 'viewer denied API');
$cookie=''; login('demo');
check(call('/users')[0]===200, 'admin CRUD view');
check(call('/profile')[0]===200, 'admin profile');
check(call('/api/users','POST',['name'=>'x'])[0]===403,'API CSRF denied');
check(call('/demo/clients')[0]===200,'HTTP clients view');
check(call('/demo/files')[0]===200,'file view');
echo "$count checks passed\n";
