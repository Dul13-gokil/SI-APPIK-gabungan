<?php

$sourceRoot = getenv('AUDIT_APP_ROOT') ?: dirname(__DIR__);
$vendorRoot = getenv('AUDIT_VENDOR_ROOT') ?: $sourceRoot . '/vendor';
$storageRoot = getenv('AUDIT_STORAGE') ?: sys_get_temp_dir() . '/si-appik-audit-storage';

$loader = require $vendorRoot . '/autoload.php';
$loader->setPsr4('App\\', $sourceRoot . '/app');
// Image produksi memakai autoload optimized: classmap Composer tetap menunjuk kelas image,
// jadi setiap kelas App\ harus dipetakan ulang ke checkout yang sedang diuji.
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($sourceRoot . '/app')) as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $relative = substr($file->getPathname(), strlen($sourceRoot . '/app/'), -4);
        $loader->addClassMap(['App\\' . str_replace('/', '\\', $relative) => $file->getPathname()]);
    }
}

// Bootstrap, routes, config, dan provider berasal dari checkout, bukan dari image.
$app = require $sourceRoot . '/bootstrap/app.php';
$app->useStoragePath($storageRoot);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Domain\Complaints\Exceptions\FieldTaskAuthorizationException;
use App\Domain\Complaints\Services\FieldTaskAuthorizer;
use App\Domain\Complaints\Services\WorkflowService;
use App\Models\Complaint;
use App\Models\Disposition;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

if ($app->environment() !== 'testing' || config('database.default') !== 'sqlite'
    || config('database.connections.sqlite.database') !== ':memory:') {
    throw new RuntimeException('Security regression tests require APP_ENV=testing and an in-memory SQLite database.');
}
if (! is_dir($storageRoot . '/app/public') || ! is_writable($storageRoot)) {
    throw new RuntimeException('AUDIT_STORAGE must be a writable scratch directory.');
}

Artisan::call('migrate', ['--path' => $sourceRoot . '/database/migrations', '--realpath' => true, '--force' => true]);

$failures = 0;
$checks = 0;
function check(string $name, callable $test): void
{
    global $failures, $checks;
    $checks++;
    try {
        $test();
        print "PASS {$name}\n";
    } catch (Throwable $e) {
        $failures++;
        print "FAIL {$name}: {$e->getMessage()}\n";
    }
}
function expect(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}
function forbidden(callable $action): void
{
    try {
        $action();
    } catch (FieldTaskAuthorizationException $e) {
        expect($e->statusCode === 403, 'Expected 403');
        return;
    }
    throw new RuntimeException('Unauthorized action was allowed');
}
function httpJson(string $method, string $uri, array $params = [], array $files = [], array $headers = []): array
{
    $server = [];
    foreach ($headers as $name => $value) {
        // Symfony hanya membaca header dari kunci HTTP_* di server bag.
        $server['HTTP_' . strtoupper(str_replace('-', '_', $name))] = $value;
    }
    $request = Illuminate\Http\Request::create($uri, $method, $params, [], $files, $server);
    $request->headers->set('Accept', 'application/json');
    $response = app(Illuminate\Contracts\Http\Kernel::class)->handle($request);
    $body = json_decode((string) $response->getContent(), true);

    return [$response->getStatusCode(), is_array($body) ? $body : []];
}

$worker = User::create(['name' => 'Worker A', 'email' => 'worker-a@example.test', 'role' => 'PETUGAS', 'password' => 'unused', 'is_active' => true]);
$other = User::create(['name' => 'Worker B', 'email' => 'worker-b@example.test', 'role' => 'PETUGAS', 'password' => 'unused', 'is_active' => true]);
$department = App\Models\Department::create(['name' => 'Test Department', 'code' => 'TEST']);
$category = App\Models\Category::create(['name' => 'Test Category', 'code' => 'TEST', 'department_id' => $department->id, 'severity_default' => 0.5]);
$complaint = Complaint::create(['public_code' => 'TEST-1', 'user_id' => $worker->id, 'category_id' => $category->id, 'title' => 'Test', 'description' => 'Test', 'address' => 'Test', 'latitude' => -3.5, 'longitude' => 121.1, 'status' => 'DISPATCHED']);
$disposition = Disposition::create(['complaint_id' => $complaint->id, 'department_id' => $department->id, 'assigned_to' => $worker->id, 'instruction' => 'Test']);
$authorizer = app(FieldTaskAuthorizer::class);

