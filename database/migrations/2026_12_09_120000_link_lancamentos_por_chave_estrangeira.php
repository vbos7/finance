<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

/**
 * Lançamentos passam a apontar para categoria, forma de pagamento, fonte de
 * renda e meta pelo id (chave estrangeira) em vez de copiar o nome. Assim,
 * renomear um cadastro reflete em todos os lançamentos vinculados.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('despesas_fixas', function (Blueprint $table) {
            $table->foreignId('categoria_id')->nullable()->after('descricao')->constrained('categorias')->nullOnDelete();
            $table->foreignId('forma_pagamento_id')->nullable()->after('categoria_id')->constrained('formas_pagamento')->nullOnDelete();
        });
        Schema::table('despesas_variaveis', function (Blueprint $table) {
            $table->foreignId('categoria_id')->nullable()->after('descricao')->constrained('categorias')->nullOnDelete();
            $table->foreignId('forma_pagamento_id')->nullable()->after('categoria_id')->constrained('formas_pagamento')->nullOnDelete();
        });
        Schema::table('ganhos', function (Blueprint $table) {
            $table->foreignId('fonte_renda_id')->nullable()->after('descricao')->constrained('fontes_renda')->nullOnDelete();
        });
        Schema::table('investimentos', function (Blueprint $table) {
            $table->foreignId('meta_id')->nullable()->after('user_id')->constrained('metas')->nullOnDelete();
        });

        $this->vincular('despesas_fixas', 'categoria', 'categoria_id', 'categorias');
        $this->vincular('despesas_fixas', 'forma', 'forma_pagamento_id', 'formas_pagamento');
        $this->vincular('despesas_variaveis', 'categoria', 'categoria_id', 'categorias');
        $this->vincular('despesas_variaveis', 'forma', 'forma_pagamento_id', 'formas_pagamento');
        $this->vincular('ganhos', 'fonte', 'fonte_renda_id', 'fontes_renda');
        $this->vincularMetas();

        Schema::table('despesas_fixas', function (Blueprint $table) {
            $table->dropColumn(['categoria', 'forma']);
        });
        Schema::table('despesas_variaveis', function (Blueprint $table) {
            $table->dropColumn(['categoria', 'forma']);
        });
        Schema::table('ganhos', function (Blueprint $table) {
            $table->dropColumn('fonte');
        });
    }

    public function down(): void
    {
        Schema::table('despesas_fixas', function (Blueprint $table) {
            $table->string('categoria')->default('')->after('descricao');
            $table->string('forma')->nullable()->after('categoria');
        });
        Schema::table('despesas_variaveis', function (Blueprint $table) {
            $table->string('categoria')->default('')->after('descricao');
            $table->string('forma')->nullable()->after('categoria');
        });
        Schema::table('ganhos', function (Blueprint $table) {
            $table->string('fonte')->default('')->after('descricao');
        });

        $this->copiarNomes('despesas_fixas', 'categoria_id', 'categoria', 'categorias');
        $this->copiarNomes('despesas_fixas', 'forma_pagamento_id', 'forma', 'formas_pagamento');
        $this->copiarNomes('despesas_variaveis', 'categoria_id', 'categoria', 'categorias');
        $this->copiarNomes('despesas_variaveis', 'forma_pagamento_id', 'forma', 'formas_pagamento');
        $this->copiarNomes('ganhos', 'fonte_renda_id', 'fonte', 'fontes_renda');

        Schema::table('despesas_fixas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('categoria_id');
            $table->dropConstrainedForeignId('forma_pagamento_id');
        });
        Schema::table('despesas_variaveis', function (Blueprint $table) {
            $table->dropConstrainedForeignId('categoria_id');
            $table->dropConstrainedForeignId('forma_pagamento_id');
        });
        Schema::table('ganhos', fn (Blueprint $table) => $table->dropConstrainedForeignId('fonte_renda_id'));
        Schema::table('investimentos', fn (Blueprint $table) => $table->dropConstrainedForeignId('meta_id'));
    }

    /**
     * Converte o nome gravado no lançamento no id do cadastro do mesmo usuário.
     * Nomes sem cadastro correspondente ganham um cadastro novo, para não perder
     * a informação que o lançamento já tinha.
     */
    private function vincular(string $tabela, string $colunaNome, string $colunaId, string $tabelaCadastro): void
    {
        $pares = DB::table($tabela)
            ->whereNotNull($colunaNome)
            ->where($colunaNome, '<>', '')
            ->select('user_id', $colunaNome)
            ->distinct()
            ->get();

        foreach ($pares as $par) {
            $nome = $par->{$colunaNome};

            $id = DB::table($tabelaCadastro)
                ->where('user_id', $par->user_id)
                ->where('nome', $nome)
                ->orderBy('id')
                ->value('id')
                ?? DB::table($tabelaCadastro)->insertGetId([
                    'user_id'    => $par->user_id,
                    'nome'       => $nome,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            DB::table($tabela)
                ->where('user_id', $par->user_id)
                ->where($colunaNome, $nome)
                ->update([$colunaId => $id]);
        }
    }

    /**
     * Aportes em meta eram ligados pelo nome no campo "produto". Os que não
     * encontram mais a meta viram investimentos comuns ("Outros"), o mesmo
     * destino dado aos aportes quando uma meta é excluída.
     */
    private function vincularMetas(): void
    {
        $pares = DB::table('investimentos')
            ->where('tipo_ativo', 'Meta Financeira')
            ->select('user_id', 'produto')
            ->distinct()
            ->get();

        foreach ($pares as $par) {
            $metaId = DB::table('metas')
                ->where('user_id', $par->user_id)
                ->where('nome', $par->produto)
                ->orderBy('id')
                ->value('id');

            DB::table('investimentos')
                ->where('user_id', $par->user_id)
                ->where('tipo_ativo', 'Meta Financeira')
                ->where('produto', $par->produto)
                ->update($metaId ? ['meta_id' => $metaId] : ['tipo_ativo' => 'Outros']);
        }
    }

    private function copiarNomes(string $tabela, string $colunaId, string $colunaNome, string $tabelaCadastro): void
    {
        DB::table($tabelaCadastro)->select('id', 'nome')->orderBy('id')->each(function ($cadastro) use ($tabela, $colunaId, $colunaNome) {
            DB::table($tabela)->where($colunaId, $cadastro->id)->update([$colunaNome => $cadastro->nome]);
        });
    }
};
