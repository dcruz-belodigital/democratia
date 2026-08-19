<?php

declare(strict_types=1);

return [

    'poll_visibility' => [
        'public' => [
            'label' => 'Pública',
            'description' => 'Quem tiver a ligação da votação pode participar, sem precisar de conta.',
        ],
        'private' => [
            'label' => 'Privada',
            'description' => 'Apenas as pessoas registadas que convidar podem ver ou participar na votação.',
        ],
    ],

    'poll_status' => [
        'draft' => [
            'label' => 'Rascunho',
            'description' => 'Só você vê esta votação. Publique-a quando estiver pronto.',
        ],
        'collecting_options' => [
            'label' => 'A recolher opções',
            'description' => 'As opções estão a ser reunidas. A votação ainda não começou.',
        ],
        'voting' => [
            'label' => 'Em votação',
            'description' => 'A votação está aberta. Os resultados permanecem ocultos até serem publicados.',
        ],
        'closed' => [
            'label' => 'Encerrada',
            'description' => 'A votação terminou. Os resultados ainda não foram publicados.',
        ],
        'results_published' => [
            'label' => 'Resultados publicados',
            'description' => 'O resultado é final e está visível para todos os que podem ver esta votação.',
        ],
        'cancelled' => [
            'label' => 'Cancelada',
            'description' => 'Esta votação foi cancelada e já não pode ser utilizada.',
        ],
    ],

    'poll_option_mode' => [
        'owner_only' => [
            'label' => 'Só eu acrescento opções',
            'description' => 'É você que define a lista completa de opções antes de a votação começar.',
        ],
        'open_to_participants' => [
            'label' => 'Os participantes podem acrescentar opções',
            'description' => 'Quem tiver acesso à votação pode propor opções enquanto a recolha estiver aberta.',
        ],
    ],

    'voting_method' => [
        'ranking' => [
            'label' => 'Ordenação por preferência',
            'description' => 'Os participantes ordenam todas as opções da mais para a menos preferida. Pontuado com a contagem de Borda.',
        ],
        'approval' => [
            'label' => 'Aprovação',
            'description' => 'Os participantes escolhem as opções que aprovam. Cada escolha vale um ponto.',
        ],
    ],

    'user_role' => [
        'member' => [
            'label' => 'Membro',
            'description' => 'Cria votações e participa nelas. A conta comum.',
        ],
        'admin' => [
            'label' => 'Administrador',
            'description' => 'Gere todas as contas e acede a todas as votações da plataforma.',
        ],
    ],

    'poll_invitation_status' => [
        'pending' => ['label' => 'Convidado'],
        'accepted' => ['label' => 'Aderiu'],
        'revoked' => ['label' => 'Acesso revogado'],
    ],

    'poll_option_status' => [
        'pending' => ['label' => 'Aguarda aprovação'],
        'approved' => ['label' => 'Aprovada'],
        'rejected' => ['label' => 'Não aceite'],
    ],

    'poll_archive_filter' => [
        'current' => 'Votações atuais',
        'archived' => 'Votações arquivadas',
    ],

    'poll_activity_event' => [
        'poll_created' => 'Votação criada',
        'poll_updated' => 'Configuração da votação alterada',
        'poll_published' => 'Votação publicada',
        'option_collection_started' => 'Recolha de opções iniciada',
        'option_collection_closed' => 'Recolha de opções encerrada',
        'voting_started' => 'Votação iniciada',
        'phase_rewound' => 'Fase recuada',
        'voting_closed' => 'Votação encerrada',
        'results_published' => 'Resultados publicados',
        'results_unpublished' => 'Resultados retirados de vista',
        'poll_cancelled' => 'Votação cancelada',
        'poll_archived' => 'Votação arquivada',
        'poll_restored' => 'Votação restaurada',
        'public_id_regenerated' => 'Ligação pública regenerada',
        'option_added' => 'Opção acrescentada',
        'option_updated' => 'Opção editada',
        'option_approved' => 'Opção aprovada',
        'option_rejected' => 'Opção recusada',
        'option_removed' => 'Opção removida',
        'options_reordered' => 'Opções reordenadas',
        'users_invited' => 'Pessoas convidadas',
        'invitation_revoked' => 'Convite revogado',
        'participant_joined' => 'Participante aderiu',
        'ballot_submitted' => 'Boletim de voto submetido',
        'ballot_updated' => 'Boletim de voto atualizado',
    ],

];
