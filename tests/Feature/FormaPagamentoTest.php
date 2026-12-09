<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests cannot access formas-pagamento routes', function () {
    $this->post(route('formas-pagamento.store'))->assertRedirect(route('login'));
    $this->put(route('formas-pagamento.update', 1))->assertRedirect(route('login'));
    $this->delete(route('formas-pagamento.destroy', 1))->assertRedirect(route('login'));
});

test('store creates a forma de pagamento', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('formas-pagamento.store'), [
            'nome'         => 'Pix',
            'icone'        => 'CreditCard',
            'limite_anual' => 20000,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('formas_pagamento', [
        'user_id'      => $user->id,
        'nome'         => 'Pix',
        'icone'        => 'CreditCard',
        'limite_anual' => 20000,
    ]);
});

test('update modifies a forma de pagamento', function () {
    $user  = User::factory()->create();
    $forma = $user->formasPagamento()->create([
        'nome'         => 'Pix',
        'icone'        => 'CreditCard',
        'limite_anual' => 20000,
    ]);

    $this->actingAs($user)
        ->put(route('formas-pagamento.update', $forma->id), [
            'nome'         => 'Boleto',
            'icone'        => 'Receipt',
            'limite_anual' => 10000,
        ])
        ->assertRedirect();

    $forma->refresh();
    expect($forma->nome)->toBe('Boleto');
    expect($forma->icone)->toBe('Receipt');
    expect((float) $forma->limite_anual)->toBe(10000.0);
});

test('destroy deletes a forma de pagamento', function () {
    $user  = User::factory()->create();
    $forma = $user->formasPagamento()->create([
        'nome'         => 'Pix',
        'limite_anual' => 20000,
    ]);

    $this->actingAs($user)
        ->delete(route('formas-pagamento.destroy', $forma->id))
        ->assertRedirect();

    $this->assertDatabaseMissing('formas_pagamento', ['id' => $forma->id]);
});

test('user cannot access another user forma de pagamento', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();
    $forma = $user1->formasPagamento()->create([
        'nome'         => 'Pix',
        'limite_anual' => 20000,
    ]);

    $this->actingAs($user2)
        ->put(route('formas-pagamento.update', $forma->id), [
            'nome' => 'Hack',
        ])
        ->assertNotFound();

    $this->actingAs($user2)
        ->delete(route('formas-pagamento.destroy', $forma->id))
        ->assertNotFound();
});

test('store validates required fields', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('formas-pagamento.store'), ['limite_anual' => -1])
        ->assertSessionHasErrors(['nome', 'limite_anual']);
});

test('store saves the parcelavel flag', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('formas-pagamento.store'), [
            'nome'         => 'Cartão Mercado Pago',
            'icone'        => 'CreditCard',
            'limite_anual' => 15000,
            'parcelavel'   => true,
        ])
        ->assertRedirect();

    $forma = $user->formasPagamento()->firstWhere('nome', 'Cartão Mercado Pago');
    expect($forma->parcelavel)->toBeTrue();
});

test('forma de pagamento defaults to nao parcelavel', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('formas-pagamento.store'), ['nome' => 'Pix'])
        ->assertRedirect();

    expect($user->formasPagamento()->firstWhere('nome', 'Pix')->parcelavel)->toBeFalse();
});

test('update toggles the parcelavel flag', function () {
    $user  = User::factory()->create();
    $forma = $user->formasPagamento()->create(['nome' => 'Cartão Mercado Pago', 'parcelavel' => true]);

    $this->actingAs($user)
        ->put(route('formas-pagamento.update', $forma->id), [
            'nome'       => 'Cartão Mercado Pago',
            'parcelavel' => false,
        ])
        ->assertRedirect();

    expect($forma->refresh()->parcelavel)->toBeFalse();
});

test('home exposes configFormas with id and parcelavel flag', function () {
    $user   = User::factory()->create();
    $cartao = $user->formasPagamento()->create(['nome' => 'Cartão Mercado Pago', 'parcelavel' => true]);
    $pix    = $user->formasPagamento()->create(['nome' => 'Pix', 'parcelavel' => false]);

    $this->actingAs($user)
        ->get(route('home'))
        ->assertInertia(fn ($page) => $page
            ->where('configFormas', [
                ['id' => $cartao->id, 'nome' => 'Cartão Mercado Pago', 'parcelavel' => true],
                ['id' => $pix->id, 'nome' => 'Pix', 'parcelavel' => false],
            ]));
});

test('renaming a forma de pagamento is reflected in its linked despesas', function () {
    $user  = User::factory()->create();
    $forma = $user->formasPagamento()->create(['nome' => 'Nubank']);
    $user->despesasVariaveis()->create([
        'descricao'          => 'Mercado',
        'categoria_id'       => categoriaId($user, 'Mercado'),
        'forma_pagamento_id' => $forma->id,
        'valor'              => 100,
        'data'               => '2026-01-10',
        'balanco'            => '2026-01-01',
    ]);

    $this->actingAs($user)
        ->put(route('formas-pagamento.update', $forma->id), ['nome' => 'Nubank Roxinho'])
        ->assertRedirect();

    $this->actingAs($user)
        ->get(route('home', ['ano' => 2026]))
        ->assertInertia(fn ($page) => $page
            ->where('variaveis.0.forma', 'Nubank Roxinho')
            ->where('variaveis.0.formaId', $forma->id)
            ->where('formas.0.desp', 100));
});

test('deleting a forma de pagamento keeps its despesas without a forma', function () {
    $user    = User::factory()->create();
    $forma   = $user->formasPagamento()->create(['nome' => 'Boleto']);
    $despesa = $user->despesasFixas()->create([
        'descricao'          => 'Aluguel',
        'categoria_id'       => categoriaId($user, 'Casa'),
        'forma_pagamento_id' => $forma->id,
        'valor'              => 2000,
        'vencimento'         => '2026-01-10',
        'status'             => 'Pendente',
    ]);

    $this->actingAs($user)
        ->delete(route('formas-pagamento.destroy', $forma->id))
        ->assertRedirect();

    expect($despesa->refresh()->forma_pagamento_id)->toBeNull();
});

test('despesa rejects a forma de pagamento from another user', function () {
    $user   = User::factory()->create();
    $other  = User::factory()->create();
    $alheia = $other->formasPagamento()->create(['nome' => 'Cartão alheio']);

    $this->actingAs($user)
        ->post(route('despesas-variaveis.store'), [
            'descricao'   => 'Compra',
            'categoriaId' => categoriaId($user, 'Mercado'),
            'formaId'     => $alheia->id,
            'valor'       => 10,
            'data'        => '10/01/2026',
            'balanco'     => '01/2026',
        ])
        ->assertSessionHasErrors(['formaId']);

    expect($user->despesasVariaveis()->count())->toBe(0);
});
