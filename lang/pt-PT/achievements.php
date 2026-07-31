<?php

declare(strict_types=1);

/*
| Conquistas
|--------------------------------------------------------------------------
| Nomes e descrições de cada conquista definida em App\Achievements\
| AchievementCatalogue. As chaves têm de corresponder exatamente.
*/

return [

    'title' => 'Conquistas',
    'heading' => 'Conquistas',
    'subheading' => 'Marcos que alcança ao participar. Cada um atribui pontos uma única vez.',
    'how_they_work' => 'Como funcionam as conquistas',
    'progress' => ':current de :target',
    'unlocked_on' => 'Desbloqueada a :date',
    'requires_previous' => 'Ganhe primeiro a anterior',
    'after' => 'Depois de «:achievement»',

    'categories' => [
        'getting_started' => [
            'label' => 'Primeiros passos',
            'description' => 'As primeiras coisas que todos fazem.',
        ],
        'voting' => [
            'label' => 'Votação',
            'description' => 'Participar nas decisões de outras pessoas.',
        ],
        'poll_creation' => [
            'label' => 'Organização',
            'description' => 'Conduzir votações até um resultado.',
        ],
        'ideas' => [
            'label' => 'Ideias',
            'description' => 'Sugerir opções que os outros votam.',
        ],
        'community' => [
            'label' => 'Comunidade',
            'description' => 'Aparecer, e aparecer cedo.',
        ],
        'daily_rewards' => [
            'label' => 'Recompensas diárias',
            'description' => 'Voltar dia após dia.',
        ],
        'special' => [
            'label' => 'Especiais',
            'description' => 'Algumas coisas que ninguém planeia fazer.',
        ],
    ],

    'states' => [
        'unlocked' => 'Desbloqueada',
        'in_progress' => 'Em progresso',
        'available' => 'Não iniciada',
        'locked' => 'Bloqueada',
    ],

    'tree' => [
        'hint' => 'Selecione uma conquista para ver o que exige.',
    ],

    'list' => [
        'heading' => 'Todas as conquistas, descritas',
    ],

    'summary' => [
        'unlocked' => 'Desbloqueadas',
        'completion' => 'Conclusão',
        'points' => 'Pontos de conquistas',
    ],

    'hidden' => [
        'name' => 'Conquista oculta',
        'description' => 'Continue a participar e esta revelar-se-á.',
    ],

    'items' => [
        'welcome' => [
            'name' => 'Bem-vindo à Democratia',
            'description' => 'Confirme o seu endereço de email e escolha um idioma.',
        ],
        'first_choice' => [
            'name' => 'Primeira escolha',
            'description' => 'Registe um voto numa votação que venha a encerrar normalmente.',
        ],
        'regular_voter' => [
            'name' => 'Votante habitual',
            'description' => 'Complete dez boletins válidos.',
        ],
        'dedicated_voter' => [
            'name' => 'Votante dedicado',
            'description' => 'Complete cinquenta boletins válidos.',
        ],
        'voice_of_the_community' => [
            'name' => 'Voz da comunidade',
            'description' => 'Complete cem boletins válidos.',
        ],
        'first_poll' => [
            'name' => 'Primeira votação',
            'description' => 'Organize uma votação sua que conclua com participação real.',
        ],
        'poll_organizer' => [
            'name' => 'Organizador de votações',
            'description' => 'Organize cinco votações que concluam com sucesso.',
        ],
        'community_organizer' => [
            'name' => 'Organizador da comunidade',
            'description' => 'Organize vinte e cinco votações que concluam com sucesso, reunindo entre elas pelo menos cinco pessoas diferentes.',
        ],
        'first_idea' => [
            'name' => 'Primeira ideia',
            'description' => 'Sugira uma opção que chegue ao boletim numa votação de outra pessoa.',
        ],
        'popular_idea' => [
            'name' => 'Ideia popular',
            'description' => 'Consiga que uma das suas sugestões vença uma votação com pelo menos cinco boletins.',
        ],
        'idea_maker' => [
            'name' => 'Criador de ideias',
            'description' => 'Consiga que cinco das suas sugestões vençam votações elegíveis.',
        ],
        'early_supporter' => [
            'name' => 'Apoiante precoce',
            'description' => 'Esteja entre os primeiros cinco votantes em cinco votações concorridas.',
        ],
        'active_citizen' => [
            'name' => 'Cidadão ativo',
            'description' => 'Participe de forma significativa em quatro semanas consecutivas.',
        ],
        'first_claim' => [
            'name' => 'Primeiro resgate',
            'description' => 'Resgate a sua primeira recompensa diária.',
        ],
        'five_day_streak' => [
            'name' => 'Sequência de cinco dias',
            'description' => 'Alcance uma sequência de cinco dias de recompensas.',
        ],
        'consistent_citizen' => [
            'name' => 'Cidadão consistente',
            'description' => 'Alcance uma sequência de trinta dias de recompensas.',
        ],
        'kingmaker' => [
            'name' => 'Decisor',
            'description' => 'A sua sugestão venceu uma votação com dez ou mais boletins.',
        ],
    ],

];
