<?php

declare(strict_types=1);

return [

    'title' => 'Resultados',
    'heading' => 'Resultados',
    'subheading' => 'Publicados a :date.',

    'unavailable' => [
        'heading' => 'Os resultados não estão disponíveis',
        'body' => 'O resultado desta votação não foi publicado. Ninguém pode ainda ver os totais, incluindo o responsável.',
    ],

    'winner' => [
        'single' => 'Vencedora',
        'tied' => 'Vencedoras empatadas',
        'tie_note' => 'Estas opções estão genuinamente empatadas. A Democratia não desempata resultados reais de forma aleatória.',
        'none' => 'Não foi submetido nenhum boletim de voto, pelo que não há resultado.',
    ],

    'summary' => [
        'invited' => 'Pessoas convidadas',
        'participants' => 'Participantes identificados',
        'ballots' => 'Boletins submetidos',
        'options' => 'Opções',
        'method' => 'Método de votação',
        'anonymous' => 'Esta votação é anónima: os totais são mostrados sem identificar quem votou como.',
        'identified' => 'Esta votação não é anónima: os participantes que votaram são listados abaixo.',
    ],

    'table' => [
        'rank' => 'N.º',
        'option' => 'Opção',
        'points' => 'Pontos de Borda',
        'approvals' => 'Aprovações',
        'percentage' => 'Percentagem dos boletins',
        'distribution' => 'Posições recebidas',
        'tied' => 'Empatada',
    ],

    'distribution' => [
        'heading' => 'Distribuição da ordenação',
        'help' => 'Quantos boletins colocaram cada opção em cada posição.',
        'position' => 'Posição :position',
        'first_places' => 'Primeiros lugares',
    ],

    'tiebreak' => [
        'heading' => 'Detalhe do desempate',
        'help' => 'As opções são ordenadas pela pontuação total, depois pelo número de primeiros lugares recebidos, depois pelos segundos lugares, e assim por diante. As opções que continuem iguais são declaradas empatadas.',
        'resolved_by' => 'Separadas pela contagem da posição :position',
        'unresolved' => 'Não foi possível separar',
    ],

    'participants' => [
        'heading' => 'Quem participou',
        'voted' => 'Votou',
        'not_voted' => 'Não votou',
        'legacy_guest' => 'Convidado antigo',
    ],

    'export' => [
        'label' => 'Descarregar CSV',
        'filename' => 'votacao-:id-resultados.csv',
        'columns' => [
            'position' => 'posicao',
            'option' => 'opcao',
            'description' => 'descricao',
            'score' => 'pontuacao',
            'approvals' => 'aprovacoes',
            'percentage' => 'percentagem_dos_boletins',
            'tied' => 'empatada',
            'first_places' => 'primeiros_lugares',
        ],
        'meta' => [
            'poll' => 'votacao',
            'method' => 'metodo_de_votacao',
            'ballots' => 'boletins_submetidos',
            'participants' => 'participantes_identificados',
            'invited' => 'convidados',
            'published_at' => 'resultados_publicados_em',
        ],
    ],

    'errors' => [
        'not_published' => 'Os resultados desta votação não foram publicados.',
    ],

];