foreach (['HYBRID', 'CLAIM', 'OPERATOR_ONLY'] as $mode) {
    check("single-assignee shield {$mode}", function () use ($authorizer, $other, $complaint, $mode) {
        SystemSetting::set('dispatch_mode', $mode);
        forbidden(fn () => $authorizer->assertCanStart($other, $complaint->fresh()));
    });
}
check('missing actor fails closed', fn () => forbidden(fn () => $authorizer->assertCanFinish(null, $complaint->fresh())));
$disposition->delete();
check('unassigned completion fails closed', fn () => forbidden(fn () => $authorizer->assertCanFinish($other, $complaint->fresh())));
check('claim persists assignment', function () use ($worker, $complaint) {
    SystemSetting::set('dispatch_mode', 'HYBRID');
    $complaint->update(['status' => 'VERIFIED']);
    app(WorkflowService::class)->startWork($complaint->fresh(), $worker, '127.0.0.1');
    $assignment = $complaint->fresh()->latestDisposition;
    expect($assignment !== null && (int) $assignment->assigned_to === (int) $worker->id, 'Claim has no persisted owner');
});
check('finish requires fresh photo evidence', function () use ($worker, $complaint) {
    try {
        app(WorkflowService::class)->finishWork($complaint->fresh(), $worker, 'Test', [], -3.5, 121.1, '127.0.0.1');
    } catch (Illuminate\Validation\ValidationException $e) {
        expect($complaint->fresh()->status === 'IN_PROGRESS', 'Rejected submission changed status');
        return;
    }
    throw new RuntimeException('Completion accepted without new photos');
});

check('expired global token is anonymous on public endpoints', function () use ($worker) {
    config(['sanctum.expiration' => 30]);
    $token = $worker->createToken('regression');
    $token->accessToken->forceFill(['created_at' => now()->subHour(), 'expires_at' => null])->save();
    $request = Illuminate\Http\Request::create('/api/v1/complaints');
    $request->headers->set('Authorization', 'Bearer ' . $token->plainTextToken);
    expect(App\Http\Controllers\Api\v1\AuthController::resolveUser($request) === null, 'Globally expired token accepted');
});
check('active token still resolves', function () use ($worker) {
    $token = $worker->createToken('active-regression');
    $request = Illuminate\Http\Request::create('/api/v1/complaints');
    $request->headers->set('Authorization', 'Bearer ' . $token->plainTextToken);
    expect(App\Http\Controllers\Api\v1\AuthController::resolveUser($request)?->id === $worker->id, 'Active token rejected');
});
check('expired token still reaches the public feed anonymously', function () use ($worker) {
    $token = $worker->createToken('http-expired');
    $token->accessToken->forceFill(['created_at' => now()->subHour(), 'expires_at' => null])->save();
    [$status] = httpJson('GET', '/api/v1/complaints', [], [], ['Authorization' => 'Bearer ' . $token->plainTextToken]);
    expect($status === 200, 'Public feed answered ' . $status . ' for an expired bearer');
});

check('public role lookup does not disclose identity', function () {
    User::create(['name' => 'Private Citizen', 'email' => 'citizen@example.test', 'phone' => '081234567890', 'role' => 'WARGA', 'password' => 'unused']);
    $response = app(App\Http\Controllers\Web\WebAuthController::class)->checkWargaRole(
        Illuminate\Http\Request::create('/auth/check-warga', 'POST', ['email' => '081234567890'])
    );
    $data = $response->getData(true);
    expect(! isset($data['name']) && ! isset($data['email']), 'Public lookup returned citizen identity');
});

