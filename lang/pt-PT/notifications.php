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

    /*
     * Uma votação mudou por baixo de quem está a participar nela. Uma chave por
     * tipo de alteração, em vez de uma frase montada a partir de fragmentos: o
     * conteúdo guardado é a chave, pelo que a mensagem é lida no idioma que o
     * destinatário está a usar quando a abre, e não no que tinha quando foi enviada.
     */
    'option_reviewed' => [
        'approved' => [
            'title' => 'A sua sugestão foi aprovada',
            'body' => '«:option» passa a fazer parte de «:poll» e já pode ser votada.',
            'action' => 'Abrir a votação',
            'mail_subject' => 'A sua sugestão para «:poll» foi aprovada',
            'mail_line_two' => 'A votação encerra a :date.',
        ],
        'rejected' => [
            'title' => 'A sua sugestão não foi aceite',
            'body' => 'O responsável por «:poll» decidiu não incluir «:option».',
            'action' => 'Abrir a votação',
            'mail_subject' => 'A sua sugestão para «:poll» não foi aceite',
            'mail_line_two' => 'Nada mais na sua conta ou no seu boletim foi alterado.',
        ],
        'rejected_with_reason' => [
            'title' => 'A sua sugestão não foi aceite',
            'body' => 'O responsável por «:poll» decidiu não incluir «:option», porque: :reason',
            'action' => 'Abrir a votação',
            'mail_subject' => 'A sua sugestão para «:poll» não foi aceite',
            'mail_line_two' => 'Nada mais na sua conta ou no seu boletim foi alterado.',
        ],
    ],

    'poll_updated' => [
        'votes_cleared' => [
            'title' => 'O seu boletim foi eliminado',
            'body' => '“:poll” voltou à recolha de opções, pelo que os boletins já submetidos foram removidos. Poderá votar de novo a partir de :date.',
            'action' => 'Abrir a votação',
            'mail_subject' => 'O seu boletim em “:poll” foi eliminado',
            'mail_line_two' => 'O responsável reabriu a recolha de opções, o que os boletins já submetidos não podiam sobreviver. Nada mais na sua conta foi alterado.',
        ],
        'options_reopened' => [
            'title' => 'Recolha de opções reaberta',
            'body' => 'Voltam a poder ser sugeridas opções para “:poll”, até :date.',
            'action' => 'Sugerir uma opção',
            'mail_subject' => 'Recolha de opções reaberta em “:poll”',
            'mail_line_two' => 'A votação começa assim que a recolha voltar a encerrar.',
        ],
        'voting_reopened' => [
            'title' => 'Votação reaberta',
            'body' => 'A votação em “:poll” está novamente aberta até :date.',
            'action' => 'Votar',
            'mail_subject' => 'Votação reaberta em “:poll”',
            'mail_line_two' => 'Os boletins já submetidos foram mantidos e continuam a contar.',
        ],
        'schedule_changed' => [
            'title' => 'O calendário mudou',
            'body' => 'As datas de “:poll” foram alteradas. O próximo prazo é :date.',
            'action' => 'Abrir a votação',
            'mail_subject' => 'O calendário de “:poll” mudou',
            'mail_line_two' => 'Abra a votação para ver o calendário completo.',
        ],
        'settings_changed' => [
            'title' => 'Mudou uma votação em que participa',
            'body' => 'O responsável alterou a configuração de “:poll”.',
            'action' => 'Abrir a votação',
            'mail_subject' => '“:poll” foi alterada',
            'mail_line_two' => 'Abra a votação para ver como está agora.',
        ],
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
