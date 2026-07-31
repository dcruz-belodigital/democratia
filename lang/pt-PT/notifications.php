<?php

declare(strict_types=1);

return [

    'poll_invitation' => [
        'title' => 'Foi convidado para uma votação',
        'body' => ':owner convidou-o a participar em «:poll».',
        'action' => 'Abrir a votação',
        'mail_subject' => 'Foi convidado para «:poll»',
        'mail_line_one' => ':owner convidou-o a participar em «:poll» na :app.',
        'mail_line_two' => 'Poderá acrescentar opções e votar quando a votação chegar a essas fases.',
    ],

    'voting_opened' => [
        'title' => 'A votação está aberta',
        'body' => 'A votação de «:poll» está aberta até :date.',
        'action' => 'Votar',
        'mail_subject' => 'A votação de «:poll» está aberta',
        'mail_line_one' => 'A votação de «:poll» está agora aberta.',
        'mail_line_two' => 'A votação fecha a :date.',
    ],

    'voting_closing_soon' => [
        'title' => 'A votação fecha em breve',
        'body' => 'A votação de «:poll» fecha a :date e o seu boletim de voto ainda não deu entrada.',
        'action' => 'Votar antes do fecho',
        'mail_subject' => 'Última oportunidade para votar em «:poll»',
        'mail_line_one' => 'A votação de «:poll» fecha a :date.',
        'mail_line_two' => 'Ainda não registámos um boletim de voto seu.',
    ],

    'results_published' => [
        'title' => 'Resultados publicados',
        'body' => 'O resultado de «:poll» está disponível.',
        'action' => 'Ver o resultado',
        'mail_subject' => 'Já há resultados para «:poll»',
        'mail_line_one' => 'O resultado de «:poll» foi publicado.',
        'mail_line_two' => 'Abra a votação para ver o detalhe completo.',
    ],

    'title' => 'Notificações',
    'heading' => 'Notificações',
    'subheading' => 'Tudo o que aconteceu na sua ausência fica aqui até o ler.',

    'filters' => 'Filtrar notificações',
    'all' => 'Todas',
    'unread' => 'Não lidas',
    'mark_read' => 'Marcar como lida',
    'mark_all_read' => 'Marcar tudo como lido',
    'marked_read_one' => 'Notificação marcada como lida.',
    'marked_all_read' => 'Todas as notificações foram marcadas como lidas.',
    'delete' => 'Eliminar',
    'deleted' => 'Notificação eliminada.',
    'dismiss' => 'Descartar esta notificação',
    'empty' => 'Não tem notificações.',
    'empty_filtered' => 'Nenhuma notificação corresponde a este filtro.',
    'retention_note' => 'As notificações que já leu são guardadas durante 180 dias. As não lidas são guardadas até as ler.',

    /**
     * The fallback title for a stored notification whose payload no longer carries
     * anything renderable.
     */
    'unavailable' => 'Notificação',

    'categories' => [
        'poll' => 'Votações',
        'achievement' => 'Conquistas',
        'points' => 'Pontos',
        'system' => 'Sistema',
    ],

    'bell' => [
        'none' => 'Notificações',
        'with_unread' => 'Notificações, :count não lida|Notificações, :count não lidas',
    ],

    'achievement_unlocked' => [
        'title' => 'Conquista desbloqueada',
        'body' => 'Desbloqueou «:achievement» e ganhou :points pontos.',
        'action' => 'Ver as suas conquistas',
    ],

    'daily_reward_claimed' => [
        'title' => 'Recompensa diária resgatada',
        'body' => 'Dia :day da sua sequência. Ganhou :points pontos.',
        'action' => 'Ir para o painel',
    ],

];
