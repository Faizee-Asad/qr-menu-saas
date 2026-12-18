<?php
declare(strict_types=1);

/**
 * Zero-dependency unit test runner.
 *
 * Usage: php tests/run.php
 * Exit code 0 = all passed, 1 = failures.
 *
 * Covers pure helpers that need no database: Validator, Config, Csrf,
 * Flash and the global functions in app/helpers/functions.php.
 * DB-backed helpers (RateLimiter, PlanGuard, Auth) are intentionally
 * not covered here — they need a MySQL fixture.
 */

$root = dirname(__DIR__);

// Minimal config fixture so Config/Csrf/Session work without config.php.
$fixture = tempnam(sys_get_temp_dir(), 'qrmenu-test-config-') . '.php';
file_put_contents($fixture, <<<'PHP'
<?php
return [
    'app' => ['url' => 'https://example.test'],
    'security' => ['csrf_token_name' => '_csrf_token'],
    'session' => ['name' => 'qrmenu_test', 'lifetime' => 7200, 'path' => '/', 'samesite' => 'Lax', 'save_path' => ''],
    'paths' => ['app' => __DIR__],
];
PHP);

require $root . '/app/helpers/Config.php';
Config::load($fixture);
require $root . '/app/helpers/Session.php';
require $root . '/app/helpers/Csrf.php';
require $root . '/app/helpers/Flash.php';
require $root . '/app/helpers/Validator.php';
require $root . '/app/helpers/functions.php';

// Start the session before any output, or PHP warns headers already sent.
Session::start();

$passed = 0;
$failed = 0;

function check(string $name, bool $condition): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  PASS  {$name}\n";
    } else {
        $failed++;
        echo "  FAIL  {$name}\n";
    }
}

echo "Config\n";
check('dot-notation get', Config::get('app.url') === 'https://example.test');
check('missing key returns default', Config::get('nope.deep', 'fallback') === 'fallback');
check('missing key without default is null', Config::get('nope') === null);

echo "Validator\n";
check('required fails on empty', Validator::make(['name' => ''], ['name' => 'required'])->fails());
check('required passes with value', Validator::make(['name' => 'Cafe'], ['name' => 'required'])->passes());
check('email rejects invalid', Validator::make(['e' => 'not-an-email'], ['e' => 'email'])->fails());
check('email accepts valid', Validator::make(['e' => 'a@b.in'], ['e' => 'email'])->passes());
check('min length', Validator::make(['p' => '123'], ['p' => 'min:6'])->fails());
check('max length', Validator::make(['p' => '1234567'], ['p' => 'max:6'])->fails());
check('in list accepts', Validator::make(['t' => 'veg'], ['t' => 'in:veg,nonveg,egg'])->passes());
check('in list rejects', Validator::make(['t' => 'fish'], ['t' => 'in:veg,nonveg,egg'])->fails());
check('slug accepts', Validator::make(['s' => 'my-cafe-2'], ['s' => 'slug'])->passes());
check('slug rejects spaces/caps', Validator::make(['s' => 'My Cafe'], ['s' => 'slug'])->fails());
check('hex_color accepts', Validator::make(['c' => '#0F5C4D'], ['c' => 'hex_color'])->passes());
check('hex_color rejects short', Validator::make(['c' => '#FFF'], ['c' => 'hex_color'])->fails());
check('numeric + min_val', Validator::make(['price' => '99.5'], ['price' => 'numeric|min_val:1'])->passes());
check('min_val rejects below', Validator::make(['price' => '0'], ['price' => 'min_val:1'])->fails());
check('integer rejects decimal', Validator::make(['n' => '1.5'], ['n' => 'integer'])->fails());
check('phone accepts Indian mobile', Validator::make(['ph' => '+91 98765 43210'], ['ph' => 'phone'])->passes());
check('confirmed matches', Validator::make(
    ['password' => 'secret1', 'password_confirmation' => 'secret1'],
    ['password' => 'confirmed']
)->passes());
check('confirmed mismatch fails', Validator::make(
    ['password' => 'secret1', 'password_confirmation' => 'secret2'],
    ['password' => 'confirmed']
)->fails());
check('optional empty field skips rules', Validator::make(['e' => ''], ['e' => 'email'])->passes());
check('firstError returns message', Validator::make([], ['name' => 'required'])->firstError() === 'Name is required.');

echo "Csrf\n";
$token = Csrf::token();
check('token is 64 hex chars', (bool) preg_match('/^[0-9a-f]{64}$/', $token));
check('token stable within session', Csrf::token() === $token);
check('verify accepts correct token', Csrf::verify($token));
check('verify rejects wrong token', !Csrf::verify(str_repeat('0', 64)));
check('verify rejects empty', !Csrf::verify(''));
check('field contains token', str_contains(Csrf::field(), $token));
check('meta contains token', str_contains(Csrf::meta(), $token));
$rotated = Csrf::rotate();
check('rotate changes token', $rotated !== $token && Csrf::verify($rotated));

echo "Flash\n";
Flash::success('Saved');
Flash::error('Oops');
check('hasMessages', Flash::hasMessages());
$messages = Flash::consume();
check('consume returns both', count($messages) === 2 && $messages[0]['type'] === 'success');
check('consume clears', !Flash::hasMessages());
Flash::setOldInput(['name' => 'Cafe', 'password' => 'secret', '_csrf_token' => 'x']);
check('old input kept', Flash::old('name') === 'Cafe');
check('old input strips password', Flash::old('password', null) === null);
check('old input strips csrf', Flash::old('_csrf_token', null) === null);

echo "functions\n";
check('e escapes HTML', e('<script>"x"</script>') === '&lt;script&gt;&quot;x&quot;&lt;/script&gt;');
check('e handles null', e(null) === '');
check('format_price trims .00', format_price(250) === '₹250');
check('format_price keeps paise', format_price(99.5) === '₹99.50');
check('format_price after position', format_price(100, '$', 'after') === '100 $');
$_SERVER['REMOTE_ADDR'] = '203.0.113.7';
check('client_ip reads REMOTE_ADDR', client_ip() === '203.0.113.7');
unset($_SERVER['REMOTE_ADDR']);
check('client_ip fallback', client_ip() === '0.0.0.0');
$_SERVER['SCRIPT_NAME'] = '/index.php';
check('url builds root path', url('menu/cafe') === '/menu/cafe');
check('asset builds path', asset('css/app.css') === '/assets/css/app.css');
check('base_url uses configured url', base_url() === 'https://example.test');

@unlink($fixture);
echo "\n{$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
