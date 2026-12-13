<?php

use App\Models\Secret;

beforeEach(fn () => $this->withoutVite());

/** Maakt een link via het formulier en geeft de URL terug. */
function maakLink(array $overrides = []): string
{
    test()->post('/secrets', array_merge([
        'password' => 'Geheim123!',
        'expires_in' => '1d',
        'max_views' => 1,
    ], $overrides))->assertSessionHasNoErrors()->assertRedirect('/');

    return session('link');
}

it('toont het formulier en na het aanmaken de link', function () {
    $this->get('/')->assertOk()->assertSee('Maak link');

    $link = maakLink();

    $this->get('/')->assertOk()->assertSee($link);
});

it('slaat het wachtwoord versleuteld op en het token niet', function () {
    $link = maakLink();
    $row = json_encode(Secret::sole()->getAttributes());

    expect($row)->not->toContain('Geheim123!')->not->toContain(basename($link));
});

it('verbruikt niets bij het openen van de linkpagina', function () {
    $link = maakLink();

    $this->get($link)->assertOk()->assertSee('Toon wachtwoord')->assertDontSee('Geheim123!');
    $this->get($link)->assertOk();

    expect(Secret::sole()->remaining_views)->toBe(1);
});

it('wist het record na het laatste gebruik', function () {
    $link = maakLink();

    $this->post($link)->assertOk()->assertSee('Geheim123!');

    expect(Secret::count())->toBe(0);
    $this->post($link)->assertNotFound()->assertSee('Niet meer beschikbaar')->assertDontSee('Geheim123!');
    $this->get($link)->assertNotFound();
});

it('werkt precies zo vaak als ingesteld', function (int $views) {
    $link = maakLink(['max_views' => $views]);

    foreach (range(1, $views) as $ignored) {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class)
            ->post($link)->assertOk()->assertSee('Geheim123!');
    }

    $this->post($link)->assertNotFound();
})->with([1, 3, 99]);

it('blijft werken bij onbeperkt gebruik', function () {
    $link = maakLink(['unlimited' => '1', 'max_views' => null]);

    foreach (range(1, 5) as $ignored) {
        $this->post($link)->assertOk()->assertSee('Geheim123!');
    }

    expect(Secret::sole()->remaining_views)->toBeNull();
});

it('verloopt na de gekozen duur', function (string $lifetime, int $seconds) {
    $this->freezeSecond();
    $link = maakLink(['expires_in' => $lifetime]);

    $this->travel($seconds - 1)->seconds();
    $this->get($link)->assertOk();

    $this->travel(1)->seconds();
    $this->get($link)->assertNotFound()->assertSee('Niet meer beschikbaar');
    $this->post($link)->assertNotFound()->assertDontSee('Geheim123!');
})->with([
    '1 uur' => ['1h', 3600],
    '1 dag' => ['1d', 86400],
    '1 week' => ['1w', 604800],
]);

it('verloopt na een kalendermaand', function () {
    $this->travelTo('2027-01-31 12:00:00');
    $link = maakLink(['expires_in' => '1m']);

    expect(Secret::sole()->expires_at->toDateTimeString())->toBe('2027-02-28 12:00:00');
});

it('verloopt nooit als dat is gekozen', function () {
    $link = maakLink(['expires_in' => 'never']);

    $this->travel(10)->years();

    $this->post($link)->assertOk()->assertSee('Geheim123!');
});

it('toont een nette pagina bij een onbekende link', function () {
    $this->get('/s/bestaat-niet')->assertNotFound()->assertSee('Niet meer beschikbaar');
});

it('wist met de opruimtaak alleen verlopen records', function () {
    maakLink(['expires_in' => '1h']);
    maakLink(['expires_in' => '1w']);
    maakLink(['expires_in' => 'never']);

    $this->travel(2)->hours();
    $this->artisan('secrets:prune')->assertSuccessful();

    expect(Secret::count())->toBe(2);
});

it('weigert ongeldige invoer met een melding', function (array $input, string $field) {
    $this->post('/secrets', array_merge([
        'password' => 'Geheim123!',
        'expires_in' => '1d',
        'max_views' => 1,
    ], $input))->assertRedirect('/')->assertSessionHasErrors($field);

    expect(Secret::count())->toBe(0);
})->with([
    'leeg wachtwoord' => [['password' => ''], 'password'],
    'te lang wachtwoord' => [['password' => str_repeat('a', 1001)], 'password'],
    'onbekende duur' => [['expires_in' => '2y'], 'expires_in'],
    'nul keer' => [['max_views' => 0], 'max_views'],
    'honderd keer' => [['max_views' => 100], 'max_views'],
    'geen aantal' => [['max_views' => null], 'max_views'],
]);

it('stuurt beveiligingsheaders mee', function () {
    $response = $this->get(maakLink());

    $response->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});
