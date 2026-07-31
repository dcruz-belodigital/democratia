<?php

declare(strict_types=1);

return [

    'tagline' => 'Decidir em conjunto.',

    'meta' => [
        'description' => 'Crie votações por ordenação de preferências ou por aprovação, convide quem importa e publique resultados em que todos possam confiar.',
        'title_separator' => ' · ',
    ],

    'nav' => [
        'skip_to_content' => 'Saltar para o conteúdo principal',
        'primary' => 'Navegação principal',
        'dashboard' => 'Painel',
        'home' => 'Início',
        'preferences' => 'Idioma e aspeto',
        'polls' => 'Votações',
        'public_polls' => 'Votações públicas',
        'rankings' => 'Classificações',
        'rewards' => 'Recompensas',
        'create_poll' => 'Nova votação',
        'notifications' => 'Notificações',
        'account' => 'Conta',
        'admin' => 'Administração',
        'docs' => 'Documentação',
        'login' => 'Entrar',
        'register' => 'Criar conta',
        'logout' => 'Sair',
        'open_menu' => 'Abrir menu de navegação',
        'close_menu' => 'Fechar menu de navegação',
        'user_menu' => 'Menu da conta',
    ],

    'footer' => [
        'summary' => ':app — uma forma simples e aberta de decidir em conjunto.',
        'privacy' => 'Privacidade',
        'privacy_note' => 'Os boletins de voto submetidos são conservados para garantir a integridade da auditoria. Os participantes convidados são identificados apenas por um cookie do navegador.',
    ],

    'actions' => [
        'save' => 'Guardar',
        'save_changes' => 'Guardar alterações',
        'cancel' => 'Cancelar',
        'create' => 'Criar',
        'delete' => 'Eliminar',
        'remove' => 'Remover',
        'withdraw' => 'Retirar',
        'edit' => 'Editar',
        'confirm' => 'Confirmar',
        'back' => 'Voltar',
        'continue' => 'Continuar',
        'submit' => 'Submeter',
        'copy_link' => 'Copiar ligação',
        'copied' => 'Ligação copiada',
        'open_link' => 'Abrir',
        'opens_in_new_tab' => 'abre num novo separador',
        'search' => 'Pesquisar',
        'filter' => 'Filtrar',
        'clear' => 'Limpar',
        'view' => 'Ver',
        'manage' => 'Gerir',
        'close' => 'Fechar',
        'export_csv' => 'Descarregar CSV',
        'move_up' => 'Subir',
        'move_down' => 'Descer',
    ],

    'language' => [
        'label' => 'Idioma',
        'choose' => 'Escolher um idioma',
        'updated' => 'Idioma atualizado.',
    ],

    'theme' => [
        'label' => 'Tema',
        'choose' => 'Escolher um tema',
        'updated' => 'Tema atualizado.',
    ],

    'flash' => [
        'success' => 'Concluído',
        'error' => 'Ocorreu um problema',
        'warning' => 'Atenção',
        'info' => 'Aviso',
        'dismiss' => 'Dispensar esta mensagem',
    ],

    'validation_summary' => [
        'title' => 'Corrija o seguinte:',
    ],

    'confirm_dialog' => [
        'title' => 'Tem a certeza?',
    ],

    'countdown' => [
        'label' => 'Tempo restante',
        'day' => 'd',
        'hour' => 'h',
        'minute' => 'min',
        'second' => 's',
        'elapsed' => 'Prazo atingido',
    ],

    'landing' => [
        'eyebrow' => 'Decidir em conjunto',
        'hero_title' => 'Decidam em conjunto, sem ruído.',
        'hero_body' => 'A Democratia recolhe as opções, reúne os votos e publica o resultado apenas quando a votação termina — para todos ao mesmo tempo. Por ordem de preferência ou por aprovação, aberta ao público ou por convite.',
        'cta_primary' => 'Criar uma conta',
        'cta_secondary' => 'Ver votações públicas',
        'cta_dashboard' => 'Ir para o painel',
        'back_home' => 'Voltar à página inicial',
        'already_have_account' => 'Já tem conta?',

        'features_title' => 'O que faz',
        'features' => [
            'collect_title' => 'Recolhe as opções',
            'collect_body' => 'Escreva a lista você mesmo, ou abra um período e deixe os participantes propor as suas.',
            'vote_title' => 'Reúne os votos',
            'vote_body' => 'Um boletim por pessoa, alterável até ao encerramento se o organizador o permitir.',
            'publish_title' => 'Publica uma só vez',
            'publish_body' => 'Ninguém vê totais antes da publicação — nem os participantes, nem o organizador.',
        ],

        'methods_title' => 'Duas formas de votar',
        'methods_body' => 'Escolhida uma única vez, na criação da votação, e fixada assim que chega o primeiro boletim.',

        'how_title' => 'Como funciona participar',
        'how' => [
            'create_title' => 'Alguém cria uma votação',
            'create_body' => 'Começa como rascunho, para poder ser revista antes de mais alguém lhe chegar.',
            'gather_title' => 'As opções são reunidas',
            'gather_body' => 'Pelo organizador, ou pelos participantes durante um período de recolha.',
            'cast_title' => 'Os votos são registados',
            'cast_body' => 'Iniciar sessão leva um instante e é o que dá sentido a um boletim por pessoa.',
            'publish_title' => 'O resultado é publicado',
            'publish_body' => 'Todos veem os mesmos números no mesmo momento, com as contas à vista.',
        ],

        'visibility_title' => 'Aberta ao público, ou por convite',
        'visibility_body' => 'Escolhido votação a votação. Consultar uma votação pública não exige conta; participar em qualquer uma exige.',
        'visibility_public' => 'Podem consultá-la todos os que tiverem a ligação, e fica listada no diretório público se o organizador o pedir. Qualquer pessoa com conta pode participar.',
        'visibility_private' => 'Visível apenas para as pessoas convidadas pelo nome. Para as restantes é indicada como inexistente, pelo que a sua existência nunca é revelada.',

        'links' => [
            'polls' => 'Nenhuma votação listada publicamente neste momento.|:count votação disponível para consulta.|:count votações disponíveis para consulta.',
            'rankings' => 'Veja quem ganhou mais pontos e como funcionam os pontos.',
            'docs' => 'Métodos de votação, fases, pontos e privacidade, explicados por completo.',
        ],
    ],

    'misc' => [
        'required' => 'Obrigatório',
        'optional' => 'Opcional',
        'yes' => 'Sim',
        'no' => 'Não',
        'none' => 'Nenhum',
        'unlimited' => 'Sem limite',
        'anonymous' => 'Anónimo',
        'you' => 'Você',
        'loading' => 'A carregar…',
        'no_results' => 'Sem correspondências',
    ],

    'errors' => [
        'unauthorized_title' => 'Não pode aceder a esta página',
        'unauthorized_body' => 'Ou esta votação não existe, ou não lhe foi dado acesso.',
        'not_found_title' => 'Página não encontrada',
        'not_found_body' => 'A página que pediu não está aqui.',
    ],

];
