<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests cannot access despesas-fixas routes', function () {
    $this->post(route('despesas-fixas.store'))->assertRedirect(route('login'));
    $this->put(route('despesas-fixas.update', 1))->assertRedirect(route('login'));
    $this->delete(route('despesas-fixas.destroy', 1))->assertRedirect(route('login'));
});

test('store creates a despesa fixa', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('despesas-fixas.store'), [
            'descricao'   => 'Aluguel',
            'categoriaId' => categoriaId($user, 'Casa'),
            'valor'       => 2000,
            'vencimento'  => '10/01/2026',
            'status'      => 'Pendente',
            'dataPgto'    => '',
            'formaId'     => formaId($user, 'Pix'),
        ])
        ->assertRedirect();

    $despesa = $user->despesasFixas()->first();
    expect($despesa)->not->toBeNull();
    expect($despesa->descricao)->toBe('Aluguel');
    expect($despesa->categoria->nome)->toBe('Casa');
    expect($despesa->vencimento->format('Y-m-d'))->toBe('2026-01-10');
    expect($despesa->formaPagamento->nome)->toBe('Pix');
});

test('store with data de pagamento saves correctly', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('despesas-fixas.store'), [
            'descricao'   => 'Internet',
            'categoriaId' => categoriaId($user, 'Casa'),
            'valor'       => 120,
            'vencimento'  => '15/01/2026',
            'status'      => 'Pago',
            'dataPgto'    => '14/01/2026',
            'formaId'     => formaId($user, 'Pix'),
        ])
        ->assertRedirect();

    $despesa = $user->despesasFixas()->first();
    expect($despesa)->not->toBeNull();
    expect($despesa->descricao)->toBe('Internet');
    expect($despesa->data_pgto->format('Y-m-d'))->toBe('2026-01-14');
    expect($despesa->status)->toBe('Pago');
});

test('update modifies a despesa fixa', function () {
    $user    = User::factory()->create();
    $despesa = $user->despesasFixas()->create([
        'descricao'    => 'Aluguel',
        'categoria_id' => categoriaId($user, 'Casa'),
        'valor'        => 2000,
        'vencimento'   => '2026-01-10',
        'status'       => 'Pendente',
    ]);

    $this->actingAs($user)
        ->put(route('despesas-fixas.update', $despesa->id), [
            'descricao'   => 'Aluguel Atualizado',
            'categoriaId' => categoriaId($user, 'Casa'),
            'valor'       => 2200,
            'vencimento'  => '10/02/2026',
            'status'      => 'Pago',
            'dataPgto'    => '09/02/2026',
            'formaId'     => formaId($user, 'Boleto'),
        ])
        ->assertRedirect();

    $despesa->refresh();
    expect($despesa->descricao)->toBe('Aluguel Atualizado');
    expect($despesa->valor)->toBe('2200.00');
    expect($despesa->status)->toBe('Pago');
});

test('home shows despesa fixa in payment month when paid, due month otherwise', function () {
    $user = User::factory()->create();
    $user->despesasFixas()->create([
        'descricao'    => 'Aluguel',
        'categoria_id' => categoriaId($user, 'Casa'),
        'valor'        => 2000,
        'vencimento'   => '2026-04-10',
        'status'       => 'Pago',
        'data_pgto'    => '2026-05-02',
    ]);
    $user->despesasFixas()->create([
        'descricao'    => 'Internet',
        'categoria_id' => categoriaId($user, 'Casa'),
        'valor'        => 120,
        'vencimento'   => '2026-04-15',
        'status'       => 'Pendente',
    ]);

    $this->actingAs($user)
        ->get(route('home', ['ano' => 2026]))
        ->assertInertia(fn ($page) => $page
            ->where('fixas.0.balanco', 'Maio')
            ->where('fixas.0.vencimento', '10/04/2026')
            ->where('fixas.1.balanco', 'Abril'));
});

test('destroy deletes a despesa fixa', function () {
    $user    = User::factory()->create();
    $despesa = $user->despesasFixas()->create([
        'descricao'    => 'Aluguel',
        'categoria_id' => categoriaId($user, 'Casa'),
        'valor'        => 2000,
        'vencimento'   => '2026-01-10',
        'status'       => 'Pendente',
    ]);

    $this->actingAs($user)
        ->delete(route('despesas-fixas.destroy', $despesa->id))
        ->assertRedirect();

    $this->assertDatabaseMissing('despesas_fixas', ['id' => $despesa->id]);
});

test('user cannot access another user despesa fixa', function () {
    $user1   = User::factory()->create();
    $user2   = User::factory()->create();
    $despesa = $user1->despesasFixas()->create([
        'descricao'    => 'Aluguel',
        'categoria_id' => categoriaId($user1, 'Casa'),
        'valor'        => 2000,
        'vencimento'   => '2026-01-10',
        'status'       => 'Pendente',
    ]);

    $this->actingAs($user2)
        ->put(route('despesas-fixas.update', $despesa->id), [
            'descricao'   => 'Hack',
            'categoriaId' => categoriaId($user2, 'Hack'),
            'valor'       => 1,
            'vencimento'  => '10/01/2026',
            'status'      => 'Pago',
        ])
        ->assertNotFound();

    $this->actingAs($user2)
        ->delete(route('despesas-fixas.destroy', $despesa->id))
        ->assertNotFound();
});

