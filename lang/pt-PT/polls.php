<?php

declare(strict_types=1);

return [

    'public' => [
        'title' => 'Votações públicas',
        'heading' => 'Votações públicas',
        'subheading' => 'Votações abertas à consulta de qualquer pessoa. Inicie sessão para participar numa delas.',
        'search_placeholder' => 'Pesquisar por título',
        'empty' => 'Não há votações listadas publicamente neste momento.',
        'empty_filtered' => 'Nenhuma votação pública corresponde a estes filtros.',
        'directory_note' => 'Este diretório lista apenas votações que o organizador decidiu divulgar. As votações públicas partilhadas apenas por ligação podem ser consultadas mas não aparecem aqui, e as votações privadas nunca aparecem.',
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
        'subheading' => 'O calendário determina a fase em que a votação se encontra, pelo que alterar uma data produz efeito de imediato.',
        'submit' => 'Guardar configuração',
        'updated' => 'Configuração da votação guardada.',
        'live_notice' => 'Esta votação já está a decorrer. Mudar uma data pode levá-la para outra fase assim que guardar — verá exatamente o que vai acontecer antes de algo ser alterado.',
        'locked_notice' => 'Já foram submetidos boletins de voto. O método de votação não pode ser alterado e recuar o calendário para a recolha de opções elimina esses boletins de forma permanente. Verá exatamente o que vai acontecer antes de algo ser alterado.',
    ],

    'show' => [
        'title' => 'Gerir votação',
        'activity_title' => 'Atividade',
        'activity_empty' => 'Ainda não aconteceu nada.',
        'status_title' => 'Fase',
        'participation_title' => 'Participação',
        'participation_note' => 'Os totais por opção permanecem ocultos até os resultados serem publicados — inclusive para você.',
        'lifecycle_title' => 'Ciclo de vida',
        'link_title' => 'Ligação para participantes',
        'link_note' => 'Quem tiver esta ligação pode participar. Ao regenerá-la, a ligação anterior deixa imediatamente de funcionar.',
        'link_private_note' => 'Apenas as pessoas que convidar podem usar esta ligação. Todas as outras recebem um erro de acesso.',
        'regenerate_link' => 'Regenerar ligação',
        'regenerate_confirm' => 'A ligação atual deixará de funcionar para todos os que a tiverem. Continuar?',
        'regenerated' => 'Foi gerada uma nova ligação para participantes. A anterior já não funciona.',
        'danger_title' => 'Arquivo',
        'archived' => 'Votação arquivada. Encontra-a no filtro de arquivadas.',
        'restored' => 'Votação restaurada.',
        'purged' => 'Votação eliminada de forma permanente.',
    ],

    'fields' => [
        'title' => 'Título',
        'title_help' => 'O que está a ser decidido?',
        'description' => 'Descrição',
        'description_help' => 'Contexto opcional mostrado a todos os que abrirem a votação.',
        'instructions' => 'Instruções para os participantes',
        'instructions_help' => 'Orientações opcionais mostradas nos ecrãs de opções e de votação.',
        'visibility' => 'Quem pode participar',
        'is_discoverable' => 'Listar esta votação no diretório público',
        'is_discoverable_help' => 'Qualquer pessoa poderá encontrá-la ao navegar. Deixe desativado para partilhar apenas por ligação — continua acessível a quem receber a ligação, mas não é divulgada em nenhum lado.',
        'voting_method' => 'Como se vota',
        'option_mode' => 'Quem acrescenta as opções',
        'require_option_approval' => 'Aprovo as sugestões antes de alguém poder votar nelas',
        'require_option_approval_help' => 'As opções que acrescentar ficam sempre ativas. O que um participante sugerir fica à sua espera e não entra na votação se nunca a aceitar.',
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

    'roles' => [
        'owner' => 'É sua',
        'invited' => 'Foi convidado',
        'participant' => 'Participou',
    ],

    'participation' => [
        'needs_vote' => 'Falta o seu voto',
        'voted' => 'Já votou',
        'not_started' => 'Não iniciada',
        'completed' => 'Concluída',
    ],

    'review' => [
        'heading' => 'Rever antes de publicar',
        'subheading' => 'Mais ninguém consegue chegar a esta votação. Confirme que diz o que pretendia e publique.',
        'collection' => 'Recolha de opções',
        'voting' => 'Votação',
        'between' => 'De :from até :to',
        'listed' => 'listada no diretório público',
        'link_only' => 'partilhada apenas por ligação, não listada',
        'options_open' => 'Os participantes podem sugerir opções enquanto a recolha estiver aberta.',
        'options_owner_only' => 'Só você acrescenta opções. Os participantes votam na lista que escrever.',
        'options_moderated' => 'As sugestões dos participantes esperam pelo responsável antes de alguém poder votar nelas.',
        'ranking_all' => 'Quem vota tem de ordenar todas as opções, da melhor para a pior.',
        'approval_limit' => 'Quem vota pode aprovar até :count opção.|Quem vota pode aprovar até :count opções.',
        'ballot_edits_allowed' => 'Quem vota pode alterar o boletim até ao encerramento.',
        'ballot_edits_refused' => 'O boletim é definitivo depois de submetido.',
        'results_anonymous' => 'Os resultados mostram apenas totais, nunca quem escolheu o quê.',
        'results_named' => 'Os resultados também indicam quem participou e se votou — nunca como votou.',
        'submitters_shown' => 'As opções sugeridas são atribuídas a quem as propôs.',
        'submitters_hidden' => 'As opções sugeridas são apresentadas sem autor.',
        'results_automatic' => 'Os resultados são publicados automaticamente quando a votação encerra.',
        'results_manual' => 'Publica os resultados você mesmo, quando estiver pronto.',
        'needs_options_owner' => 'Acrescente pelo menos :count opção antes de a votação poder começar. Tem :current.|Acrescente pelo menos :count opções antes de a votação poder começar. Tem :current.',
        'needs_options_participants' => 'A votação precisa de pelo menos :count opção, e tem :current. Os participantes podem sugeri-las durante a recolha.|A votação precisa de pelo menos :count opções, e tem :current. Os participantes podem sugeri-las durante a recolha.',
    ],

    'list' => [
        'poll' => 'Votação',
        'stage' => 'Fase',
        'you' => 'Você',
        'action' => 'Ação',
    ],

    'card' => [
        'owner' => 'Esta votação é sua',
        'participant' => 'Foi convidado',
        'voted' => 'Já votou',
        'next_deadline' => 'Próximo prazo',
        'no_deadline' => 'Sem prazo previsto',
        'owned_by_you' => 'Esta votação é organizada por você',
        'run_by' => 'Organizada por :name',
        'action_publish' => 'Rever e publicar',
        'action_add_options' => 'Acrescentar opções',
        'action_vote' => 'Votar agora',
        'action_edit_ballot' => 'Alterar voto',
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
        'pending_options' => 'Aguardam a sua aprovação',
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

    /*
     * As consequências de uma alteração à configuração, mostradas ao responsável
     * antes de serem escritas, uma frase por cada coisa que acontece. Não é um
     * parágrafo por opção: quem está prestes a eliminar quarenta boletins tem de
     * conseguir encontrar essa linha sem ter de ler à volta dela.
     */
    'impact' => [
        'heading' => 'Estas alterações afetam a votação tal como está',
        'intro' => 'Isto é o que acontece no momento em que guardar.',
        'phase_change' => 'A votação está em “:from” e passa de imediato para “:to”.',
        'phase_unchanged' => 'A votação mantém-se em “:status”.',
        'deadline_moved' => ':field passa de :before para :after.',
        'options_reopened' => 'A recolha de opções reabre, pelo que voltam a poder ser acrescentadas, editadas e retiradas opções.',
        'ballots_discarded' => 'O :count boletim já submetido é eliminado de forma permanente.|Todos os :count boletins já submetidos são eliminados de forma permanente.',
        'points_reversed' => 'Os pontos atribuídos por esses boletins são retirados.',
        'results_withdrawn' => 'Os resultados publicados voltam a ficar ocultos. Quem já os viu não os pode desver.',
        'voting_opens' => 'A votação abre de imediato e a lista de opções passa a definitiva.',
        'voting_resumes' => 'A votação volta a abrir e os boletins já submetidos são mantidos.',
        'voting_closes' => 'A votação encerra de imediato e deixa de ser possível votar.',
        'poll_closes' => 'A votação encerra de imediato, sem fase de votação.',
        'results_published' => 'Os resultados são publicados de imediato para todos os que veem a votação.',
        'participants_notified' => 'Todos os participantes são notificados do que mudou.',
        'irreversible' => 'Os boletins eliminados não podem ser recuperados.',
        'confirm' => 'Guardar mesmo assim',
        'keep_editing' => 'Continuar a editar',
    ],

    /*
     * Arquivo. A palavra «eliminar» está deliberadamente ausente de tudo o que o
     * responsável vê aqui — arquivar é reversível e nada se perde, e chamar-lhe
     * eliminação faria as pessoas hesitar perante uma ação segura e confiar numa
     * insegura. Aparece uma única vez, na remoção permanente do administrador, onde
     * é verdade.
     */
    'archive' => [
        'badge' => 'Arquivada',
        'banner_title' => 'Esta votação está arquivada',
        'banner' => 'Arquivada a :date. Ninguém a consegue abrir, a ligação deixou de funcionar e nada nela pode ser alterado enquanto não for restaurada.',
        'note' => 'Arquivar guarda a votação. Sai de todas as listas e a ligação deixa de funcionar, mas nada se perde e pode trazê-la de volta quando quiser.',
        'action' => 'Arquivar votação',
        'confirm' => 'A votação sai de todas as listas e a ligação de participação deixa de funcionar. Pode restaurá-la a qualquer momento. Continuar?',
        'restore_note' => 'Restaurar devolve a votação ao ponto onde estava, com as opções, os boletins e o histórico intactos.',
        'restore_action' => 'Restaurar votação',
        'restore_confirm' => 'A votação volta a ficar visível para todos os que a viam antes. Continuar?',
        'purge_note' => 'Eliminar de forma permanente destrói esta votação, todos os boletins nela submetidos e todo o seu histórico. Só um administrador o pode fazer e nada o desfaz.',
        'purge_action' => 'Eliminar de forma permanente',
        'purge_confirm' => '«:title» e o seu :ballots boletim serão destruídos definitivamente, juntamente com as opções, os participantes e o histórico. Os pontos ganhos com ela são retirados. Isto não pode ser desfeito. Continuar?|«:title» e todos os :ballots boletins serão destruídos definitivamente, juntamente com as opções, os participantes e o histórico. Os pontos ganhos com ela são retirados. Isto não pode ser desfeito. Continuar?',
    ],

    'errors' => [
        'invalid_transition' => 'Não é possível enquanto a votação está no estado :status. Recarregue a página e tente novamente.',
        'insufficient_options' => 'É necessária pelo menos :count opção antes de a votação poder começar.|São necessárias pelo menos :count opções antes de a votação poder começar.',
        'insufficient_approved_options' => 'A votação precisa de pelo menos :count opções aprovadas, e :pending sugestão continua à sua espera. Aprove-a ou recuse-a primeiro.|A votação precisa de pelo menos :count opções aprovadas, e :pending sugestões continuam à sua espera. Aprove-as ou recuse-as primeiro.',
        'voting_method_locked' => 'O método de votação não pode ser alterado porque já foram submetidos boletins de voto.',
        'schedule_not_chronological' => 'O calendário tem de seguir a ordem: abertura da recolha, fecho da recolha, abertura da votação, fecho da votação.',
        'not_archivable' => 'Uma votação em :status ainda está a pedir algo aos participantes. Cancele-a primeiro e só depois a arquive.',
        'already_archived' => 'Esta votação já está arquivada.',
        'not_archived' => 'Só uma votação arquivada pode ser restaurada ou eliminada.',
        'archived' => 'Esta votação está arquivada. Restaure-a antes de alterar seja o que for.',
        'purge_admin_only' => 'Só um administrador pode eliminar uma votação de forma permanente. Arquivar é reversível; isto não é.',
        'at_capacity' => 'Esta votação atingiu o número máximo de participantes.',
        'private_requires_invitation' => 'Esta votação é privada. Peça um convite ao responsável.',
    ],

    'timezones' => [
        'label' => 'Fuso horário',
    ],

    'pin' => [
        'pin' => 'Fixar no topo',
        'unpin' => 'Desafixar',
        'pinned' => '«:title» está fixada no topo das suas votações.',
        'unpinned' => '«:title» já não está fixada.',
        'label' => 'Fixada',
    ],

];