file_put_contents($storageRoot . '/app/public/evidence-after.jpg', 'dummy evidence; AI is stubbed');

foreach ([
    'invalid infrastructure cannot complete' => [['is_valid_infrastructure' => false, 'is_damaged' => false, 'severity_level' => 0, 'category_id' => 1], 'REVISION_REQUIRED'],
    'light damage cannot complete' => [['is_valid_infrastructure' => true, 'is_damaged' => true, 'severity_level' => 1, 'category_id' => 1], 'REVISION_REQUIRED'],
    'unreadable AI output waits for operator' => [['category_label' => 'Foto Belum Terverifikasi'], 'WAITING_VERIFICATION'],
] as $name => [$verdict, $expected]) {
    check($name, function () use ($complaint, $verdict, $expected) {
        // Instance lama sudah tidak sinkron dengan DB; update lewat model bisa dilewati
        // ketika atribut di memori sudah bernilai sama, jadi paksa lewat query builder.
        Complaint::whereKey($complaint->id)->update(['status' => 'WAITING_VERIFICATION']);
        $complaint->refresh();
        $photo = App\Models\ComplaintPhoto::create([
            'complaint_id' => $complaint->id,
            'storage_key' => 'evidence-after.jpg',
            'type' => 'resolution_after',
            'mime' => 'image/jpeg',
            'size' => 10,
        ]);
        $ai = new class($verdict) extends App\Domain\AI\Services\AICVService {
            public function __construct(private array $verdict) {}
            public function classifyMultipleImages(array $files, bool $roadOnly = false): array { return $this->verdict; }
            public function validateRepairBeforeAfter(array $beforePaths, array $afterPaths, ?float $distanceMeters = null): ?array { return null; }
        };
        try {
            $result = (new App\Domain\Complaints\Services\CompletionValidationService($ai))->validate($complaint->fresh());
            expect($result === $expected, "Expected {$expected}, got {$result}");
            expect($complaint->fresh()->status === $expected, 'Database status is ' . $complaint->fresh()->status . ", expected {$expected}");
        } finally {
            $photo->delete();
        }
    });
}

check('anonymous report does not expose owner id', function () use ($complaint) {
    $complaint->update(['is_anonymous' => true]);
    $request = Illuminate\Http\Request::create('/api/v1/complaints');
    $data = (new App\Http\Resources\ComplaintResource($complaint->fresh()))->toArray($request);
    expect($data['user_id'] === null, 'Anonymous owner id disclosed');
});
check('public resource hides operational contact and instructions', function () use ($complaint, $worker) {
    $worker->update(['phone' => '081234567891']);
    Disposition::create(['complaint_id' => $complaint->id, 'department_id' => App\Models\Department::first()->id, 'assigned_to' => $worker->id, 'instruction' => 'Internal access instructions']);
    $request = Illuminate\Http\Request::create('/api/v1/complaints');
    $data = (new App\Http\Resources\ComplaintResource($complaint->fresh()))->toArray($request);
    expect($data['latest_disposition']['assignee_phone'] === null, 'Personal officer phone disclosed');
    expect($data['latest_disposition']['instruction'] === null, 'Internal instructions disclosed');
});
check('Gemini clients never disable TLS verification', function () use ($sourceRoot) {
    foreach (['Domain/AI/Services/AICVService.php', 'Domain/Chatbot/Services/ChatbotService.php'] as $file) {
        expect(! str_contains(file_get_contents($sourceRoot . '/app/' . $file), 'withoutVerifying'), 'TLS verification disabled in ' . $file);
    }
});

