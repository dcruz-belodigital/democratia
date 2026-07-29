<?php

declare(strict_types=1);

return [

    'index' => [
        'title' => 'Votações',
        'heading' => 'Votações',
        'subheading' => 'Tudo o que criou, para onde foi convidado ou onde participou.',
        'empty' => 'Ainda não tem votações.',
        'empty_action' => 'Criar a primeira votação',
    ],

    'create' => [
        'title' => 'Nova votação',
        'heading' => 'Criar uma votação',
        'subheading' => 'A votação é primeiro guardada como rascunho, para que possa revê-la antes de alguém a ver.',
        'submit' => 'Guardar rascunho',
        'created' => 'Rascunho criado. Reveja-o e publique quando estiver pronto.',
    ],

    'edit' => [
        'title' => 'Editar votação',
        'heading' => 'Configuração da votação',
        'subheading' => 'As opções de configuração que invalidariam boletins já submetidos ficam bloqueadas após o início da votação.',
        'submit' => 'Guardar configuração',
        'updated' => 'Configuração da votação guardada.',
        'locked_notice' => 'A votação já começou, pelo que o método de votação, as opções e o calendário já decorrido não podem ser alterados.',
    ],

    'show' => [
        'title' => 'Gerir votação',
        'activity_title' => 'Atividade',
        'activity_empty' => 'Ainda não aconteceu nada.',
        'participation_title' => 'Participação',
        'participation_note' => 'Os totais por opção permanecem ocultos até os resultados serem publicados — inclusive para você.',
        'lifecycle_title' => 'Ciclo de vida',
        'link_title' => 'Ligação para participantes',
        'link_note' => 'Quem tiver esta ligação pode participar. Ao regenerá-la, a ligação anterior deixa imediatamente de funcionar.',
        'link_private_note' => 'Apenas as pessoas que convidar podem usar esta ligação. Todas as outras recebem um erro de acesso.',
        'regenerate_link' => 'Regenerar ligação',
        'regenerate_confirm' => 'A ligação atual deixará de funcionar para todos os que a tiverem. Continuar?',
        'regenerated' => 'Foi gerada uma nova ligação para participantes. A anterior já não funciona.',
        'danger_title' => 'Zona de risco',
        'delete_confirm' => 'Este rascunho e as respetivas opções serão eliminados definitivamente. Continuar?',
        'deleted' => 'Rascunho eliminado.',
        'delete_note' => 'Só os rascunhos podem ser eliminados. Depois de publicada, uma votação pode ser cancelada, o que preserva o registo.',
    ],

    'fields' => [
        'title' => 'Título',
        'title_help' => 'O que está a ser decidido?',
        'description' => 'Descrição',
        'description_help' => 'Contexto opcional mostrado a todos os que abrirem a votação.',
        'instructions' => 'Instruções para os participantes',
        'instructions_help' => 'Orientações opcionais mostradas nos ecrãs de opções e de votação.',
        'visibility' => 'Quem pode participar',
        'voting_method' => 'Como se vota',
        'option_mode' => 'Quem acrescenta as opções',
        'approval_selection_limit' => 'Número máximo de opções que um participante pode aprovar',
        'approval_selection_limit_help' => 'Tem de ser pelo menos uma.',
        'max_participants' => 'Número máximo de participantes',
        'max_participants_help' => 'Deixe vazio para não haver limite.',
        'timezone' => 'Fuso horário',
        'timezone_help' => 'Todas as datas abaixo são introduzidas e apresentadas neste fuso horário. São guardadas em UTC.',
        'options_open_at' => 'Abertura da recolha de opções',
        'options_close_at' => 'Fecho da recolha de opções',
        'voting_open_at' => 'Abertura da votação',
        'voting_close_at' => 'Fecho da votação',
        'publish_results_automatically' => 'Publicar resultados automaticamente ao fechar a votação',
        'publish_results_automatically_help' => 'Desligue para publicar o resultado manualmente.',
        'allow_ballot_edits' => 'Os participantes podem alterar o boletim de voto até ao fecho da votação',
        'allow_participant_option_edits' => 'Os participantes podem editar ou retirar a sua opção enquanto a recolha estiver aberta',
        'show_option_submitter_names' => 'Mostrar quem submeteu cada opção',
        'anonymous_results' => 'Manter os resultados anónimos',
        'anonymous_results_help' => 'Quando ativo, os resultados mostram apenas totais e nunca quem votou como.',
        'invitees' => 'Convidar pessoas',
        'invitees_help' => 'Pesquise pessoas registadas por nome ou endereço de email. Só quem for convidado pode abrir uma votação privada.',
    ],

    'sections' => [
        'basics' => 'O que está a ser decidido',
        'basics_help' => 'Dê à votação um título claro para que os participantes a reconheçam no seu painel.',
        'method' => 'Método de votação',
        'method_help' => 'Não pode ser alterado depois de submetido o primeiro boletim de voto.',
        'schedule' => 'Calendário',
        'schedule_help' => 'A recolha tem de abrir antes de fechar, e a votação tem de abrir depois de a recolha fechar.',
        'access' => 'Acesso',
        'access_help' => 'As votações públicas funcionam através de uma ligação impossível de adivinhar. As privadas exigem convite.',
        'behaviour' => 'Regras de participação',
        'behaviour_help' => 'Controlam o que os participantes podem alterar depois de já terem participado.',
    ],

    'card' => [
        'owner' => 'Esta votação é sua',
        'participant' => 'Foi convidado',
        'voted' => 'Já votou',
        'next_deadline' => 'Próximo prazo',
        'no_deadline' => 'Sem prazo previsto',
        'action_publish' => 'Rever e publicar',
        'action_add_options' => 'Acrescentar opções',
        'action_vote' => 'Votar agora',
        'action_edit_ballot' => 'Alterar o boletim de voto',
        'action_view_results' => 'Ver resultados',
        'action_manage' => 'Gerir',
        'action_open' => 'Abrir',
        'awaiting_results' => 'À espera dos resultados',
        'ballots_submitted' => ':count de :total já votaram',
    ],

    'stats' => [
        'invited' => 'Convidados',
        'participants' => 'Participantes identificados',
        'ballots' => 'Boletins submetidos',
        'options' => 'Opções',
        'turnout' => 'Afluência',
    ],

    'schedule' => [
        'collecting_until' => 'A recolher opções até :date',
        'collection_closed_voting_opens' => 'Recolha encerrada. A votação abre a :date',
        'voting_until' => 'Votação até :date',
        'voting_closed_at' => 'Votação encerrada a :date',
        'results_published_at' => 'Resultados publicados a :date',
        'cancelled_at' => 'Cancelada a :date',
        'timezone_note' => 'Horas apresentadas em :timezone.',
    ],

    'transitions' => [
        'publish' => [
            'label' => 'Publicar votação',
            'confirmation' => 'Os participantes passarão a poder abrir esta votação. Continuar?',
            'done' => 'Votação publicada.',
        ],
        'start-option-collection' => [
            'label' => 'Começar a recolher opções agora',
            'confirmation' => 'A recolha de opções abre imediatamente. Continuar?',
            'done' => 'A recolha de opções está aberta.',
        ],
        'close-option-collection' => [
            'label' => 'Encerrar a recolha de opções agora',
            'confirmation' => 'Não será possível submeter mais opções. Continuar?',
            'done' => 'Recolha de opções encerrada.',
        ],
        'start-voting' => [
            'label' => 'Iniciar a votação agora',
            'confirmation' => 'A votação abre imediatamente e as opções passam a ser definitivas. Continuar?',
            'done' => 'A votação está aberta.',
        ],
        'close-voting' => [
            'label' => 'Encerrar a votação agora',
            'confirmation' => 'Depois disto ninguém poderá votar nem alterar o seu boletim. Continuar?',
            'done' => 'Votação encerrada.',
        ],
        'publish-results' => [
            'label' => 'Publicar resultados',
            'confirmation' => 'Todos os que podem ver esta votação passarão a ver o resultado. Continuar?',
            'done' => 'Resultados publicados.',
        ],
        'unpublish-results' => [
            'label' => 'Retirar resultados',
            'confirmation' => 'Os resultados voltarão a ficar ocultos. Quem já os viu não os pode desver. Continuar?',
            'done' => 'Os resultados estão novamente ocultos.',
        ],
        'cancel' => [
            'label' => 'Cancelar votação',
            'confirmation' => 'A votação será encerrada definitivamente. Os boletins já submetidos são conservados para registo. Continuar?',
            'done' => 'Votação cancelada.',
        ],
    ],

    'invitations' => [
        'title' => 'Convites',
        'heading' => 'Quem pode participar',
        'subheading' => 'As votações privadas são visíveis apenas para as pessoas aqui listadas.',
        'search_label' => 'Encontrar alguém',
        'search_placeholder' => 'Nome ou endereço de email',
        'search_hint' => 'Escreva pelo menos dois caracteres.',
        'invite' => 'Convidar',
        'invited' => ':count pessoa convidada.|:count pessoas convidadas.',
        'none_invited' => 'Ainda não foi convidado ninguém.',
        'revoke' => 'Revogar acesso',
        'revoke_confirm' => 'Esta pessoa perderá acesso à votação. Um boletim que já tenha submetido é conservado e continua a contar. Continuar?',
        'revoked' => 'Acesso revogado.',
        'already_invited' => 'Já convidado',
        'selected' => 'Selecionado para convidar',
        'remove_selection' => 'Remover da seleção',
        'ballot_kept_note' => 'Revogar o acesso depois de existir um boletim conserva-o para integridade da auditoria e impede novas alterações.',
        'public_notice' => 'Esta votação é pública, pelo que não são necessários convites. Quem tiver a ligação pode participar.',
    ],

    'errors' => [
        'invalid_transition' => 'Não é possível enquanto a votação está no estado :status. Recarregue a página e tente novamente.',
        'insufficient_options' => 'É necessária pelo menos :count opção antes de a votação poder começar.|São necessárias pelo menos :count opções antes de a votação poder começar.',
        'voting_method_locked' => 'O método de votação não pode ser alterado porque já foram submetidos boletins de voto.',
        'schedule_not_chronological' => 'O calendário tem de seguir a ordem: abertura da recolha, fecho da recolha, abertura da votação, fecho da votação.',
        'not_deletable' => 'Só os rascunhos podem ser eliminados. Cancele a votação em alternativa.',
        'at_capacity' => 'Esta votação atingiu o número máximo de participantes.',
        'private_requires_invitation' => 'Esta votação é privada. Peça um convite ao responsável.',
    ],

    'timezones' => [
        'label' => 'Fuso horário',
    ],

];
