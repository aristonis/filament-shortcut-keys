<?php

use Aristonis\FilamentShortcutKeys\Authorization\AuthorityGate;
use Aristonis\FilamentShortcutKeys\Authorization\ConfigAuthorityGate;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

/** A throwaway authenticatable — the gate only forwards it, it never inspects identity. */
function fakeUser(): Authenticatable
{
    return new class implements Authenticatable
    {
        public function getAuthIdentifierName()
        {
            return 'id';
        }

        public function getAuthIdentifier()
        {
            return 1;
        }

        public function getAuthPasswordName()
        {
            return 'password';
        }

        public function getAuthPassword()
        {
            return '';
        }

        public function getRememberToken()
        {
            return '';
        }

        public function setRememberToken($value): void {}

        public function getRememberTokenName()
        {
            return '';
        }
    };
}

/** A host policy whose method has the same name as the ability, and which lets everyone in. */
class LenientPanelPolicy
{
    public function editShortcuts(): bool
    {
        return true;
    }
}

it('is an AuthorityGate', function () {
    expect(new ConfigAuthorityGate)->toBeInstanceOf(AuthorityGate::class);
});

it('denies authoring when authorize config is null', function () {
    config()->set('shortcut-keys.authorize', null);

    expect((new ConfigAuthorityGate)->allowsAuthoring(fakeUser(), 'admin'))->toBeFalse();
});

it('denies authoring when authorize config is absent', function () {
    config()->offsetUnset('shortcut-keys');

    expect((new ConfigAuthorityGate)->allowsAuthoring(fakeUser(), 'admin'))->toBeFalse();
});

it('honors a closure and passes it the user and panel id', function () {
    $captured = [];
    config()->set('shortcut-keys.authorize', function (?Authenticatable $user, string $panelId) use (&$captured) {
        $captured = [$user, $panelId];

        return true;
    });

    $user = fakeUser();

    expect((new ConfigAuthorityGate)->allowsAuthoring($user, 'admin'))->toBeTrue()
        ->and($captured[0])->toBe($user)
        ->and($captured[1])->toBe('admin');
});

it('denies when the closure returns false', function () {
    config()->set('shortcut-keys.authorize', fn () => false);

    expect((new ConfigAuthorityGate)->allowsAuthoring(fakeUser(), 'admin'))->toBeFalse();
});

it('resolves a Gate ability name against the user', function () {
    Gate::define('edit-shortcuts', fn ($user, string $panelId) => $panelId === 'admin');
    config()->set('shortcut-keys.authorize', 'edit-shortcuts');

    $gate = new ConfigAuthorityGate;
    $user = fakeUser();

    expect($gate->allowsAuthoring($user, 'admin'))->toBeTrue()
        ->and($gate->allowsAuthoring($user, 'blog'))->toBeFalse();
});

it('denies a Gate ability name when there is no authenticated user', function () {
    Gate::define('edit-shortcuts', fn ($user) => true);
    config()->set('shortcut-keys.authorize', 'edit-shortcuts');

    expect((new ConfigAuthorityGate)->allowsAuthoring(null, 'admin'))->toBeFalse();
});

it('lets the ability decide when a policy matches the panel id', function () {
    Gate::define('edit-shortcuts', fn ($user, string $panelId) => $panelId === 'admin');
    Gate::policy('admin', LenientPanelPolicy::class);
    Gate::policy('blog', LenientPanelPolicy::class);
    config()->set('shortcut-keys.authorize', 'edit-shortcuts');

    $gate = new ConfigAuthorityGate;

    expect($gate->allowsAuthoring(fakeUser(), 'admin'))->toBeTrue()
        ->and($gate->allowsAuthoring(fakeUser(), 'blog'))->toBeFalse();
});

it('honors a Gate::before grant when a policy matches the panel id', function () {
    Gate::define('edit-shortcuts', fn () => false);
    Gate::before(fn () => true);
    Gate::policy('admin', LenientPanelPolicy::class);
    config()->set('shortcut-keys.authorize', 'edit-shortcuts');

    expect((new ConfigAuthorityGate)->allowsAuthoring(fakeUser(), 'admin'))->toBeTrue();
});

it('lets a policy registered for the panel id decide when nobody defined the ability', function () {
    Gate::policy('admin', LenientPanelPolicy::class);
    config()->set('shortcut-keys.authorize', 'edit-shortcuts');

    $gate = new ConfigAuthorityGate;

    expect($gate->allowsAuthoring(fakeUser(), 'admin'))->toBeTrue()
        ->and($gate->allowsAuthoring(fakeUser(), 'blog'))->toBeFalse();
});

it('denies an ability nobody defined when a policy guessed from the panel id would answer', function () {
    Gate::guessPolicyNamesUsing(fn () => LenientPanelPolicy::class);
    config()->set('shortcut-keys.authorize', 'edit-shortcuts');

    expect((new ConfigAuthorityGate)->allowsAuthoring(fakeUser(), 'admin'))->toBeFalse();
});

it('asks the ability when a policy for the panel id has no method of that name', function () {
    Gate::define('manage-keys', fn () => true);
    Gate::policy('admin', LenientPanelPolicy::class);
    config()->set('shortcut-keys.authorize', 'manage-keys');

    expect((new ConfigAuthorityGate)->allowsAuthoring(fakeUser(), 'admin'))->toBeTrue();
});

it('honors a Gate::before grant for an ability nobody defined', function () {
    Gate::before(fn ($user, string $ability) => $ability === 'edit-shortcuts' ? true : null);
    config()->set('shortcut-keys.authorize', 'edit-shortcuts');

    expect((new ConfigAuthorityGate)->allowsAuthoring(fakeUser(), 'admin'))->toBeTrue();
});

it('denies when a closure returns a truthy non-boolean (no fail-open)', function () {
    // A dev returning a truthy non-bool must not silently grant authoring.
    config()->set('shortcut-keys.authorize', fn () => 1);

    expect((new ConfigAuthorityGate)->allowsAuthoring(fakeUser(), 'admin'))->toBeFalse();
});

it('denies for unexpected authorize config types', function (mixed $rule) {
    config()->set('shortcut-keys.authorize', $rule);

    expect((new ConfigAuthorityGate)->allowsAuthoring(fakeUser(), 'admin'))->toBeFalse();
})->with([
    'int truthy' => [1],
    'int zero' => [0],
    'bool true' => [true],
    'bool false' => [false],
    'array' => [['x']],
    'object' => [new stdClass],
]);

it('logs one warning when authorize has a type it cannot use, and still denies', function (mixed $rule, string $type) {
    config()->set('shortcut-keys.authorize', $rule);
    Log::spy();
    $gate = new ConfigAuthorityGate;

    expect($gate->allowsAuthoring(fakeUser(), 'admin'))->toBeFalse()
        ->and($gate->allowsAuthoring(fakeUser(), 'admin'))->toBeFalse();

    Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message): bool => str_contains($message, "[{$type}]"));
})->with([
    'true' => [true, 'bool'],
    'number' => [1, 'int'],
    'class and method' => [['App\\Shortcuts', 'allow'], 'array'],
    'object' => [new stdClass, 'stdClass'],
]);

it('logs nothing for a value it can use', function (mixed $rule) {
    config()->set('shortcut-keys.authorize', $rule);
    Log::spy();

    (new ConfigAuthorityGate)->allowsAuthoring(fakeUser(), 'admin');

    Log::shouldNotHaveReceived('warning');
})->with([
    'null' => [null],
    'false, which denies as written' => [false],
    'ability' => ['editShortcuts'],
    'closure' => [fn () => fn (): bool => false],
]);