check('anonymous complaint upload rejects a non-image file', function () {
    $path = tempnam(sys_get_temp_dir(), 'upload');
    file_put_contents($path, '<html>not an image</html>');
    try {
        [$status, $body] = httpJson('POST', '/api/v1/complaints', [
            'title' => 'Regression upload',
            'description' => 'Regression upload',
            'category_id' => (string) App\Models\Category::first()->id,
            'latitude' => '-3.5',
            'longitude' => '121.1',
            'address' => 'Test address',
        ], ['photos' => [new Illuminate\Http\UploadedFile($path, 'evidence.html', 'text/html', null, true)]]);
        expect($status === 422, 'Expected 422, got ' . $status);
        expect(isset($body['errors']['photos.0']), 'Photo field was not the reason for rejection');
    } finally {
        unlink($path);
    }
});
check('authenticated profile rejects a non-image avatar', function () use ($worker) {
    $token = $worker->createToken('avatar-regression');
    $path = tempnam(sys_get_temp_dir(), 'avatar');
    file_put_contents($path, '<html>not an image</html>');
    try {
        [$status, $body] = httpJson('POST', '/api/v1/profile', [
            'name' => $worker->name,
            'email' => $worker->email,
        ], ['avatar' => new Illuminate\Http\UploadedFile($path, 'avatar.html', 'text/html', null, true)], [
            'Authorization' => 'Bearer ' . $token->plainTextToken,
        ]);
        expect($status === 422, 'Expected 422, got ' . $status);
        expect(isset($body['errors']['avatar']), 'Avatar field was not the reason for rejection');
    } finally {
        unlink($path);
    }
});
check('web login limiter allows five attempts per minute', function () {
    $limiter = app(Illuminate\Cache\RateLimiter::class)->limiter('login');
    expect($limiter !== null, 'Login limiter is not registered');
    $limit = $limiter(Illuminate\Http\Request::create('/login', 'POST'));
    expect($limit->maxAttempts === 5, 'Login limit is ' . $limit->maxAttempts . ', expected 5');
});

check('combined photo fields obey the ten-photo limit', function () use ($storageRoot) {
    expect(function_exists('imagecreatetruecolor'), 'GD is required to build the image fixtures');
    $dir = $storageRoot . '/upload-fixtures';
    @mkdir($dir, 0777, true);
    $samples = [];
    for ($i = 0; $i < 11; $i++) {
        $path = $dir . "/photo-{$i}.png";
        $image = imagecreatetruecolor(8, 8);
        imagepng($image, $path);
        imagedestroy($image);
        $samples[$i] = $path;
    }
    $photos = [];
    for ($i = 0; $i < 10; $i++) {
        $photos[] = new Illuminate\Http\UploadedFile($samples[$i], "photo-{$i}.png", 'image/png', null, true);
    }
    $single = new Illuminate\Http\UploadedFile($samples[10], 'photo-10.png', 'image/png', null, true);

    [$status, $body] = httpJson('POST', '/api/v1/complaints', [
        'title' => 'Photo limit',
        'description' => 'Photo limit',
        'category_id' => (string) App\Models\Category::first()->id,
        'latitude' => '-3.5',
        'longitude' => '121.1',
        'address' => 'Test address',
    ], ['photos' => $photos, 'photo' => $single]);

    expect($status === 422, 'Expected 422, got ' . $status);
    expect(str_contains((string) ($body['message'] ?? ''), 'Maksimal 10 foto'), 'Unexpected message: ' . ($body['message'] ?? 'none'));
});

check('password reset does not reveal account state', function () {
    User::create(['name' => 'Hidden Citizen', 'email' => 'hidden.citizen@example.test', 'phone' => '081200000002', 'role' => 'WARGA', 'password' => 'unused']);

    [$unknownStatus, $unknown] = httpJson('POST', '/api/v1/auth/forgot-password/send-otp', ['email' => 'nobody-regression@example.test']);
    [$wargaStatus, $warga] = httpJson('POST', '/api/v1/auth/forgot-password/send-otp', ['email' => 'hidden.citizen@example.test']);

    expect($unknownStatus === 200 && $wargaStatus === 200, "Statuses were {$unknownStatus} and {$wargaStatus}, expected 200");
    expect($unknown['message'] === $warga['message'], 'Unknown and registered accounts answer differently');
    expect(! isset($warga['data']['role']), 'Response leaks the account role');
});

print "{$checks} checks, {$failures} failures\n";
exit($failures === 0 ? 0 : 1);