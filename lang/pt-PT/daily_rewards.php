<?php

declare(strict_types=1);

/*
| Recompensas diárias
|--------------------------------------------------------------------------
| O calendário de recompensas está em App\DailyRewards\RewardSchedule, que é o
| único lugar onde os números são definidos. Aqui ficam as palavras.
*/

return [

    'heading' => 'Recompensa diária',
    'claim' => 'Resgatar recompensa',

    'prompt' => [
        'title' => 'A sua recompensa diária está à espera',
        'later' => 'Agora não',
        'see_all' => 'Pontos e recompensas',
    ],
    'available' => 'A recompensa de hoje é :count ponto — dia :day da sua sequência.|A recompensa de hoje é :count pontos — dia :day da sua sequência.',
    'claimed_today' => 'Já resgatou hoje. Volte amanhã.',
    'claimed' => 'Recompensa resgatada. Ganhou :points pontos.',
    'already_claimed' => 'Já resgatou a recompensa de hoje.',
    'next_claim' => 'Próximo resgate disponível a partir das :time',
    'streak' => 'Ainda sem sequência|Sequência de :count dia|Sequência de :count dias',
    'next_milestone' => 'O dia :day dá :points pontos',
    'cycle_note' => 'As recompensas seguem um ciclo de 30 dias e depois repetem-se, pelo que nunca crescem além do valor do dia 30. Se falhar um dia, a sequência reinicia.',

    'schedule' => [
        'heading' => 'Calendário de recompensas',
        'day' => 'Dia da sequência',
        'points' => 'Recompensa',
        'range' => 'Dias :from–:to',
        'single' => 'Dia :day',
    ],

];
