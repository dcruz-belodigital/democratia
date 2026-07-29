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

];
