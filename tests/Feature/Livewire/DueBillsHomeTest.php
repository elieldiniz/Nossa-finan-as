<?php

use App\Livewire\Home\HomePage;
use App\Models\CardInvoice;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

it('o Início mostra "Contas a pagar" do mês visto, com quantos dias faltam', function () {
    [$eliel] = makeCouple();
    $this->travelTo(CarbonImmutable::parse('2026-10-05 09:00'));
    makeEntry($eliel, ['name' => 'Aluguel', 'month' => '2026-10-01', 'due_on' => '2026-10-05', 'amount_cents' => 150000]);
    makeEntry($eliel, ['name' => 'Internet', 'month' => '2026-10-01', 'due_on' => '2026-10-06']);
    makeEntry($eliel, ['name' => 'Luz', 'month' => '2026-10-01', 'due_on' => '2026-10-09']);

    Livewire::actingAs($eliel)->test(HomePage::class)->set('month', '2026-10')
        ->assertSeeHtml('data-testid="due-bills"')->assertSee('Contas a pagar')
        ->assertSee('vence hoje')->assertSee('vence amanhã')->assertSee('vence 09/10')->assertSee('R$ 1.500,00');
});

it('o Início abre direto no mês anterior ao calendário (o mês que se paga agora)', function () {
    [$eliel] = makeCouple();
    $this->travelTo(CarbonImmutable::parse('2026-12-02 20:00'));

    Livewire::actingAs($eliel)->test(HomePage::class)->assertSet('month', '2026-11')->assertSee('Novembro de 2026');
});

it('sem nada a pagar explica como aparecer ali', function () {
    [$eliel] = makeCouple();

    Livewire::actingAs($eliel)->test(HomePage::class)->assertSeeHtml('data-testid="no-bills"')->assertSee('vence dia')->assertSee('Vence em');
});

it('conta sem data de vencimento também aparece, no fim da lista', function () {
    [$eliel] = makeCouple();
    makeEntry($eliel, ['name' => 'Sem data', 'month' => '2026-10-01', 'due_on' => null]);
    makeEntry($eliel, ['name' => 'Com data', 'month' => '2026-10-01', 'due_on' => '2026-10-20']);

    Livewire::actingAs($eliel)->test(HomePage::class)->set('month', '2026-10')->assertSeeInOrder(['Com data', 'Sem data'])->assertSee('sem vencimento');
});

it('marcar uma conta como paga a tira da lista e marca o lançamento', function () {
    [$eliel] = makeCouple();
    $this->travelTo(CarbonImmutable::parse('2026-10-05 09:00'));
    $conta = makeEntry($eliel, ['name' => 'Luz', 'month' => '2026-10-01', 'due_on' => '2026-10-07']);

    Livewire::actingAs($eliel)->test(HomePage::class)->set('month', '2026-10')->assertSee('Luz')
        ->call('payBill', 'entry', $conta->id, null)->assertDontSeeHtml('data-testid="bill"')->assertSee('Tudo pago neste mês');

    expect($conta->fresh()->paid)->toBeTrue();
});

it('marcar a fatura como paga a tira da lista', function () {
    [$eliel] = makeCouple();
    $this->travelTo(CarbonImmutable::parse('2026-10-05 09:00'));
    $card = makeCard($eliel);
    $card->update(['due_day' => 10]);
    makeEntry($eliel, ['card_id' => $card->id, 'month' => '2026-10-01', 'amount_cents' => 60000]);

    Livewire::actingAs($eliel)->test(HomePage::class)->set('month', '2026-10')->assertSee('Fatura Bradesco')->assertSee('vence 10/11')
        ->call('payBill', 'invoice', $card->id, '2026-10')->assertDontSeeHtml('data-testid="bill"');

    expect(CardInvoice::where('card_id', $card->id)->where('month', '2026-10-01')->first()->paid)->toBeTrue();
});

it('o par marca como paga a conta do outro; na visão do par não há botão', function () {
    [$eliel, $ana] = makeCouple();
    $this->travelTo(CarbonImmutable::parse('2026-10-05 09:00'));
    $conta = makeEntry($eliel, ['name' => 'Luz', 'month' => '2026-10-01', 'due_on' => '2026-10-07']);

    Livewire::actingAs($ana)->test(HomePage::class)->set('month', '2026-10')->assertSeeHtml('>Pagar</button>')->call('payBill', 'entry', $conta->id, null)->assertOk();
    expect($conta->fresh()->paid)->toBeTrue();

    makeEntry($eliel, ['name' => 'Água', 'month' => '2026-10-01', 'due_on' => '2026-10-08']);
    Livewire::actingAs($eliel)->test(HomePage::class)->set('month', '2026-10')->call('setView', 'par')->assertDontSeeHtml('>Pagar</button>');
});

