<?php

declare(strict_types=1);

return [

    'title' => 'Painel',
    'heading' => 'Olá, :name',
    'subheading' => 'Tudo o que precisa de você e tudo aquilo de que faz parte.',

    'groups' => [
        'needs_action' => [
            'heading' => 'Requer a sua atenção',
            'empty' => 'Nada precisa de você neste momento.',
        ],
        'awaiting_options' => [
            'heading' => 'A recolher opções',
            'empty' => 'Nenhuma votação está a recolher opções.',
        ],
        'awaiting_vote' => [
            'heading' => 'À espera do seu voto',
            'empty' => 'Já votou em todas as votações onde pode votar.',
        ],
        'active' => [
            'heading' => 'Ativas agora',
            'empty' => 'Nenhuma votação ativa.',
        ],
        'owned' => [
            'heading' => 'Votações que criou',
            'empty' => 'Ainda não criou nenhuma votação.',
        ],
        'invited' => [
            'heading' => 'Votações para onde foi convidado',
            'empty' => 'Não tem convites.',
        ],
        'participated' => [
            'heading' => 'Votações em que participou',
            'empty' => 'Ainda não participou em nenhuma votação.',
        ],
        'completed' => [
            'heading' => 'Resultados publicados',
            'empty' => 'Ainda não foram publicados resultados.',
        ],
        'drafts' => [
            'heading' => 'Os seus rascunhos',
            'empty' => 'Sem rascunhos.',
        ],
    ],

    'filters' => [
        'heading' => 'Filtrar votações',
        'scope' => 'Mostrar',
        'scope_all' => 'Tudo',
        'scope_owned' => 'Criadas por mim',
        'scope_invited' => 'Convites que recebi',
        'scope_participated' => 'Onde participei',
        'status' => 'Fase',
        'status_any' => 'Qualquer fase',
        'method' => 'Método',
        'method_any' => 'Qualquer método',
        'visibility' => 'Acesso',
        'visibility_any' => 'Qualquer acesso',
        'search' => 'Pesquisar por título',
        'results_count' => ':count votação encontrada|:count votações encontradas',
    ],

    'notifications' => [
        'title' => 'Notificações',
        'heading' => 'Notificações',
        'empty' => 'Não tem notificações.',
        'mark_all_read' => 'Marcar todas como lidas',
        'marked_read' => 'Notificações marcadas como lidas.',
        'unread_count' => ':count notificação não lida|:count notificações não lidas',
        'unread' => 'Não lida',
    ],

    'search_placeholder' => 'Pesquisar por título',
    'needs_action' => 'Uma votação está à espera do seu voto.|:count votações estão à espera do seu voto.',
    'show_needs_action' => 'Mostrar essas',
    'empty' => 'Ainda não há nada aqui. Crie uma votação ou encontre uma em que participar.',
    'empty_filtered' => 'Nenhuma votação corresponde a estes filtros.',
    'empty_archived' => 'Não arquivou nenhuma votação.',

    'quick_actions' => [
        'heading' => 'Ações rápidas',
        'create_poll' => 'Criar uma votação',
    ],

];