test('store validates required fields', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('despesas-fixas.store'), [])
        ->assertSessionHasErrors(['descricao', 'categoriaId', 'valor', 'vencimento', 'status']);
});

test('store rejects malformed dates', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('despesas-fixas.store'), [
            'descricao'   => 'Aluguel',
            'categoriaId' => categoriaId($user, 'Casa'),
            'valor'       => 2000,
            'vencimento'  => '2026-01-10',
            'status'      => 'Pago',
            'dataPgto'    => '31/02/2026',
        ])
        ->assertSessionHasErrors(['vencimento', 'dataPgto']);
});

test('bulk destroy deletes selected despesas fixas and ignores other users records', function () {
    $user   = User::factory()->create();
    $other  = User::factory()->create();
    $d1     = $user->despesasFixas()->create(['descricao' => 'D1', 'categoria_id' => categoriaId($user, 'Casa'), 'valor' => 100, 'vencimento' => '2026-01-05', 'status' => 'Pendente']);
    $d2     = $user->despesasFixas()->create(['descricao' => 'D2', 'categoria_id' => categoriaId($user, 'Casa'), 'valor' => 200, 'vencimento' => '2026-01-06', 'status' => 'Pendente']);
    $alheio = $other->despesasFixas()->create(['descricao' => 'Alheio', 'categoria_id' => categoriaId($other, 'Casa'), 'valor' => 300, 'vencimento' => '2026-01-07', 'status' => 'Pendente']);

    $this->actingAs($user)
        ->delete(route('despesas-fixas.bulk-destroy'), ['ids' => [$d1->id, $d2->id, $alheio->id]])
        ->assertRedirect();

    $this->assertDatabaseMissing('despesas_fixas', ['id' => $d1->id]);
    $this->assertDatabaseMissing('despesas_fixas', ['id' => $d2->id]);
    $this->assertDatabaseHas('despesas_fixas', ['id' => $alheio->id]);
});

test('store with recurrence creates monthly despesas fixas sharing a grupo', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('despesas-fixas.store'), [
            'descricao'   => 'Aluguel',
            'categoriaId' => categoriaId($user, 'Casa'),
            'valor'       => 2000,
            'vencimento'  => '10/01/2026',
            'status'      => 'Pendente',
            'formaId'     => formaId($user, 'Boleto'),
            'dataLimite'  => '05/2026',
        ])
        ->assertRedirect();

    $despesas = $user->despesasFixas()->orderBy('vencimento')->get();

    expect($despesas)->toHaveCount(5);
    expect($despesas[0]->vencimento->format('Y-m-d'))->toBe('2026-01-10');
    expect($despesas[4]->vencimento->format('Y-m-d'))->toBe('2026-05-10');
    expect($despesas->pluck('grupo_id')->unique())->toHaveCount(1);
    expect($despesas[0]->grupo_id)->not->toBeNull();
});

test('recurrence advances data de pagamento together with vencimento', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('despesas-fixas.store'), [
            'descricao'   => 'Internet',
            'categoriaId' => categoriaId($user, 'Casa'),
            'valor'       => 120,
            'vencimento'  => '15/01/2026',
            'status'      => 'Pago',
            'dataPgto'    => '14/01/2026',
            'dataLimite'  => '03/2026',
        ])
        ->assertRedirect();

    $despesas = $user->despesasFixas()->orderBy('vencimento')->get();

    expect($despesas)->toHaveCount(3);
    expect($despesas[1]->data_pgto->format('Y-m-d'))->toBe('2026-02-14');
    expect($despesas[2]->data_pgto->format('Y-m-d'))->toBe('2026-03-14');
});

test('store without dataLimite creates a single despesa fixa without grupo', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('despesas-fixas.store'), [
            'descricao'   => 'Aluguel',
            'categoriaId' => categoriaId($user, 'Casa'),
            'valor'       => 2000,
            'vencimento'  => '10/01/2026',
            'status'      => 'Pendente',
        ])
        ->assertRedirect();

    expect($user->despesasFixas()->count())->toBe(1);
    expect($user->despesasFixas()->first()->grupo_id)->toBeNull();
});

test('store rejects recurrence beyond 60 months', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('despesas-fixas.store'), [
            'descricao'   => 'Aluguel',
            'categoriaId' => categoriaId($user, 'Casa'),
            'valor'       => 2000,
            'vencimento'  => '10/01/2026',
            'status'      => 'Pendente',
            'dataLimite'  => '01/2099',
        ])
        ->assertSessionHasErrors(['dataLimite']);

    expect($user->despesasFixas()->count())->toBe(0);
});
