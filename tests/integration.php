<?php
// Ejecutar con MariaDB y el servidor de ejemplo en funcionamiento.
declare(strict_types=1);
require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/set.php';
use Dasintranet\Framework\{Api, ApiFree, Db};
$base = $argv[1] ?? 'http://127.0.0.1:8080';
function req(string $base, string $path, string $method = 'GET', ?array $payload = null, ?string $token = null): array {
    $headers = ['Accept: application/json'];
    if ($payload !== null) $headers[] = 'Content-Type: application/json';
    if ($token !== null) $headers[] = 'Authorization: Bearer ' . $token;
    $context = stream_context_create(['http' => ['method'=>$method, 'header'=>implode("\r\n", $headers), 'content'=>$payload===null?'':json_encode($payload, JSON_THROW_ON_ERROR), 'ignore_errors'=>true, 'follow_location'=>0, 'timeout'=>10]]);
    $body = file_get_contents($base.$path, false, $context);
    preg_match('/\s(\d{3})\s/', $http_response_header[0] ?? '', $m);
    return [(int)($m[1]??0), json_decode((string)$body, true)];
}
function verify(bool $ok, string $label): void { if (!$ok) throw new RuntimeException('FAIL '.$label); echo 'OK '.$label.PHP_EOL; }
verify((int)Db::value('SELECT 1')===1,'MariaDB');
$r=req($base,'/api/v1/login','POST',['username'=>'demo','password'=>'demo-local-only']);
verify($r[0]===201 && isset($r[1]['access_token']),'issue token');
$token=$r[1]['access_token']; $id=null;
try {
    verify(req($base,'/api/v1/profile','GET',null,$token)[0]===200,'bearer profile');
    $email='integration-'.bin2hex(random_bytes(6)).'@example.com';
    $r=req($base,'/api/users','POST',['name'=>'Integration','email'=>$email,'active'=>1],$token);
    verify($r[0]===201 && isset($r[1]['id']),'create'); $id=$r[1]['id'];
    verify(req($base,'/api/users/'.$id,'GET',null,$token)[0]===200,'read');
    verify(req($base,'/api/users/'.$id,'PATCH',['name'=>'Patched'],$token)[1]['name']==='Patched','patch');
    verify(req($base,'/api/users/'.$id,'PUT',['name'=>'Updated','email'=>$email,'active'=>0],$token)[0]===200,'put');
    verify(req($base,'/api/users','POST',['name'=>'Duplicate','email'=>$email],$token)[0]===409,'duplicate');
    verify(req($base,'/api/users/'.$id,'DELETE',null,$token)[0]===204,'delete'); $id=null;
    foreach ([new Api(),new ApiFree()] as $client) {
        if($client instanceof ApiFree){$client->shareSession=false;$client->bodyEncoding='json';}
        $client->exec(getenv('DEMO_FIXTURE_URL')?:'http://127.0.0.1:8090/','POST',['test'=>true]);
        verify($client->status===200,'HTTP '.get_class($client));
    }
} finally {
    if ($id!==null) req($base,'/api/users/'.$id,'DELETE',null,$token);
    verify(req($base,'/api/v1/logout','POST',null,$token)[0]===204,'revoke');
}
verify(req($base,'/api/v1/profile','GET',null,$token)[0]===401,'revoked token denied');
