<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Pontos e recompensas
|--------------------------------------------------------------------------
|
| Uma página que cobre o saldo, a sua origem, a recompensa diária e as conquistas. A
| linguagem evita o vocabulário do jogo de azar: nada é «ganho» num sorteio, nada é um
| «prémio», e nenhum valor é descrito como raro ou de sorte.
|
*/

return [

    'title' => 'Pontos e recompensas',
    'heading' => 'Pontos e recompensas',
    'subheading' => 'Tudo o que já conquistou, e tudo o que ainda há para conquistar.',

    'balance' => 'Os seus pontos',
    'see_rankings' => 'Ver as classificações',
    'how_points_work' => 'Como funcionam os pontos',

    'sources' => [
        'heading' => 'De onde vieram os seus pontos',
        'rule' => 'Motivo',
        'times' => 'Vezes',
        'points' => 'Pontos',
        'total' => 'Total',
        'empty' => 'Ainda não ganhou pontos. Participe numa votação e aparecerão aqui.',
    ],

    'schedule' => [
        'heading' => 'O ciclo da recompensa diária',
        'days' => 'Dia',
        'points' => 'Pontos',
        'day' => 'Dia :day',
        'range' => 'Dias :from–:to',
        'you_are_here' => '(está aqui)',
    ],

    'history' => [
        'heading' => 'As suas sequências',
        'longest' => 'Sequência mais longa',
        'claims' => 'Dias resgatados',
        'earned' => 'Pontos ganhos',
        'days' => ':count dia|:count dias',
        'between' => ':from a :to',
        'current' => 'Atual',
        'older' => 'E :count sequência anterior.|E :count sequências anteriores.',
        'empty' => 'Ainda não há sequências. Resgate a recompensa de hoje para começar uma.',
        'timezone' => 'Um dia começa e termina à meia-noite, :timezone.',
    ],

];
