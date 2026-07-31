<?php

declare(strict_types=1);

/*
| O sistema de pontos
|--------------------------------------------------------------------------
| O nome público e a explicação de cada regra. É por estas palavras que os
| utilizadores são avaliados, pelo que cada descrição indica a condição a
| cumprir e não apenas a recompensa: uma regra imprevisível não é transparente.
*/

return [

    'title' => 'Pontos',
    'total' => ':count ponto|:count pontos',
    'balance' => 'Os seus pontos',

    'rules' => [
        'profile_completed' => [
            'label' => 'Completar o perfil',
            'description' => 'Uma única vez, quando a conta tem nome, endereço de email confirmado e idioma escolhido.',
        ],
        'poll_published' => [
            'label' => 'Publicar uma votação',
            'description' => 'Quando uma votação deixa de ser rascunho e pode chegar a votos. Rascunhos e votações canceladas não dão pontos.',
        ],
        'poll_completed' => [
            'label' => 'Levar uma votação até ao fim',
            'description' => 'Quando a votação encerra normalmente com participação real: pelo menos dois boletins de outras pessoas, ou três no total. Votar sozinho na sua própria votação não conta.',
        ],
        'poll_option_accepted' => [
            'label' => 'Sugerir uma opção que chega ao boletim',
            'description' => 'Quando a votação abre numa votação organizada por outra pessoa e a sua sugestão está lá. Opções retiradas ou removidas antes da votação não dão pontos.',
        ],
        'ballot_completed' => [
            'label' => 'Votar numa votação',
            'description' => 'Quando uma votação em que participou encerra normalmente com participação real. Alterar o boletim antes do encerramento não dá pontos adicionais.',
        ],
        'early_participation_bonus' => [
            'label' => 'Votar cedo',
            'description' => 'Um ponto extra por estar entre as primeiras cinco pessoas a votar numa votação que venha a receber pelo menos cinco boletins.',
        ],
        'winning_option' => [
            'label' => 'Sugerir a opção vencedora',
            'description' => 'Quando uma opção que sugeriu vence de forma isolada, numa votação organizada por outra pessoa e com pelo menos cinco boletins.',
        ],
        'tied_winning_option' => [
            'label' => 'Sugerir uma opção empatada no primeiro lugar',
            'description' => 'Quando uma opção que sugeriu partilha o primeiro lugar, nas mesmas condições de uma vitória isolada.',
        ],
        'achievement_unlocked' => [
            'label' => 'Conquista desbloqueada',
            'description' => 'O valor de cada conquista, pago uma vez quando a alcança.',
        ],
        'daily_reward' => [
            'label' => 'Recompensa diária',
            'description' => 'Resgatada uma vez por dia. O valor depende de onde está no ciclo de 30 dias.',
        ],
    ],

    'caps' => [
        'heading' => 'Limites diários',
        'body' => 'Algumas regras têm um limite diário, para que um dia muito ativo não pese mais do que meses de uso normal. O limite trava os pontos, nunca a ação: o seu boletim é sempre registado e sempre contado.',
        'ballots' => 'Votar, incluindo o bónus por votar cedo: até 15 pontos por dia.',
        'options' => 'Opções sugeridas: até 10 pontos por dia.',
        'polls' => 'Publicar votações: até 10 pontos por dia.',
        'uncapped' => 'Concluir uma votação e os pontos por opção vencedora não têm limite diário — nenhum deles se consegue sem a participação de outras pessoas.',
    ],

    'reversals' => [
        'heading' => 'Quando os pontos são retirados',
        'body' => 'Se aquilo que originou uma recompensa deixar de ser válido — uma votação cancelada depois de publicada, por exemplo — os pontos são revertidos. Nada é apagado: fica registado um lançamento negativo correspondente, para que o saldo bata sempre certo e o seu histórico possa sempre ser explicado.',
    ],

];