it('conta do outro parceiro mostra "de Ana" e os dois têm o botão Pagar', function () {
    [$eliel, $ana] = makeCouple();
    $this->travelTo(CarbonImmutable::parse('2026-10-05 09:00'));
    makeEntry($ana, ['name' => 'Da Ana', 'month' => '2026-10-01', 'due_on' => '2026-10-07']);
    makeEntry($eliel, ['name' => 'Do Eliel', 'month' => '2026-10-01', 'due_on' => '2026-10-07']);

    $tela = Livewire::actingAs($eliel)->test(HomePage::class)->set('month', '2026-10')
        ->assertSeeHtml('data-testid="bill-owner"')->assertSee('de Ana')->assertSee('Da Ana')->assertSee('Do Eliel');
    expect(substr_count($tela->html(), '>Pagar</button>'))->toBe(2);
});

it('depois de pagar, a conta some da lista (só entra na contagem de pagas) e dá para desfazer pelo método', function () {
    [$eliel] = makeCouple();
    $this->travelTo(CarbonImmutable::parse('2026-10-05 09:00'));
    $conta = makeEntry($eliel, ['name' => 'Luz', 'month' => '2026-10-01', 'due_on' => '2026-10-07']);
    makeEntry($eliel, ['name' => 'Água', 'month' => '2026-10-01', 'due_on' => '2026-10-08']);

    $tela = Livewire::actingAs($eliel)->test(HomePage::class)->set('month', '2026-10')->call('payBill', 'entry', $conta->id, null)
        ->assertDontSeeHtml('Marcar Luz como paga')->assertSeeHtml('Marcar Água como paga')->assertDontSeeHtml('data-testid="bill-paid"')->assertSee('1 falta · 1 já paga');
    expect($conta->fresh()->paid)->toBeTrue();

    $tela->call('unpayBill', 'entry', $conta->id, null)->assertSeeHtml('Marcar Luz como paga');
    expect($conta->fresh()->paid)->toBeFalse();
});

it('desfazer a fatura paga a devolve para a lista', function () {
    [$eliel] = makeCouple();
    $this->travelTo(CarbonImmutable::parse('2026-10-05 09:00'));
    $card = makeCard($eliel);
    $card->update(['due_day' => 10]);
    makeEntry($eliel, ['card_id' => $card->id, 'month' => '2026-10-01', 'amount_cents' => 60000]);

    Livewire::actingAs($eliel)->test(HomePage::class)->set('month', '2026-10')->call('payBill', 'invoice', $card->id, '2026-10')
        ->assertDontSeeHtml('data-testid="bill"')->call('unpayBill', 'invoice', $card->id, '2026-10')->assertSeeHtml('data-testid="bill"');

    expect(CardInvoice::where('card_id', $card->id)->first()->paid)->toBeFalse();
});

it('mostra o que falta pagar do mês (atrasadas incluídas), sem as já pagas, com contador', function () {
    [$eliel] = makeCouple();
    $this->travelTo(CarbonImmutable::parse('2026-11-26 09:00'));
    makeEntry($eliel, ['name' => 'Aluguel', 'month' => '2026-11-01', 'due_on' => '2026-11-05', 'paid' => true]);
    makeEntry($eliel, ['name' => 'Internet', 'month' => '2026-11-01', 'due_on' => '2026-11-20']);
    makeEntry($eliel, ['name' => 'Luz', 'month' => '2026-11-01', 'due_on' => '2026-11-30']);
    makeEntry($eliel, ['name' => 'Parcela dezembro', 'month' => '2026-12-01', 'due_on' => '2026-12-25']);

    Livewire::actingAs($eliel)->test(HomePage::class)->set('month', '2026-11')
        ->assertSee('Internet')->assertSee('atrasada desde 20/11')->assertSee('Luz')->assertSee('vence 30/11')
        ->assertSee('2 faltam · 1 já paga')->assertDontSeeHtml('Marcar Aluguel como paga')->assertDontSeeHtml('data-testid="bill-paid"')->assertDontSeeHtml('Marcar Parcela dezembro como paga');

    Livewire::actingAs($eliel)->test(HomePage::class)->set('month', '2026-12')
        ->assertSeeHtml('Marcar Parcela dezembro como paga')->assertSee('vence 25/12')->assertDontSeeHtml('Marcar Internet como paga')->assertSee('1 falta · 0 já pagas');
});

it('mês sem contas e mês todo pago têm mensagens diferentes', function () {
    [$eliel] = makeCouple();
    $this->travelTo(CarbonImmutable::parse('2026-11-26 09:00'));
    makeEntry($eliel, ['name' => 'Luz', 'month' => '2026-11-01', 'due_on' => '2026-11-30', 'paid' => true]);

    Livewire::actingAs($eliel)->test(HomePage::class)->set('month', '2026-11')->assertSee('Tudo pago neste mês');
    Livewire::actingAs($eliel)->test(HomePage::class)->set('month', '2027-05')->assertSee('Nenhuma conta com vencimento neste mês');
});
