<?php

use App\Models\Entry;
use Illuminate\Support\Facades\Gate;

it('quem é de fora do casal não lê nada nem altera', function () {
    [$eliel] = makeCouple();
    [$carlos] = makeCouple('Carlos', 'Dora');
    $item = makeEntry($eliel);

    expect(Gate::forUser($carlos)->allows('view', $item))->toBeFalse()
        ->and(Gate::forUser($carlos)->allows('update', $item))->toBeFalse()
        ->and(Gate::forUser($carlos)->allows('delete', $item))->toBeFalse();

    $this->actingAs($carlos);
    expect(Entry::count())->toBe(0);
});

it('o par pode editar e apagar o item do outro pelo caminho direto', function () {
    [$eliel, $ana] = makeCouple();
    $item = makeEntry($eliel, ['name' => 'Original', 'amount_cents' => 5000]);

    expect(Gate::forUser($ana)->allows('update', $item))->toBeTrue()
        ->and(Gate::forUser($ana)->allows('delete', $item))->toBeTrue();
});

it('visitante é redirecionado ao login nas rotas de dados', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});
