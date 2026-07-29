<?php

declare(strict_types=1);

return [

    'start' => 'Começar a votar',
    'edit' => 'Alterar o boletim de voto',
    'title' => 'Votar',

    'ranking' => [
        'heading' => 'Ordene as opções',
        'instructions' => 'Coloque no topo a opção que prefere. Todas as opções têm de receber uma posição.',
        'keyboard_help' => 'Utilize os botões para cima e para baixo, ou arraste uma opção, para alterar a sua posição. Todos os botões são acessíveis por teclado.',
        'position' => 'Posição :position',
        'position_of' => 'Posição :position de :total',
        'submit' => 'Submeter ordenação',
        'scoring_note' => 'Pontuado com a contagem de Borda: com :count opções, o primeiro lugar vale :top pontos e o último nenhum.',
    ],

    'approval' => [
        'heading' => 'Escolha as opções que aprova',
        'instructions_one' => 'Selecione exatamente uma opção.',
        'instructions_many' => 'Selecione entre uma e :max opções.',
        'selected_count' => ':count de :max selecionadas',
        'submit' => 'Submeter seleção',
        'scoring_note' => 'Cada opção que selecionar recebe um ponto.',
    ],

    'confirm' => [
        'heading' => 'Confirme o seu boletim de voto',
        'body' => 'Verifique o seu boletim abaixo. :editable',
        'editable' => 'Pode alterá-lo até ao fecho da votação.',
        'not_editable' => 'Depois de submetido não poderá ser alterado.',
        'submit' => 'Confirmar e submeter',
        'back' => 'Voltar e alterar',
    ],

    'receipt' => [
        'title' => 'Boletim de voto registado',
        'heading' => 'O seu boletim de voto foi registado',
        'submitted_at' => 'Registado a :date',
        'updated_at' => 'Última alteração a :date',
        'body_editable' => 'Pode alterar o seu boletim até a votação fechar a :date.',
        'body_final' => 'O seu boletim de voto é final.',
        'results_note' => 'Os resultados ainda não estão disponíveis. Poderá vê-los quando o responsável os publicar.',
        'results_available' => 'Os resultados desta votação já foram publicados.',
        'your_ranking' => 'A sua ordenação',
        'your_selection' => 'A sua seleção',
    ],

    'submitted' => 'O seu boletim de voto foi registado.',
    'updated' => 'O seu boletim de voto foi atualizado.',

    'guest' => [
        'heading' => 'Diga-nos quem é',
        'body' => 'O seu nome aparece com tudo o que submeter. Identifica-o apenas neste navegador — não prova quem é.',
        'name_label' => 'Nome a apresentar',
        'submit' => 'Continuar',
        'cookie_note' => 'Guardamos um cookie neste navegador para que possa voltar ao que submeteu. Se o apagar, ou se usar outro navegador, inicia uma nova participação.',
        'joined' => 'Bem-vindo, :name.',
        'change_name' => 'Alterar nome',
    ],

    'errors' => [
        'not_accepting' => 'Esta votação não está aberta a votos neste momento.',
        'already_submitted' => 'Já foi registado um boletim de voto seu e esta votação não permite alterações.',
        'incomplete_ranking' => 'Todas as opções têm de ser ordenadas exatamente uma vez.',
        'duplicate_option' => 'A mesma opção foi enviada mais de uma vez.',
        'duplicate_rank' => 'Duas opções não podem partilhar a mesma posição.',
        'unknown_option' => 'O boletim de voto refere-se a uma opção que não pertence a esta votação.',
        'too_few_selections' => 'Selecione pelo menos uma opção.',
        'too_many_selections' => 'Selecione no máximo :count opção.|Selecione no máximo :count opções.',
        'edits_not_allowed' => 'Esta votação não permite alterar boletins de voto.',
        'no_participant' => 'Diga-nos o seu nome antes de votar.',
    ],

];
